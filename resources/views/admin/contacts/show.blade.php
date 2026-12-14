@extends('layouts.admin')

@section('title', 'View Message #' . $contact->id)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Breadcrumb & Back Button -->
    <div class="flex items-center justify-between gap-4">
        <nav class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('admin.contacts.index') }}" class="hover:text-brand-600 transition">Contact Messages</a>
            <span>/</span>
            <span class="text-slate-900 dark:text-white font-semibold">Message #{{ $contact->id }}</span>
        </nav>

        <a href="{{ route('admin.contacts.index') }}"
           class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-white border border-slate-200 dark:bg-slate-800 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition shadow-xs">
            <i class="fa-solid fa-arrow-left text-[10px]"></i>
            <span>Back to Messages</span>
        </a>
    </div>

    <!-- Main Message Card -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-xs overflow-hidden">
        
        <!-- Header -->
        <div class="p-6 border-b border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50/50 dark:bg-slate-900/40">
            <div>
                <div class="flex items-center gap-2.5 mb-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $contact->isUnread() ? 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                        <i class="fa-solid {{ $contact->isUnread() ? 'fa-envelope' : 'fa-envelope-open' }} text-[10px]"></i>
                        {{ ucfirst($contact->status) }}
                    </span>
                    <span class="text-xs text-slate-400">
                        Received {{ $contact->created_at->format('F d, Y \a\t h:i A') }} ({{ $contact->created_at->diffForHumans() }})
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                    {{ $contact->subject }}
                </h1>
            </div>

            <!-- Actions Bar -->
            <div class="flex items-center gap-2 shrink-0">
                <form action="{{ route('admin.contacts.toggle-status', $contact->id) }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 transition flex items-center gap-2 shadow-xs cursor-pointer">
                        <i class="fa-solid {{ $contact->isUnread() ? 'fa-envelope-open' : 'fa-envelope' }} text-slate-500"></i>
                        <span>Mark as {{ $contact->isUnread() ? 'Read' : 'Unread' }}</span>
                    </button>
                </form>

                <form action="{{ route('admin.contacts.destroy', $contact->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this message?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:hover:bg-rose-900/60 dark:text-rose-400 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-regular fa-trash-can text-xs"></i>
                        <span>Delete</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            
            <!-- Sender Information Box -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/80 dark:border-slate-700/60">
                <!-- Name -->
                <div>
                    <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Sender Name</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm sm:text-base mt-0.5 block">
                        {{ $contact->name }}
                    </span>
                </div>

                <!-- Email -->
                <div>
                    <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Email Address</span>
                    <a href="mailto:{{ $contact->email }}?subject={{ urlencode('Re: ' . $contact->subject) }}" class="font-semibold text-brand-600 hover:underline text-sm mt-0.5 inline-flex items-center gap-1.5">
                        <i class="fa-regular fa-envelope text-xs"></i>
                        <span>{{ $contact->email }}</span>
                    </a>
                </div>

                <!-- Phone -->
                <div>
                    <span class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider">Phone Number</span>
                    <div class="flex items-center gap-3 mt-0.5">
                        <a href="tel:{{ $contact->phone }}" class="font-semibold text-slate-800 dark:text-slate-200 hover:text-brand-600 text-sm inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-phone text-xs text-slate-400"></i>
                            <span>{{ $contact->phone }}</span>
                        </a>
                        @php
                            $cleanPhone = preg_replace('/[^0-9]/', '', $contact->phone);
                        @endphp
                        @if($cleanPhone)
                            <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" rel="noopener noreferrer" class="text-emerald-600 hover:text-emerald-700 text-xs font-bold inline-flex items-center gap-1" title="Chat on WhatsApp">
                                <i class="fa-brands fa-whatsapp text-sm"></i>
                                <span>WhatsApp</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Message Body -->
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">Message Content</h4>
                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-sm text-slate-800 dark:text-slate-200 leading-relaxed font-normal whitespace-pre-wrap selection:bg-brand-100">
{{ $contact->message }}
                </div>
            </div>

            <!-- Technical details (IP, Agent) -->
            @if($contact->ip_address || $contact->user_agent)
                <div class="pt-4 border-t border-slate-100 dark:border-slate-700/60 flex flex-wrap items-center justify-between gap-3 text-[11px] text-slate-400">
                    @if($contact->ip_address)
                        <div>
                            <span>IP Address:</span> <strong class="text-slate-600 dark:text-slate-300">{{ $contact->ip_address }}</strong>
                        </div>
                    @endif
                    @if($contact->user_agent)
                        <div class="truncate max-w-md" title="{{ $contact->user_agent }}">
                            <span>Browser / Agent:</span> {{ Str::limit($contact->user_agent, 60) }}
                        </div>
                    @endif
                </div>
            @endif

            <!-- Quick Direct Action Buttons -->
            <div class="pt-2 flex flex-wrap items-center gap-3">
                <a href="mailto:{{ $contact->email }}?subject={{ urlencode('Re: ' . $contact->subject) }}&body={{ urlencode("\n\n--- Original Inquiry ---\n" . $contact->message) }}"
                   class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-600/20 transition flex items-center gap-2">
                    <i class="fa-solid fa-reply text-xs"></i>
                    <span>Reply via Email</span>
                </a>

                @if($cleanPhone)
                    <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode("Hello {$contact->name}, regarding your inquiry on DigiGo (\"{$contact->subject}\"): ") }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition flex items-center gap-2">
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                        <span>Contact via WhatsApp</span>
                    </a>
                @endif
            </div>

        </div>

    </div>

</div>
@endsection
