<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Visitor;
use App\Models\VisitorPageView;
use App\Services\IpLocationService;
use App\Services\VisitorAnalyticsService;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VisitorController extends Controller
{
    private const PER_PAGE = 20;

    private const LATEST_PAGES = 100;

    /**
     * Visitor statistics and the visitor log.
     */
    public function index(Request $request, VisitorAnalyticsService $analytics, IpLocationService $locations): View
    {
        $locations->fillMissing();

        $filters = $this->filters($request);
        $period = $filters['period'];

        $deviceCounts = $this->log($filters, $analytics)
            ->toBase()
            ->selectRaw('device, COUNT(*) as total')
            ->groupBy('device')
            ->pluck('total', 'device');

        $visitors = $this->log($filters, $analytics)
            ->when($filters['device'], fn (Builder $query, string $device) => $query->where('device', $device))
            ->with('user')
            ->orderByDesc('last_seen_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->fragment('visitor-log');

        return view('admin.visitors.index', [
            'filters' => $filters,
            'periods' => VisitorAnalyticsService::PERIODS,
            'periodLabel' => VisitorAnalyticsService::PERIODS[$period],
            'cards' => $analytics->cards(),
            'timeline' => $analytics->timeline($period),
            'months' => $analytics->months(),
            'devices' => $analytics->devices($period),
            'sources' => $analytics->sources($period),
            'countries' => $analytics->countries($period),
            'pages' => $analytics->pages($period),
            'visitors' => $visitors,
            'deviceCounts' => $deviceCounts,
            'countryName' => $filters['country']
                ? (Visitor::where('country_code', $filters['country'])->value('country') ?? $filters['country'])
                : null,
        ]);
    }

    /**
     * One visitor: who they are, the pages they opened and the products they looked at.
     */
    public function show(Visitor $visitor): View
    {
        $visitor->load('user');

        return view('admin.visitors.show', [
            'visitor' => $visitor,
            'pageViews' => $visitor->pageViews()->with('user')->latest('created_at')->latest('id')->limit(self::LATEST_PAGES)->get(),
            'products' => $this->viewedProducts($visitor),
            'otherDevices' => $visitor->user_id
                ? Visitor::where('user_id', $visitor->user_id)->whereKeyNot($visitor->id)->orderByDesc('last_seen_at')->limit(10)->get()
                : collect(),
        ]);
    }

    /**
     * Delete the whole visitor log.
     */
    public function clear(VisitorAnalyticsService $analytics): RedirectResponse
    {
        DB::transaction(function () {
            VisitorPageView::query()->delete();
            Visitor::query()->delete();
        });

        $analytics->forgetCharts();

        return redirect()->route('admin.visitors.index')->with('success', 'The visitor log has been cleared.');
    }

    /**
     * @return array{period: string, device: ?string, account: ?string, country: ?string, search: string}
     */
    private function filters(Request $request): array
    {
        $text = fn (string $key): string => is_string($request->query($key)) ? trim($request->query($key)) : '';

        $period = $text('period');
        $device = $text('device');
        $account = $text('account');
        $country = strtoupper($text('country'));

        return [
            'period' => array_key_exists($period, VisitorAnalyticsService::PERIODS) ? $period : VisitorAnalyticsService::DEFAULT_PERIOD,
            'device' => array_key_exists($device, VisitorAnalyticsService::DEVICES) ? $device : null,
            'account' => in_array($account, ['registered', 'guest'], true) ? $account : null,
            'country' => preg_match('/^[A-Z]{2}$/', $country) ? $country : null,
            'search' => mb_substr($text('search'), 0, 100),
        ];
    }

    /**
     * Visitors in the log for every filter except the device tab.
     *
     * @param  array<string, ?string>  $filters
     */
    private function log(array $filters, VisitorAnalyticsService $analytics): Builder
    {
        $start = $analytics->start($filters['period']);

        return Visitor::query()
            ->where('last_seen_at', '>=', $start)
            ->when($filters['account'] === 'registered', fn (Builder $query) => $query->whereNotNull('user_id'))
            ->when($filters['account'] === 'guest', fn (Builder $query) => $query->whereNull('user_id'))
            ->when($filters['country'], fn (Builder $query, string $country) => $query->where('country_code', $country))
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where($this->contains(['ip', 'city', 'region', 'country', 'isp', 'source'], $filters['search']))
                ->orWhereIn('user_id', DB::table('users')->select('id')
                    ->where($this->contains(['name', 'email'], $filters['search'])))
                ->orWhereIn('id', DB::table('visitor_page_views')->select('visitor_id')
                    ->where('created_at', '>=', $start)
                    ->where($this->contains(['path', 'title'], $filters['search'])))));
    }

    /**
     * Match rows where any column contains the text, with "%" and "_" taken literally.
     *
     * @param  array<int, string>  $columns
     */
    private function contains(array $columns, string $text): Closure
    {
        $like = '%'.strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return function ($query) use ($columns, $like) {
            foreach ($columns as $column) {
                $query->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$like]);
            }
        };
    }

    /**
     * For a registered user: products seen while logged in on any device, plus what their
     * devices opened before logging in. Never what someone else saw on a shared device.
     *
     * @return Collection<int, object{product: Product, total: int, last_viewed_at: string}>
     */
    private function viewedProducts(Visitor $visitor): Collection
    {
        $rows = DB::table('visitor_page_views')
            ->whereNotNull('product_id')
            ->when(
                $visitor->user_id,
                fn ($query, int $userId) => $query->where(fn ($query) => $query
                    ->where('user_id', $userId)
                    ->orWhere(fn ($query) => $query
                        ->whereNull('user_id')
                        ->whereIn('visitor_id', DB::table('visitors')->select('id')->where('user_id', $userId)))),
                fn ($query) => $query->where('visitor_id', $visitor->id),
            )
            ->selectRaw('product_id, COUNT(*) as total, MAX(created_at) as last_viewed_at')
            ->groupBy('product_id')
            ->orderByDesc('total')->orderByDesc('last_viewed_at')
            ->limit(50)
            ->get();

        $products = Product::whereIn('id', $rows->pluck('product_id'))->get()->keyBy('id');

        return $rows
            ->filter(fn ($row) => $products->has($row->product_id))
            ->map(fn ($row) => (object) [
                'product' => $products[$row->product_id],
                'total' => (int) $row->total,
                'last_viewed_at' => $row->last_viewed_at,
            ])
            ->values();
    }
}
