<li class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
    <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background: {{ $color }}"></span>
    <span class="truncate" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
    <span class="ml-auto font-bold text-slate-900 dark:text-white tabular-nums">{{ number_format($row['total']) }}</span>
    <span class="w-10 text-right text-slate-400 tabular-nums">{{ $row['percent'] }}%</span>
</li>
