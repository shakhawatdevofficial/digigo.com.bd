<div class="flex p-0.5 rounded-lg bg-slate-100 dark:bg-slate-900 text-[11px] font-bold">
    @foreach(['chart' => 'Chart', 'table' => 'Table'] as $view => $label)
        <button type="button" data-show="{{ $view }}" aria-pressed="{{ $view === 'chart' ? 'true' : 'false' }}"
                class="px-2.5 py-1 rounded-md text-slate-500 dark:text-slate-400 aria-pressed:bg-white aria-pressed:text-slate-900 aria-pressed:shadow-xs dark:aria-pressed:bg-slate-700 dark:aria-pressed:text-white transition cursor-pointer">{{ $label }}</button>
    @endforeach
</div>
