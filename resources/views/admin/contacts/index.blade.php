@extends('layouts.admin')

@section('title', 'Contact Inquiries & Messages')

@section('content')
<div class="space-y-6">

    <!-- Page Header & Stats -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">Customer Contact Messages</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Review, manage, and respond to inquiries submitted through the website contact form.</p>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 dark:bg-slate-800 dark:border-slate-700 text-slate-700 dark:text-slate-300 shadow-xs">
                <i class="fa-solid fa-address-book text-brand-600"></i>
                Total: <strong class="text-slate-900 dark:text-white">{{ $totalCount }}</strong>
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 border border-blue-200 dark:bg-blue-950/40 dark:border-blue-800 text-blue-700 dark:text-blue-300 shadow-xs">
                <i class="fa-solid fa-envelope text-blue-500"></i>
                Unread: <strong>{{ $unreadCount }}</strong>
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 border border-slate-200 dark:bg-slate-800 dark:border-slate-700 text-slate-600 dark:text-slate-400 shadow-xs">
                <i class="fa-solid fa-envelope-open text-slate-400"></i>
                Read: <strong>{{ $readCount }}</strong>
            </span>
        </div>
    </div>

    <!-- Filters & Search Toolbar -->
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700/80 p-4 shadow-xs">
        <form method="GET" action="{{ route('admin.contacts.index') }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-1 items-center gap-2 max-w-md">
                <div class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </div>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Search by name, email, phone, subject..."
                           class="w-full h-10 pl-9 pr-4 text-xs sm:text-sm bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg focus:outline-none focus:border-brand-600 text-slate-900 dark:text-slate-100 transition">
                </div>
                @if($search || $status)
                    <a href="{{ route('admin.contacts.index') }}" class="px-3 py-2 text-xs font-medium text-slate-500 hover:text-rose-600 dark:text-slate-400 transition" title="Clear Filters">
                        Clear
                    </a>
                @endif
            </div>

            <!-- Status Tabs Filter -->
            <div class="flex items-center gap-1.5 shrink-0 overflow-x-auto">
                <a href="{{ route('admin.contacts.index', ['search' => $search]) }}"
                   class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ empty($status) ? 'bg-brand-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-700/60 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300' }}">
                    All ({{ $totalCount }})
                </a>
                <a href="{{ route('admin.contacts.index', ['search' => $search, 'status' => 'unread']) }}"
                   class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $status === 'unread' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-700/60 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300' }}">
                    Unread ({{ $unreadCount }})
                </a>
                <a href="{{ route('admin.contacts.index', ['search' => $search, 'status' => 'read']) }}"
                   class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $status === 'read' ? 'bg-slate-700 text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-700/60 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300' }}">
                    Read ({{ $readCount }})
                </a>
            </div>
        </form>
    </div>

    <!-- Bulk Action Form & Contacts Table -->
    <form method="POST" action="{{ route('admin.contacts.bulk') }}" id="bulkForm">
        @csrf
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700/80 shadow-xs overflow-hidden">
            
            <!-- Bulk Action Toolbar -->
            <div class="px-5 py-3 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3 bg-slate-50/50 dark:bg-slate-900/40">
                <div class="flex items-center gap-2">
                    <select name="action" class="h-9 px-3 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-xs text-slate-700 dark:text-slate-200 focus:outline-none focus:border-brand-600">
                        <option value="">Bulk Actions</option>
                        <option value="mark_read">Mark as Read</option>
                        <option value="mark_unread">Mark as Unread</option>
                        <option value="delete">Delete Selected</option>
                    </select>
                    <button type="submit" class="h-9 px-3.5 rounded-lg bg-slate-200 dark:bg-slate-700 hover:bg-slate-300 dark:hover:bg-slate-600 text-xs font-bold text-slate-700 dark:text-slate-200 transition">
                        Apply
                    </button>
                </div>
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Showing {{ $messages->firstItem() ?? 0 }} - {{ $messages->lastItem() ?? 0 }} of {{ $messages->total() }} inquiries
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50/70 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px]">
                            <th class="px-4 py-3.5 w-10 text-center">
                                <input type="checkbox" id="selectAllCheckbox" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            </th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Sender</th>
                            <th class="px-5 py-3.5">Subject & Message</th>
                            <th class="px-5 py-3.5">Date</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60">
                        @forelse($messages as $msg)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-900/40 transition {{ $msg->isUnread() ? 'bg-blue-50/30 dark:bg-blue-950/20 font-medium' : '' }}">
                                <td class="px-4 py-3.5 text-center">
                                    <input type="checkbox" name="selected_ids[]" value="{{ $msg->id }}" class="row-checkbox rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($msg->isUnread())
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse"></span>
                                            Unread
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                            <i class="fa-solid fa-check text-[9px]"></i> Read
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900 dark:text-white text-sm">
                                        {{ $msg->name }}
                                    </div>
                                    <div class="flex items-center gap-3 text-slate-500 dark:text-slate-400 text-xs mt-0.5">
                                        <a href="mailto:{{ $msg->email }}" class="hover:text-brand-600 transition flex items-center gap-1">
                                            <i class="fa-regular fa-envelope text-[10px]"></i> {{ $msg->email }}
                                        </a>
                                        <a href="tel:{{ $msg->phone }}" class="hover:text-brand-600 transition flex items-center gap-1">
                                            <i class="fa-solid fa-phone text-[10px]"></i> {{ $msg->phone }}
                                        </a>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 max-w-md">
                                    <a href="{{ route('admin.contacts.show', $msg->id) }}" class="block group">
                                        <span class="font-bold text-slate-800 dark:text-slate-200 group-hover:text-brand-600 transition text-xs sm:text-sm line-clamp-1">
                                            {{ $msg->subject }}
                                        </span>
                                        <span class="text-slate-500 dark:text-slate-400 text-xs line-clamp-1 mt-0.5 font-normal">
                                            {{ Str::limit($msg->message, 85) }}
                                        </span>
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-slate-500 dark:text-slate-400 text-xs">
                                    <div>{{ $msg->created_at->format('M d, Y') }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $msg->created_at->format('h:i A') }} ({{ $msg->created_at->diffForHumans() }})</div>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.contacts.show', $msg->id) }}"
                                           class="w-8 h-8 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 dark:bg-blue-950 dark:hover:bg-blue-900 dark:text-blue-400 flex items-center justify-center transition"
                                           title="View Message">
                                            <i class="fa-regular fa-eye text-xs"></i>
                                        </a>
                                        <button type="submit"
                                                formaction="{{ route('admin.contacts.toggle-status', $msg->id) }}"
                                                class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-300 flex items-center justify-center transition"
                                                title="{{ $msg->isUnread() ? 'Mark as Read' : 'Mark as Unread' }}">
                                            <i class="fa-solid {{ $msg->isUnread() ? 'fa-envelope-open' : 'fa-envelope' }} text-xs"></i>
                                        </button>
                                        <button type="button"
                                                onclick="if(confirm('Are you sure you want to delete this message?')) { document.getElementById('delete-form-{{ $msg->id }}').submit(); }"
                                                class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950 dark:hover:bg-rose-900 dark:text-rose-400 flex items-center justify-center transition"
                                                title="Delete Message">
                                            <i class="fa-regular fa-trash-can text-xs"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-slate-500 dark:text-slate-400">
                                    <div class="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                        <i class="fa-solid fa-inbox text-lg"></i>
                                    </div>
                                    <p class="font-bold text-slate-700 dark:text-slate-200 text-sm">No contact messages found</p>
                                    <p class="text-xs text-slate-400 mt-1">When users submit inquiries through the contact page, they will appear here.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($messages->hasPages())
                <div class="px-5 py-4 border-t border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/40">
                    {{ $messages->links() }}
                </div>
            @endif

        </div>
    </form>

    <!-- Hidden Individual Delete Forms -->
    @foreach($messages as $msg)
        <form id="delete-form-{{ $msg->id }}" action="{{ route('admin.contacts.destroy', $msg->id) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('selectAllCheckbox');
    const rowCheckboxes = document.querySelectorAll('.row-checkbox');

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            rowCheckboxes.forEach(cb => cb.checked = selectAll.checked);
        });
    }

    const bulkForm = document.getElementById('bulkForm');
    if (bulkForm) {
        bulkForm.addEventListener('submit', function (e) {
            const action = bulkForm.querySelector('select[name="action"]').value;
            if (!action) {
                e.preventDefault();
                alert('Please select an action to apply.');
                return;
            }
            const checkedCount = document.querySelectorAll('.row-checkbox:checked').length;
            if (checkedCount === 0) {
                e.preventDefault();
                alert('Please select at least one message.');
                return;
            }
            if (action === 'delete') {
                if (!confirm(`Are you sure you want to delete ${checkedCount} message(s)?`)) {
                    e.preventDefault();
                }
            }
        });
    }
});
</script>
@endpush
@endsection
