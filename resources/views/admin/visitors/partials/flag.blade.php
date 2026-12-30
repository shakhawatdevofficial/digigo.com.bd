{{-- Windows does not draw emoji flags, so these are images --}}
@if($code)
    <img src="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.2.3/flags/4x3/{{ strtolower($code) }}.svg" alt="" width="20" height="15" loading="lazy" class="w-5 h-[15px] rounded-[3px] object-cover shrink-0 ring-1 ring-slate-200 dark:ring-slate-600">
@else
    <i class="fa-solid fa-globe w-5 text-center text-slate-300 dark:text-slate-600 shrink-0"></i>
@endif
