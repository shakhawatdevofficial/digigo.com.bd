@extends('layouts.admin')

@section('title', 'Pages Management - DigiGo')

@section('admin_content')
<!-- Page Header -->
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white">
            Pages Management
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Create, edit, and manage custom website pages (Privacy Policy, Refund Policy, Terms, etc.).
        </p>
    </div>

    <div>
        <a href="{{ route('admin.pages.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-800 hover:bg-brand-700 text-white dark:bg-brand-600 dark:hover:bg-brand-700 text-sm font-semibold rounded-lg shadow-sm transition cursor-pointer">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Add New Page</span>
        </a>
    </div>
</div>

<!-- Stat Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total Pages</p>
            <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-file-lines"></i>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Active & Live</p>
            <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ $stats['active'] }}</p>
        </div>
        <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-circle-check"></i>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs flex items-center justify-between">
        <div>
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Draft / Inactive</p>
            <p class="text-2xl font-black text-slate-500 dark:text-slate-400 mt-1">{{ $stats['inactive'] }}</p>
        </div>
        <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400 flex items-center justify-center text-lg">
            <i class="fa-solid fa-eye-slash"></i>
        </div>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="mb-6 p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
    <form action="{{ route('admin.pages.index') }}" method="GET" class="flex flex-col sm:flex-row sm:items-center gap-3">
        <!-- Search Input -->
        <div class="relative flex-1">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                <i class="fa-solid fa-magnifying-glass text-xs"></i>
            </div>
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Search page by title or slug..."
                   class="w-full h-10 pl-9 pr-4 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 focus:bg-white text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-100 dark:focus:border-brand-500 transition">
        </div>

        <!-- Status Filter -->
        <div class="w-full sm:w-44">
            <select name="status" class="w-full h-10 px-3 text-xs sm:text-sm bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-brand-600 text-slate-700 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">
                <option value="">All Statuses</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>

        <!-- Buttons -->
        <div class="flex items-center gap-2 shrink-0">
            <button type="submit" class="px-4 h-10 bg-slate-800 hover:bg-slate-900 text-white text-xs sm:text-sm font-semibold rounded-lg transition dark:bg-slate-700 dark:hover:bg-slate-600 cursor-pointer">
                Filter
            </button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('admin.pages.index') }}" class="px-3 h-10 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs sm:text-sm font-medium rounded-lg flex items-center justify-center transition dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700">
                    Clear
                </a>
            @endif
        </div>
    </form>
</div>

<!-- Flash Message -->
@if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2 text-sm dark:bg-emerald-950/50 dark:border-emerald-800 dark:text-emerald-300">
        <i class="fa-solid fa-circle-check text-emerald-600"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

<!-- Pages Table -->
<div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
            <thead class="bg-slate-50 dark:bg-slate-800/60 text-xs uppercase font-bold text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                <tr>
                    <th class="px-6 py-4">Title & Slug</th>
                    <th class="px-6 py-4">Public URL</th>
                    <th class="px-6 py-4 text-center">Status</th>
                    <th class="px-6 py-4">Last Updated</th>
                    <th class="px-6 py-4 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($pages as $page)
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                        <!-- Title & Slug -->
                        <td class="px-6 py-4">
                            <div class="font-bold text-slate-900 dark:text-white text-sm">
                                {{ $page->title }}
                            </div>
                            <div class="text-xs text-slate-400 dark:text-slate-500 font-mono mt-0.5">
                                slug: /{{ $page->slug }}
                            </div>
                        </td>

                        <!-- Public URL -->
                        <td class="px-6 py-4">
                            <a href="{{ route('page.show', $page->slug) }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-mono font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:underline">
                                <span>/page/{{ $page->slug }}</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            </a>
                        </td>

                        <!-- Status with Toggle Form -->
                        <td class="px-6 py-4 text-center">
                            <form action="{{ route('admin.pages.toggle-status', $page->id) }}" method="POST" class="inline-block">
                                @csrf
                                <button type="submit" title="Click to toggle status" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold transition cursor-pointer {{ $page->status === 'active' ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-400' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $page->status === 'active' ? 'bg-emerald-600' : 'bg-slate-400' }}"></span>
                                    <span>{{ ucfirst($page->status) }}</span>
                                </button>
                            </form>
                        </td>

                        <!-- Last Updated -->
                        <td class="px-6 py-4 text-xs text-slate-500 dark:text-slate-400">
                            {{ $page->updated_at->format('M d, Y') }}
                            <div class="text-[11px] text-slate-400">{{ $page->updated_at->format('h:i A') }}</div>
                        </td>

                        <!-- Actions -->
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('page.show', $page->slug) }}" target="_blank" title="View Live Page" class="p-2 text-slate-500 hover:text-brand-600 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition">
                                    <i class="fa-solid fa-eye text-xs"></i>
                                </a>
                                <a href="{{ route('admin.pages.edit', $page->id) }}" title="Edit Page" class="p-2 text-slate-500 hover:text-brand-600 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition">
                                    <i class="fa-solid fa-pen-to-square text-xs"></i>
                                </a>
                                <button type="button"
                                        class="js-custom-delete p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition cursor-pointer"
                                        data-action="{{ route('admin.pages.destroy', $page->id) }}"
                                        data-title="Delete Page: {{ $page->title }}"
                                        data-message="Are you sure you want to delete '{{ addslashes($page->title) }}'? This action cannot be undone."
                                        title="Delete Page">
                                    <i class="fa-solid fa-trash text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">
                            <div class="flex flex-col items-center justify-center">
                                <i class="fa-regular fa-folder-open text-4xl mb-3 text-slate-300 dark:text-slate-600"></i>
                                <p class="text-sm font-semibold">No pages found</p>
                                <p class="text-xs text-slate-400 mt-1">Get started by creating your first custom page.</p>
                                <a href="{{ route('admin.pages.create') }}" class="mt-4 inline-flex items-center gap-1.5 px-3.5 py-2 bg-brand-800 hover:bg-brand-700 text-white text-xs font-semibold rounded-lg transition">
                                    <i class="fa-solid fa-plus text-[10px]"></i>
                                    <span>Create Page</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($pages->hasPages())
        <div class="p-4 border-t border-slate-200 dark:border-slate-800">
            {{ $pages->links() }}
        </div>
    @endif
</div>
@endsection

