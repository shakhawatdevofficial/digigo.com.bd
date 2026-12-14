@extends('layouts.site')

@section('title', $page->title . ' - ' . setting('site_name', 'DigiGo'))

@push('styles')
<style>
    .page-content {
        color: #334155;
        font-size: 1rem;
        line-height: 1.85;
    }
    .page-content p {
        margin-bottom: 1.25rem;
    }
    .page-content h1,
    .page-content h2,
    .page-content h3,
    .page-content h4 {
        color: #0f172a;
        font-weight: 800;
        margin-top: 2rem;
        margin-bottom: 0.75rem;
        line-height: 1.35;
    }
    .page-content h1 { font-size: 1.75rem; }
    .page-content h2 {
        font-size: 1.45rem;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 0.5rem;
    }
    .page-content h3 { font-size: 1.25rem; }
    .page-content h4 { font-size: 1.1rem; }
    .page-content ul {
        list-style-type: disc !important;
        margin-left: 1.75rem !important;
        margin-bottom: 1.25rem !important;
    }
    .page-content ol {
        list-style-type: decimal !important;
        margin-left: 1.75rem !important;
        margin-bottom: 1.25rem !important;
    }
    .page-content li {
        margin-bottom: 0.5rem;
    }
    .page-content strong {
        color: #0f172a;
        font-weight: 700;
    }
    .page-content a {
        color: #2563eb;
        text-decoration: underline;
        font-weight: 600;
        transition: color 0.2s;
    }
    .page-content a:hover {
        color: #1d4ed8;
    }
    .page-content img {
        max-width: 100%;
        height: auto;
        border-radius: 0.75rem;
        margin: 1.5rem 0;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }
    .page-content blockquote {
        border-left: 4px solid #2563eb;
        padding-left: 1.25rem;
        font-style: italic;
        color: #475569;
        margin: 1.5rem 0;
        background: #f8fafc;
        padding-top: 0.75rem;
        padding-bottom: 0.75rem;
        border-radius: 0 0.75rem 0.75rem 0;
    }
    .page-content pre,
    .page-content code {
        background: #f1f5f9;
        color: #0f172a;
        border-radius: 0.375rem;
        font-family: monospace;
        font-size: 0.9em;
    }
    .page-content pre {
        padding: 1rem;
        overflow-x: auto;
        margin-bottom: 1.25rem;
    }
    .page-content code {
        padding: 0.15rem 0.35rem;
    }
</style>
@endpush

@section('content')
<div class="max-w-[1000px] mx-auto px-4 sm:px-6 py-8 sm:py-12">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs sm:text-sm text-slate-500 mb-6" aria-label="Breadcrumb">
        <a href="{{ url('/') }}" class="hover:text-blue-600 transition">Home</a>
        <span>/</span>
        <span class="text-slate-900 font-semibold truncate">{{ $page->title }}</span>
    </nav>

    <!-- Main Card -->
    <article class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-6 sm:p-10 md:p-12">
        <!-- Page Title & Meta -->
        <header class="border-b border-slate-100 pb-6 mb-8">
            <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight mb-3">
                {{ $page->title }}
            </h1>
            <div class="flex items-center gap-4 text-xs text-slate-400">
                <span class="flex items-center gap-1.5">
                    <i class="fa-regular fa-clock"></i>
                    Last Updated: {{ $page->updated_at->format('M d, Y') }}
                </span>
            </div>
        </header>

        <!-- Rich Text Details -->
        <div class="page-content">
            @if(!empty($page->details))
                {!! $page->details !!}
            @else
                <p class="text-slate-400 italic">No content available for this page yet.</p>
            @endif
        </div>
    </article>
</div>
@endsection

