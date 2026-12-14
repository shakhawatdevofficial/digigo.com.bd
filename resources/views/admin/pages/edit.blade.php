@extends('layouts.admin')

@section('title', 'Edit Page - ' . $page->title . ' - DigiGo')

@push('styles')
<!-- Quill.js Rich Text Editor CSS -->
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<style>
    .ql-toolbar.ql-snow {
        border-top-left-radius: 0.75rem;
        border-top-right-radius: 0.75rem;
        border-color: #e2e8f0;
        background-color: #f8fafc;
    }
    .ql-container.ql-snow {
        border-bottom-left-radius: 0.75rem;
        border-bottom-right-radius: 0.75rem;
        border-color: #e2e8f0;
        min-height: 340px;
        font-family: inherit;
        font-size: 0.95rem;
    }
    .dark .ql-toolbar.ql-snow {
        border-color: #334155;
        background-color: #1e293b;
    }
    .dark .ql-container.ql-snow {
        border-color: #334155;
        color: #f8fafc;
        background-color: #0f172a;
    }
    .dark .ql-snow .ql-stroke { stroke: #94a3b8; }
    .dark .ql-snow .ql-fill { fill: #94a3b8; }
    .dark .ql-snow .ql-picker { color: #94a3b8; }
</style>
@endpush

@section('admin_content')
<!-- Page Header -->
<div class="mb-6 flex items-center justify-between">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.pages.index') }}" class="w-9 h-9 rounded-lg border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 transition">
            <i class="fa-solid fa-arrow-left text-sm"></i>
        </a>
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight dark:text-white">
                Edit Page: {{ $page->title }}
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Update content, slug, or publishing status.
            </p>
        </div>
    </div>

    <div>
        <a href="{{ route('page.show', $page->slug) }}" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700 dark:text-slate-200 text-xs font-semibold rounded-lg transition">
            <i class="fa-solid fa-eye"></i>
            <span>View Live</span>
        </a>
    </div>
</div>

<form action="{{ route('admin.pages.update', $page->id) }}" method="POST" id="pageForm">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Main Content Area (8 cols) -->
        <div class="lg:col-span-8 space-y-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs p-6 space-y-6">
                <!-- Title -->
                <div>
                    <label for="title" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Page Title <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="title"
                           id="title"
                           value="{{ old('title', $page->title) }}"
                           required
                           placeholder="e.g. Terms of Service, Privacy Policy"
                           class="w-full px-4 py-2.5 bg-slate-50 border @error('title') border-rose-500 @else border-slate-200 @enderror rounded-xl text-sm text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white focus:outline-none focus:border-brand-600 dark:focus:border-brand-500 transition">
                    @error('title')
                        <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Slug -->
                <div>
                    <label for="slug" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Slug / URL Identifier
                    </label>
                    <div class="flex items-center">
                        <span class="inline-flex items-center px-3 py-2.5 rounded-l-xl border border-r-0 border-slate-200 bg-slate-100 text-slate-500 text-xs font-mono dark:bg-slate-800 dark:border-slate-700 dark:text-slate-400">
                            {{ url('/page') }}/
                        </span>
                        <input type="text"
                               name="slug"
                               id="slug"
                               value="{{ old('slug', $page->slug) }}"
                               placeholder="terms-of-service"
                               class="flex-1 px-4 py-2.5 bg-slate-50 border @error('slug') border-rose-500 @else border-slate-200 @enderror rounded-r-xl text-sm text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white focus:outline-none focus:border-brand-600 dark:focus:border-brand-500 transition font-mono">
                    </div>
                    @error('slug')
                        <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Details (Rich Text Quill Editor) -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Page Content / Details
                    </label>

                    <input type="hidden" name="details" id="hiddenDetails" value="{{ old('details', $page->details) }}">

                    <div id="quillEditorContainer">
                        {!! old('details', $page->details) !!}
                    </div>

                    @error('details')
                        <p class="text-xs text-rose-500 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Sidebar Options (4 cols) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xs p-6 space-y-5">
                <h3 class="font-bold text-slate-900 dark:text-white text-sm border-b border-slate-100 dark:border-slate-800 pb-3">
                    Publishing Settings
                </h3>

                <!-- Status -->
                <div>
                    <label for="status" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-2">
                        Status <span class="text-rose-500">*</span>
                    </label>
                    <select name="status" id="status" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 dark:bg-slate-800 dark:border-slate-700 dark:text-white focus:outline-none focus:border-brand-600">
                        <option value="active" {{ old('status', $page->status) === 'active' ? 'selected' : '' }}>Active (Publicly Visible)</option>
                        <option value="inactive" {{ old('status', $page->status) === 'inactive' ? 'selected' : '' }}>Inactive (Draft / Hidden)</option>
                    </select>
                </div>

                <!-- Meta Details -->
                <div class="space-y-2 text-xs text-slate-500 dark:text-slate-400 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div class="flex items-center justify-between">
                        <span>Created:</span>
                        <span class="font-medium text-slate-700 dark:text-slate-300">{{ $page->created_at->format('M d, Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Last Updated:</span>
                        <span class="font-medium text-slate-700 dark:text-slate-300">{{ $page->updated_at->format('M d, Y h:i A') }}</span>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button type="submit" class="w-full py-3 bg-brand-800 hover:bg-brand-700 text-white font-bold rounded-xl shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk text-sm"></i>
                        <span>Update Page</span>
                    </button>
                    <a href="{{ route('admin.pages.index') }}" class="w-full mt-2 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition flex items-center justify-center dark:bg-slate-800 dark:text-slate-400 dark:hover:bg-slate-700">
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
    // Initialize Quill Rich Text Editor
    const quill = new Quill('#quillEditorContainer', {
        theme: 'snow',
        placeholder: 'Write the page details and policy clauses here...',
        modules: {
            toolbar: [
                [{ 'header': [1, 2, 3, 4, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ 'color': [] }, { 'background': [] }],
                [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                ['blockquote', 'code-block'],
                ['link', 'image'],
                ['clean']
            ]
        }
    });

    // Form submission handler
    const form = document.getElementById('pageForm');
    const hiddenDetails = document.getElementById('hiddenDetails');

    form.addEventListener('submit', function (e) {
        if (quill.getText().trim().length === 0 && !quill.root.querySelector('img')) {
            hiddenDetails.value = '';
        } else {
            hiddenDetails.value = quill.root.innerHTML;
        }
    });
</script>
@endpush
@endsection

