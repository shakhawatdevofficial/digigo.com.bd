@extends('layouts.admin')

@section('title', 'Notice Popup')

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
        min-height: 260px;
        background-color: #ffffff;
        color: #334155;
        font-family: inherit;
        font-size: 0.95rem;
    }
</style>
@endpush

@section('admin_content')
@php
    $inputClass = 'w-full px-3.5 py-2 text-xs bg-slate-50 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg text-slate-800 dark:text-slate-100 focus:outline-none focus:border-brand-600 focus:bg-white dark:focus:bg-slate-900 transition';
    $labelClass = 'block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5';
    // After a failed save an unchecked box is absent from old input
    $isEnabled = $errors->any() ? (bool) old('popup_enabled') : ($settings['popup_enabled'] ?? '0') === '1';
    $type = old('popup_type', ($settings['popup_type'] ?? '') ?: 'text');
    $frequency = old('popup_frequency', ($settings['popup_frequency'] ?? '') ?: 'session');
    $imageUrl = setting_url('popup_image');
@endphp
<form id="noticePopupForm" action="{{ route('admin.appearance.popup.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @method('PUT')

    <!-- Top Action & Breadcrumb Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-brand-600 transition">Dashboard</a>
                <span>/</span>
                <span>Website Appearance</span>
                <span>/</span>
                <span class="text-slate-800 dark:text-slate-200 font-medium">Notice Popup</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Notice Popup</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Show an urgent notice in the middle of the screen when someone visits the website.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ url('/?preview_popup=1') }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold transition">
                <i class="fa-solid fa-eye text-xs"></i>
                <span>Preview Saved Popup</span>
            </a>
            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-floppy-disk text-xs"></i>
                <span>Save Popup</span>
            </button>
        </div>
    </div>

    <!-- Flash Notifications -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 flex items-start gap-3 text-emerald-800 dark:text-emerald-300 text-sm shadow-xs">
            <i class="fa-solid fa-circle-check text-lg shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5"></i>
            <p class="text-xs mt-1">{{ session('success') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm shadow-xs space-y-1">
            <div class="flex items-center gap-2 font-bold text-rose-700 dark:text-rose-400">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
                <span>Popup was not saved:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-600 dark:text-rose-300 pl-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Display Settings -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs grid grid-cols-1 sm:grid-cols-3 gap-4">
        <label class="flex items-center justify-between gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-700 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60 transition">
            <span>
                <span class="block text-sm font-bold text-slate-800 dark:text-slate-100">Show popup</span>
                <span class="block text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Visible to visitors</span>
            </span>
            <input type="checkbox" name="popup_enabled" value="1" {{ $isEnabled ? 'checked' : '' }} class="rounded border-slate-300 text-brand-600 focus:ring-brand-500 w-5 h-5 cursor-pointer">
        </label>

        <div>
            <label for="popup_type" class="{{ $labelClass }}">Popup Type</label>
            <select id="popup_type" name="popup_type" class="{{ $inputClass }}">
                <option value="text" {{ $type === 'text' ? 'selected' : '' }}>Formatted text</option>
                <option value="image" {{ $type === 'image' ? 'selected' : '' }}>Image</option>
            </select>
        </div>

        <div>
            <label for="popup_frequency" class="{{ $labelClass }}">How Often</label>
            <select id="popup_frequency" name="popup_frequency" class="{{ $inputClass }}">
                <option value="session" {{ $frequency === 'session' ? 'selected' : '' }}>Once per visit</option>
                <option value="daily" {{ $frequency === 'daily' ? 'selected' : '' }}>Once every 24 hours</option>
                <option value="once" {{ $frequency === 'once' ? 'selected' : '' }}>Only once per visitor</option>
            </select>
            <p class="text-[11px] text-slate-400 mt-1">When you change the notice, everyone sees it again.</p>
        </div>
    </div>

    <!-- Popup Content -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 shadow-xs space-y-5">
        <div>
            <label for="popup_title" class="{{ $labelClass }}">Title (Optional)</label>
            <input type="text" id="popup_title" name="popup_title" maxlength="150" value="{{ old('popup_title', $settings['popup_title'] ?? '') }}" class="{{ $inputClass }}">
            <p class="text-[11px] text-slate-400 mt-1">For an image popup this is only read out by screen readers.</p>
        </div>

        <div data-popup-type="text" class="{{ $type === 'text' ? '' : 'hidden' }}">
            <span class="{{ $labelClass }}">Notice Text</span>
            <input type="hidden" name="popup_content" id="popupContentInput" value="{{ old('popup_content', $settings['popup_content'] ?? '') }}">
            <div id="popupEditor">{!! old('popup_content', $settings['popup_content'] ?? '') !!}</div>
        </div>

        <div data-popup-type="image" class="space-y-5 {{ $type === 'image' ? '' : 'hidden' }}">
            <div>
                <label for="popup_image" class="{{ $labelClass }}">Popup Image</label>
                <img id="popupImagePreview" src="{{ $imageUrl }}" alt="Popup image" class="max-h-64 w-auto rounded-lg border border-slate-200 dark:border-slate-700 mb-3 {{ $imageUrl ? '' : 'hidden' }}">
                <input type="file" id="popup_image" name="popup_image" accept="image/jpeg,image/png,image/webp,image/gif" class="{{ $inputClass }}">
                <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, WebP or GIF, up to 4 MB. A square image such as 1000 × 1000 px works best.</p>
            </div>
            <div>
                <label for="popup_link" class="{{ $labelClass }}">Image Link (Optional)</label>
                <input type="text" id="popup_link" name="popup_link" value="{{ old('popup_link', $settings['popup_link'] ?? '') }}" placeholder="https://... or /shop" class="{{ $inputClass }} font-mono">
                <p class="text-[11px] text-slate-400 mt-1">Opens when a visitor clicks the image.</p>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
    const popupTypeSelect = document.getElementById('popup_type');
    popupTypeSelect.addEventListener('change', () => {
        document.querySelectorAll('[data-popup-type]').forEach(section => {
            section.classList.toggle('hidden', section.dataset.popupType !== popupTypeSelect.value);
        });
    });

    document.getElementById('popup_image').addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (!file) return;
        const preview = document.getElementById('popupImagePreview');
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
    });

    const popupEditor = new Quill('#popupEditor', {
        theme: 'snow',
        placeholder: 'Write the notice here...',
        modules: {
            toolbar: [
                [{ 'header': [1, 2, 3, false] }, { 'size': ['small', false, 'large', 'huge'] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ 'color': [] }, { 'background': [] }],
                [{ 'align': [] }],
                [{ 'list': 'ordered' }, { 'list': 'bullet' }],
                ['link'],
                ['clean']
            ]
        }
    });

    document.getElementById('noticePopupForm').addEventListener('submit', () => {
        const isEmpty = popupEditor.getText().trim().length === 0;
        document.getElementById('popupContentInput').value = isEmpty ? '' : popupEditor.root.innerHTML;
    });
</script>
@endpush
@endsection
