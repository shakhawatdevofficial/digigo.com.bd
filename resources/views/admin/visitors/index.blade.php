@extends('layouts.admin')

@section('title', 'Visitors')

@php
    $card = 'bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700/80 shadow-xs';
    $period = $filters['period'];

    // Links keep the other filters and go back to the first page
    $link = fn (array $change) => route('admin.visitors.index', array_filter(array_merge($filters, $change), fn ($value) => filled($value)));
    $logLink = fn (array $change) => $link($change).'#visitor-log';

    // The colour follows the name, so filtering never repaints it
    $deviceColors = ['mobile' => 'var(--viz-1)', 'desktop' => 'var(--viz-2)', 'tablet' => 'var(--viz-3)'];
    $sourceColor = fn (string $label, int $index) => $label === 'Other' ? 'var(--viz-other)' : 'var(--viz-'.($index + 1).')';
    $visitorTotal = $devices->sum('total');
@endphp

@push('styles')
<style>
    .viz { --viz-1: #257de0; --viz-2: #f47230; --viz-3: #00b894; --viz-4: #f2a600; --viz-5: #ee7fac; --viz-other: #94a3b8;
           --viz-surface: #ffffff; --viz-text: #64748b; --viz-grid: #e2e8f0; }
    .dark .viz { --viz-1: #338ced; --viz-2: #e76624; --viz-3: #00a888; --viz-4: #d28e05; --viz-5: #e24d8b; --viz-other: #64748b;
                 --viz-surface: #1e293b; --viz-text: #94a3b8; --viz-grid: #334155; }
</style>
@endpush

@section('content')
<div class="space-y-6 viz">

    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">Visitors</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                People who opened the website: where they are, the device and internet provider they used, and the pages they saw.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <nav class="flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-800" aria-label="Period">
                @foreach($periods as $key => $label)
                    <a href="{{ $link(['period' => $key]) }}" @if((string) $key === $period) aria-current="true" @endif
                       class="px-3 py-1.5 text-xs font-bold rounded-lg whitespace-nowrap transition {{ (string) $key === $period ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700' }}">{{ str_replace('Last ', '', $label) }}</a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('admin.visitors.clear') }}">
                @csrf
                @method('DELETE')
                <button type="button" class="js-custom-delete inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-bold transition cursor-pointer"
                        data-title="Clear the visitor log?"
                        data-message="This permanently deletes every visitor and every page view, including the charts for past months. This action cannot be undone."
                        data-confirm-text="Yes, Clear Log">
                    <i class="fa-solid fa-trash-can"></i> Clear log
                </button>
            </form>
        </div>
    </div>

    @unless($geoInstalled)
        <div class="flex items-start gap-3 px-4 py-3 rounded-xl border border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200 text-xs">
            <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
            <p>Country, city and internet provider are not available yet. Run <code class="font-mono font-bold">php artisan geoip:update</code> on the server once to install the location database.</p>
        </div>
    @endunless

    <!-- Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="{{ $card }} p-5">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full {{ $cards['online'] ? 'bg-emerald-500 animate-pulse' : 'bg-slate-300 dark:bg-slate-600' }}"></span> Online now
            </p>
            <p class="text-3xl font-black text-slate-900 dark:text-white mt-2">{{ number_format($cards['online']) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">Seen in the last {{ \App\Models\Visitor::ONLINE_MINUTES }} minutes</p>
        </div>

        <div class="{{ $card }} p-5">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Unique visitors · {{ $periodLabel }}</p>
            <p class="text-3xl font-black text-slate-900 dark:text-white mt-2">{{ number_format($cards['unique'][$period]) }}</p>
            <p class="text-[11px] text-slate-400 mt-1 flex flex-wrap gap-x-3">
                @foreach(['today' => 'Today', '7' => '7 days', '30' => '30 days'] as $key => $label)
                    <span>{{ $label }} <strong class="text-slate-700 dark:text-slate-200">{{ number_format($cards['unique'][$key]) }}</strong></span>
                @endforeach
            </p>
        </div>

        <div class="{{ $card }} p-5">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Visitors this month</p>
            <p class="text-3xl font-black text-slate-900 dark:text-white mt-2">{{ number_format($cards['month']) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">
                @if($cards['change'] === null)
                    No visitors in the same days last month
                @else
                    <span class="font-bold {{ $cards['change'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                        <i class="fa-solid {{ $cards['change'] >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' }}"></i> {{ abs($cards['change']) }}%
                    </span>
                    vs. {{ number_format($cards['last_month']) }} in the same days last month
                @endif
            </p>
        </div>

        <div class="{{ $card }} p-5">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Page views this month</p>
            <p class="text-3xl font-black text-slate-900 dark:text-white mt-2">{{ number_format($cards['month_views']) }}</p>
            <p class="text-[11px] text-slate-400 mt-1">By {{ number_format($cards['month']) }} visitors in total</p>
        </div>
    </div>

    <!-- Visitors per day + devices -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <section class="{{ $card }} p-5 xl:col-span-2 min-w-0" data-chart-card>
            <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Visitors per {{ $period === 'today' ? 'hour' : 'day' }}</h2>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-0.5 rounded" style="background: var(--viz-1)"></span>Visitors <strong class="text-slate-800 dark:text-slate-100">{{ number_format($visitorTotal) }}</strong></span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-3 h-0.5 rounded" style="background: var(--viz-2)"></span>Page views <strong class="text-slate-800 dark:text-slate-100">{{ number_format($timeline->sum('views')) }}</strong></span>
                    </div>
                </div>
                @include('admin.visitors.partials.toggle')
            </div>
            <div data-view="chart" class="relative h-64"><canvas id="timelineChart" role="img" aria-label="Visitors and page views over time. Switch to the table for the numbers."></canvas></div>
            @include('admin.visitors.partials.table', ['rows' => $timeline->reverse(), 'heading' => $period === 'today' ? 'Hour' : 'Day'])
        </section>

        <section class="{{ $card }} p-5">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Devices</h2>
            <p class="text-[11px] text-slate-400 mt-0.5">{{ $periodLabel }}</p>
            @if($visitorTotal)
                <div class="relative h-44 my-4"><canvas id="deviceChart" role="img" aria-label="Visitors by device, listed below"></canvas></div>
                <ul class="space-y-2">
                    @foreach($devices as $row)
                        @include('admin.visitors.partials.legend', ['color' => $deviceColors[$row['key']]])
                    @endforeach
                </ul>
            @else
                @include('admin.visitors.partials.empty')
            @endif
        </section>
    </div>

    <!-- Visitors per month + sources -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <section class="{{ $card }} p-5 xl:col-span-2 min-w-0 flex flex-col" data-chart-card>
            <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">Visitors per month</h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">Last 12 months</p>
                </div>
                @include('admin.visitors.partials.toggle')
            </div>
            <div data-view="chart" class="relative h-56 xl:h-auto xl:flex-1"><canvas id="monthChart" role="img" aria-label="Visitors per month. Switch to the table for the numbers."></canvas></div>
            @include('admin.visitors.partials.table', ['rows' => $months->reverse(), 'heading' => 'Month'])
        </section>

        <section class="{{ $card }} p-5">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Where they came from</h2>
            <p class="text-[11px] text-slate-400 mt-0.5">How they first arrived · {{ $periodLabel }}</p>
            @if($sources->isNotEmpty())
                <div class="relative h-40 my-4"><canvas id="sourceChart" role="img" aria-label="Visitors by source, listed below"></canvas></div>
                <ul class="space-y-2">
                    @foreach($sources as $row)
                        @include('admin.visitors.partials.legend', ['color' => $sourceColor($row['label'], $loop->index)])
                    @endforeach
                </ul>
            @else
                @include('admin.visitors.partials.empty')
            @endif
        </section>
    </div>

    <!-- Countries + pages -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <section class="{{ $card }} p-5 min-w-0">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Top countries</h2>
            <p class="text-[11px] text-slate-400 mt-0.5 mb-4">Click a country to list its visitors</p>
            <div class="space-y-1">
                @forelse($countries as $row)
                    <a href="{{ $logLink(['country' => $row->country_code]) }}" class="block px-2 py-1.5 -mx-2 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700/50 transition">
                        <span class="flex items-center gap-2.5 text-xs">
                            @include('admin.visitors.partials.flag', ['code' => $row->country_code])
                            <span class="truncate font-semibold text-slate-700 dark:text-slate-200">{{ $row->country ?? $row->country_code }}</span>
                            <span class="ml-auto font-bold text-slate-900 dark:text-white tabular-nums">{{ number_format($row->total) }}</span>
                        </span>
                        <span class="block mt-1.5 h-1.5 rounded-r" style="background: var(--viz-1); width: {{ max(1, round($row->total / $countries->max('total') * 100)) }}%"></span>
                    </a>
                @empty
                    @include('admin.visitors.partials.empty')
                @endforelse
            </div>
        </section>

        <section class="{{ $card }} p-5 min-w-0">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Most viewed pages</h2>
            <p class="text-[11px] text-slate-400 mt-0.5 mb-4">Page views · {{ $periodLabel }}</p>
            <div class="space-y-1">
                @forelse($pages as $row)
                    <div class="px-2 py-1.5 -mx-2" title="{{ $row['path'] }}: {{ number_format($row['total']) }} views by {{ number_format($row['visitors']) }} visitors">
                        <div class="flex items-center gap-3 text-xs h-[15px]">
                            <span class="truncate font-semibold text-slate-700 dark:text-slate-200">{{ $row['path'] === '/' ? '/ (Homepage)' : $row['path'] }}</span>
                            <span class="ml-auto font-bold text-slate-900 dark:text-white tabular-nums">{{ number_format($row['total']) }}</span>
                        </div>
                        <div class="mt-1.5 h-1.5 rounded-r" style="background: var(--viz-1); width: {{ max(1, round($row['total'] / $pages->max('total') * 100)) }}%"></div>
                    </div>
                @empty
                    @include('admin.visitors.partials.empty')
                @endforelse
            </div>
        </section>
    </div>

    <!-- Visitor log -->
    <section id="visitor-log" class="{{ $card }} overflow-hidden scroll-mt-24">
        <div class="p-4 border-b border-slate-200 dark:border-slate-700 space-y-3">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <nav class="flex items-center gap-1 overflow-x-auto" aria-label="Device">
                    @foreach(['' => 'All devices'] + \App\Services\VisitorAnalyticsService::DEVICES as $key => $label)
                        @php $active = (string) $filters['device'] === $key; @endphp
                        <a href="{{ $logLink(['device' => $key]) }}" @if($active) aria-current="true" @endif
                           class="px-3 py-1.5 text-xs font-bold rounded-lg whitespace-nowrap transition {{ $active ? 'bg-brand-50 text-brand-700 dark:bg-slate-700 dark:text-brand-300' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700/60' }}">
                            {{ $label }} <span class="ml-1 font-semibold opacity-70">{{ number_format($key === '' ? $deviceCounts->sum() : ($deviceCounts[$key] ?? 0)) }}</span>
                        </a>
                    @endforeach
                </nav>
                <form method="GET" action="{{ route('admin.visitors.index') }}#visitor-log" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                    @foreach(['period', 'device', 'country'] as $name)
                        @if($filters[$name])<input type="hidden" name="{{ $name }}" value="{{ $filters[$name] }}">@endif
                    @endforeach
                    <select name="account" aria-label="Account" onchange="this.form.requestSubmit()"
                            class="px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 cursor-pointer">
                        <option value="">Everyone</option>
                        <option value="registered" @selected($filters['account'] === 'registered')>Registered users</option>
                        <option value="guest" @selected($filters['account'] === 'guest')>Guests</option>
                    </select>
                    <div class="relative flex-1 sm:w-72">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="User, IP, city, provider or page" aria-label="Search visitors"
                               class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition cursor-pointer">Search</button>
                </form>
            </div>
            @if($filters['country'] || $filters['search'] !== '' || $filters['account'])
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    @if($filters['country'])
                        <a href="{{ $logLink(['country' => null]) }}" class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold" title="Remove this filter">
                            @include('admin.visitors.partials.flag', ['code' => $filters['country']]) {{ $countryName }} <i class="fa-solid fa-xmark text-slate-400"></i>
                        </a>
                    @endif
                    <a href="{{ $logLink(['country' => null, 'search' => null, 'account' => null]) }}" class="font-bold text-brand-600 dark:text-brand-400 hover:underline">Clear filters</a>
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-50/70 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px] whitespace-nowrap">
                        <th class="px-3 py-3">Location · IP</th>
                        <th class="px-3 py-3">Account</th>
                        <th class="px-3 py-3">Internet provider</th>
                        <th class="px-3 py-3">Device</th>
                        <th class="px-3 py-3">Came from</th>
                        <th class="px-3 py-3">Last page</th>
                        <th class="px-3 py-3 text-right">Pages</th>
                        <th class="px-3 py-3">Last seen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/70 text-slate-600 dark:text-slate-300">
                    @forelse($visitors as $visitor)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-700/30 transition cursor-pointer" data-href="{{ route('admin.visitors.show', $visitor) }}">
                            <td class="px-3 py-3">
                                <a href="{{ route('admin.visitors.show', $visitor) }}" class="flex items-center gap-2.5 group">
                                    @include('admin.visitors.partials.flag', ['code' => $visitor->country_code])
                                    <span class="min-w-0">
                                        <span class="block font-bold text-slate-900 dark:text-white group-hover:text-brand-600 whitespace-nowrap">{{ $visitor->location }}</span>
                                        <span class="block text-[11px] text-slate-400 font-mono break-all">{{ $visitor->ip }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="px-3 py-3">
                                @if($visitor->user)
                                    <span class="block font-bold text-slate-900 dark:text-white whitespace-nowrap">{{ $visitor->user->name }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ $visitor->user->email }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-300 text-[11px] font-semibold">Guest</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 max-w-[130px] truncate" title="{{ $visitor->isp }}">{{ $visitor->isp ?? 'Unknown' }}</td>
                            <td class="px-3 py-3 whitespace-nowrap"><i class="{{ $visitor->device_icon }} text-slate-400 w-4 text-center mr-1"></i>{{ $visitor->os }} · {{ $visitor->browser }}</td>
                            <td class="px-3 py-3 max-w-[110px] truncate" title="{{ $visitor->source }}">{{ $visitor->source }}</td>
                            <td class="px-3 py-3 max-w-[150px] truncate" title="{{ $visitor->last_path }}">{{ $visitor->last_path }}</td>
                            <td class="px-3 py-3 text-right font-bold text-slate-900 dark:text-white tabular-nums">{{ number_format($visitor->page_views) }}</td>
                            <td class="px-3 py-3 whitespace-nowrap" title="{{ $visitor->last_seen_at->format('d M Y, h:i A') }}">
                                @if($visitor->is_online)
                                    <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-600 dark:text-emerald-400"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Online</span>
                                @else
                                    {{ $visitor->last_seen_at->diffForHumans() }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">No visitors match. New visitors appear here as soon as they open a page.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($visitors->total())
            <div class="px-4 py-2 border-t border-slate-200 dark:border-slate-700">
                @if($visitors->hasPages())
                    {{ $visitors->links() }}
                @else
                    <p class="py-2 text-xs text-slate-500 dark:text-slate-400">Showing {{ $visitors->firstItem() }}–{{ $visitors->lastItem() }} of {{ $visitors->total() }} {{ Str::plural('visitor', $visitors->total()) }}</p>
                @endif
            </div>
        @endif
    </section>

    @include('admin.visitors.partials.attribution')
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Clicking anywhere on a row opens that visitor
    document.querySelectorAll('tr[data-href]').forEach((row) => row.addEventListener('click', (event) => {
        if (!event.target.closest('a') && !window.getSelection().toString()) window.location = row.dataset.href;
    }));

    document.querySelectorAll('[data-chart-card]').forEach((card) => {
        card.querySelectorAll('[data-show]').forEach((button) => button.addEventListener('click', () => {
            card.querySelectorAll('[data-view]').forEach((view) => view.classList.toggle('hidden', view.dataset.view !== button.dataset.show));
            card.querySelectorAll('[data-show]').forEach((other) => other.setAttribute('aria-pressed', other === button));
        }));
    });

    if (typeof Chart === 'undefined') return;

    const timeline = @json($timeline);
    const months = @json($months);
    const devices = @json($devices);
    const sources = @json($sources);
    const root = document.querySelector('.viz');
    let charts = [];

    const draw = () => {
        charts.forEach((chart) => chart.destroy());
        const styles = getComputedStyle(root);
        const color = (name) => styles.getPropertyValue(`--viz-${name}`).trim();

        Chart.defaults.font.family = "'Plus Jakarta Sans', 'Hind Siliguri', sans-serif";
        Chart.defaults.font.size = 11;
        Chart.defaults.color = color('text');

        const scales = {
            x: { grid: { display: false }, border: { color: color('grid') }, ticks: { maxRotation: 0, autoSkipPadding: 16 } },
            y: { beginAtZero: true, border: { display: false }, grid: { color: color('grid') }, ticks: { precision: 0, maxTicksLimit: 5 } },
        };
        const line = (label, key, name) => ({
            label, data: timeline.map((row) => row[key]), borderColor: color(name), backgroundColor: color(name),
            borderWidth: 2, tension: 0.25, cubicInterpolationMode: 'monotone', pointRadius: timeline.length === 1 ? 4 : 0,
            pointHoverRadius: 5, pointHoverBorderWidth: 2, pointHoverBorderColor: color('surface'),
        });
        const donut = (id, rows, colors) => {
            const canvas = document.getElementById(id);
            return canvas && new Chart(canvas, {
                type: 'doughnut',
                data: { labels: rows.map((row) => row.label), datasets: [{ data: rows.map((row) => row.total), backgroundColor: colors, borderColor: color('surface'), borderWidth: 2 }] },
                options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } },
            });
        };

        charts = [
            new Chart(document.getElementById('timelineChart'), {
                type: 'line',
                data: { labels: timeline.map((row) => row.label), datasets: [line('Visitors', 'visitors', '1'), line('Page views', 'views', '2')] },
                options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: false } }, scales },
            }),
            new Chart(document.getElementById('monthChart'), {
                type: 'bar',
                data: { labels: months.map((row) => row.label), datasets: [{ label: 'Visitors', data: months.map((row) => row.visitors), backgroundColor: color('1'), maxBarThickness: 24, borderRadius: { topLeft: 4, topRight: 4 } }] },
                options: {
                    maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, scales,
                    plugins: { legend: { display: false }, tooltip: { callbacks: { afterLabel: (item) => `Page views: ${months[item.dataIndex].views.toLocaleString()}` } } },
                },
            }),
            donut('deviceChart', devices, ['1', '2', '3'].map(color)),
            donut('sourceChart', sources, sources.map((row, index) => color(row.label === 'Other' ? 'other' : index + 1))),
        ].filter(Boolean);
    };

    draw();
    // Labels are measured with the web font, which can arrive after the first drawing
    document.fonts?.ready.then(draw);
    // Redraw in the right colours when the light/dark button is used
    new MutationObserver(draw).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
});
</script>
@endpush
