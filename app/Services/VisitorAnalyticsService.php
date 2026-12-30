<?php

namespace App\Services;

use App\Models\Visitor;
use App\Models\VisitorPageView;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Numbers behind Admin > Visitors. A "visitor" is one browser, however often it returns.
 */
class VisitorAnalyticsService
{
    public const DEFAULT_PERIOD = '30';

    /** @var array<int|string, string> */
    public const PERIODS = [
        'today' => 'Today',
        '7' => 'Last 7 days',
        '30' => 'Last 30 days',
        '90' => 'Last 90 days',
    ];

    public const DEVICES = ['mobile' => 'Mobile', 'desktop' => 'Desktop', 'tablet' => 'Tablet'];

    private const MAX_SOURCES = 5;

    private const CACHE_VERSION = 'visitor_charts_version';

    /** The charts read every page view of the period, so they are at most a minute old */
    private const CACHE_SECONDS = 60;

    /**
     * "Last 7 days" is today and the six days before it.
     */
    public function start(string $period): CarbonImmutable
    {
        $days = $period === 'today' ? 1 : (int) $period;

        return CarbonImmutable::today()->subDays($days - 1);
    }

    /**
     * @return array{online: int, unique: array<string, int>, month: int, last_month: int, change: ?int, month_views: int}
     */
    public function cards(): array
    {
        $unique = [];
        foreach (array_keys(self::PERIODS) as $period) {
            $unique[$period] = Visitor::where('last_seen_at', '>=', $this->start((string) $period))->count();
        }

        $now = CarbonImmutable::now();
        $lastMonth = $now->startOfMonth()->subMonthNoOverflow();
        // The same days of last month, up to this time of day; never past its end
        $lastMonthUntil = $now->subMonthNoOverflow();

        $month = Visitor::where('last_seen_at', '>=', $now->startOfMonth())->count();
        $previous = VisitorPageView::whereBetween('created_at', [$lastMonth, $lastMonthUntil])->distinct()->count('visitor_id');

        return [
            'online' => Visitor::where('last_seen_at', '>=', $now->subMinutes(Visitor::ONLINE_MINUTES))->count(),
            'unique' => $unique,
            'month' => $month,
            'last_month' => $previous,
            'change' => $previous > 0 ? (int) round(($month - $previous) / $previous * 100) : null,
            'month_views' => VisitorPageView::where('created_at', '>=', $now->startOfMonth())->count(),
        ];
    }

    /**
     * Visitors and page views per day, or per hour for today.
     *
     * @return Collection<int, array{label: string, visitors: int, views: int}>
     */
    public function timeline(string $period): Collection
    {
        return $this->cached("timeline_{$period}", fn () => $this->countTimeline($period));
    }

    private function countTimeline(string $period): Collection
    {
        $start = $this->start($period);

        if ($period === 'today') {
            $counts = $this->countsBy(13, $start);

            return collect(range(0, CarbonImmutable::now()->hour))
                ->map(fn (int $hour) => $this->point($counts, $start->addHours($hour), 'Y-m-d H', 'g A'));
        }

        $counts = $this->countsBy(10, $start);

        return collect(range(0, (int) $period - 1))
            ->map(fn (int $day) => $this->point($counts, $start->addDays($day), 'Y-m-d', 'd M'));
    }

    /**
     * @return Collection<int, array{label: string, visitors: int, views: int}>
     */
    public function months(): Collection
    {
        return $this->cached('months', fn () => $this->countMonths());
    }

    private function countMonths(): Collection
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(11);
        $counts = $this->countsBy(7, $start);

        return collect(range(0, 11))
            ->map(fn (int $month) => $this->point($counts, $start->addMonths($month), 'Y-m', 'M Y'));
    }

    /**
     * @return Collection<int, array{key: string, label: string, total: int, percent: int}>
     */
    public function devices(string $period): Collection
    {
        $totals = $this->totalsBy('device', $period)->pluck('total', 'device');
        $sum = $totals->sum();

        return collect(self::DEVICES)->map(fn (string $label, string $key) => [
            'key' => $key,
            'label' => $label,
            'total' => (int) ($totals[$key] ?? 0),
            'percent' => $this->percent((int) ($totals[$key] ?? 0), $sum),
        ])->values();
    }

    /**
     * @return Collection<int, array{label: string, total: int, percent: int}>
     */
    public function sources(string $period): Collection
    {
        $sources = $this->totalsBy('source', $period);
        $sum = $sources->sum('total');
        $rows = $sources->take(self::MAX_SOURCES)->map(fn ($row) => ['label' => $row->source, 'total' => (int) $row->total]);

        if ($sources->count() > self::MAX_SOURCES) {
            $rows->push(['label' => 'Other', 'total' => (int) $sources->skip(self::MAX_SOURCES)->sum('total')]);
        }

        return $rows->map(fn (array $row) => $row + ['percent' => $this->percent($row['total'], $sum)])->values();
    }

    /**
     * @return Collection<int, object{country_code: string, country: ?string, total: int}>
     */
    public function countries(string $period, int $limit = 8): Collection
    {
        return DB::table('visitors')
            ->where('last_seen_at', '>=', $this->start($period))
            ->whereNotNull('country_code')
            ->selectRaw('country_code, MAX(country) as country, COUNT(*) as total')
            ->groupBy('country_code')
            ->orderByDesc('total')->orderBy('country_code')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, array{path: string, total: int, visitors: int}>
     */
    public function pages(string $period, int $limit = 8): Collection
    {
        return $this->cached("pages_{$period}_{$limit}", fn () => DB::table('visitor_page_views')
            ->where('created_at', '>=', $this->start($period))
            ->selectRaw('path, COUNT(*) as total, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('path')
            ->orderByDesc('total')->orderBy('path')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => ['path' => $row->path, 'total' => (int) $row->total, 'visitors' => (int) $row->visitors]));
    }

    /**
     * Stop showing cached charts, after the log was cleared.
     */
    public function forgetCharts(): void
    {
        Cache::forever(self::CACHE_VERSION, now()->getTimestampMs());
    }

    /**
     * @param  callable(): Collection<int, array<string, mixed>>  $rows
     */
    private function cached(string $name, callable $rows): Collection
    {
        $version = Cache::get(self::CACHE_VERSION, 0);

        return collect(Cache::remember("visitor_charts_{$version}_{$name}", self::CACHE_SECONDS, fn () => $rows()->all()));
    }

    private function totalsBy(string $column, string $period): Collection
    {
        return DB::table('visitors')
            ->where('last_seen_at', '>=', $this->start($period))
            ->selectRaw("{$column}, COUNT(*) as total")
            ->groupBy($column)
            ->orderByDesc('total')->orderBy($column)
            ->get();
    }

    /**
     * Group page views by the first characters of "2026-12-30 14:05:00": 7 = month, 10 = day, 13 = hour.
     */
    private function countsBy(int $length, CarbonImmutable $start): Collection
    {
        return DB::table('visitor_page_views')
            ->where('created_at', '>=', $start)
            ->selectRaw("SUBSTR(created_at, 1, {$length}) as bucket, COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors")
            ->groupBy('bucket')
            ->get()
            ->keyBy('bucket');
    }

    /**
     * @return array{label: string, visitors: int, views: int}
     */
    private function point(Collection $counts, CarbonImmutable $date, string $key, string $label): array
    {
        $row = $counts->get($date->format($key));

        return [
            'label' => $date->format($label),
            'visitors' => (int) ($row->visitors ?? 0),
            'views' => (int) ($row->views ?? 0),
        ];
    }

    private function percent(int $part, int $whole): int
    {
        return $whole > 0 ? (int) round($part / $whole * 100) : 0;
    }
}
