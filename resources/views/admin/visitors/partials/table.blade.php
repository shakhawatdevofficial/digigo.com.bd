<div data-view="table" class="hidden max-h-64 overflow-y-auto">
    <table class="w-full text-xs text-left">
        <thead class="sticky top-0 bg-white dark:bg-slate-800 text-slate-500 dark:text-slate-400">
            <tr><th class="py-2 font-bold">{{ $heading }}</th><th class="py-2 font-bold text-right">Visitors</th><th class="py-2 pr-2 font-bold text-right">Page views</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/70 text-slate-700 dark:text-slate-200 tabular-nums">
            @foreach($rows as $row)
                <tr><td class="py-1.5">{{ $row['label'] }}</td><td class="py-1.5 text-right">{{ number_format($row['visitors']) }}</td><td class="py-1.5 pr-2 text-right">{{ number_format($row['views']) }}</td></tr>
            @endforeach
        </tbody>
    </table>
</div>
