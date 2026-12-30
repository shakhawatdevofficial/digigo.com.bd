@php
    $popupType = setting('popup_type', 'text');
    $popupImage = $popupType === 'image' ? setting_url('popup_image') : null;
    $popupContent = $popupType === 'text' ? setting('popup_content') : null;
    // Admins can check the saved notice with ?preview_popup=1 before switching it on
    $isPopupPreview = request()->boolean('preview_popup') && auth()->user()?->role === 'admin';
@endphp
@if(($isPopupPreview || setting('popup_enabled') === '1') && ($popupImage || $popupContent))
    <style>
        .notice-popup {
            position: fixed;
            inset: 0;
            margin: auto;
            padding: 0;
            border: 0;
            border-radius: 16px;
            background: #ffffff;
            color: #334155;
            box-shadow: 0 25px 60px rgba(15, 23, 42, 0.45);
            overflow: hidden;
            max-width: 92vw;
            max-height: 85vh;
        }
        .notice-popup[open] { display: flex; flex-direction: column; animation: notice-popup-in 0.25s ease-out; }
        .notice-popup::backdrop { background: rgba(15, 23, 42, 0.65); }
        @keyframes notice-popup-in { from { opacity: 0; transform: scale(0.96); } }
        @media (prefers-reduced-motion: reduce) { .notice-popup[open] { animation: none; } }
        html:has(.notice-popup[open]) { overflow: hidden; }

        .notice-popup--text { width: 92vw; min-height: 45vh; }
        @media (min-width: 768px) {
            .notice-popup--text { width: min(55vw, 820px); min-height: 60vh; }
            .notice-popup--image { max-width: 60vw; }
        }
        .notice-popup--image { width: fit-content; height: fit-content; }
        .notice-popup--image img { display: block; width: auto; height: auto; max-width: 100%; max-height: 85vh; }

        .notice-popup__close {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 1;
            width: 40px;
            height: 40px;
            border: 0;
            border-radius: 9999px;
            background: rgba(15, 23, 42, 0.75);
            color: #ffffff;
            font-size: 16px;
            cursor: pointer;
        }
        .notice-popup__close:hover { background: #0f172a; }
        .notice-popup__title {
            margin: 0;
            padding: 20px 64px 16px 24px;
            border-bottom: 1px solid #e2e8f0;
            color: #0f172a;
            font-size: 1.25rem;
            font-weight: 800;
            line-height: 1.35;
        }
        .notice-popup__body { flex: 1; overflow-y: auto; padding: 24px; font-size: 1rem; line-height: 1.75; overflow-wrap: anywhere; }
        .notice-popup--untitled .notice-popup__body { padding-top: 60px; }

        /* Formatting produced by the Quill editor in the admin panel */
        .notice-popup__body p { margin: 0 0 0.5rem; }
        .notice-popup__body h1, .notice-popup__body h2, .notice-popup__body h3 { margin: 0 0 0.75rem; color: #0f172a; font-weight: 800; line-height: 1.35; }
        .notice-popup__body h1 { font-size: 1.75rem; }
        .notice-popup__body h2 { font-size: 1.4rem; }
        .notice-popup__body h3 { font-size: 1.15rem; }
        .notice-popup__body a { color: #2563eb; text-decoration: underline; }
        .notice-popup__body ol { margin: 0 0 0.75rem; padding-left: 1.75rem; list-style: decimal; }
        .notice-popup__body li[data-list="bullet"] { list-style-type: disc; }
        .notice-popup__body .ql-ui { display: none; }
        .notice-popup__body .ql-align-center { text-align: center; }
        .notice-popup__body .ql-align-right { text-align: right; }
        .notice-popup__body .ql-align-justify { text-align: justify; }
        .notice-popup__body li.ql-align-center, .notice-popup__body li.ql-align-right { list-style-position: inside; }
        .notice-popup__body .ql-size-small { font-size: 0.8em; }
        .notice-popup__body .ql-size-large { font-size: 1.4em; }
        .notice-popup__body .ql-size-huge { font-size: 2.1em; line-height: 1.35; }
    </style>

    <dialog id="noticePopup"
        class="notice-popup notice-popup--{{ $popupImage ? 'image' : 'text' }} {{ setting('popup_title') ? '' : 'notice-popup--untitled' }}"
        aria-label="{{ setting('popup_title', 'Important notice') }}">
        <button type="button" class="notice-popup__close" aria-label="Close notice"><i class="fa-solid fa-xmark"></i></button>
        @if($popupImage)
            @if(setting('popup_link'))
                <a href="{{ setting('popup_link') }}"><img src="{{ $popupImage }}" alt="{{ setting('popup_title', 'Important notice') }}"></a>
            @else
                <img src="{{ $popupImage }}" alt="{{ setting('popup_title', 'Important notice') }}">
            @endif
        @else
            @if(setting('popup_title'))
                <h2 class="notice-popup__title">{{ setting('popup_title') }}</h2>
            @endif
            <div class="notice-popup__body">{!! $popupContent !!}</div>
        @endif
    </dialog>

    <script>
        (function () {
            const popup = document.getElementById('noticePopup');
            const isPreview = @json($isPopupPreview);
            const frequency = @json(setting('popup_frequency', 'session'));
            const seenCookie = 'digigo_notice_seen=' + @json(setting('popup_version', '1')) + '-' + frequency;

            if (!isPreview && document.cookie.split('; ').includes(seenCookie)) return;

            popup.querySelector('.notice-popup__close').addEventListener('click', () => popup.close());
            popup.addEventListener('click', (e) => {
                if (e.target !== popup) return;
                const box = popup.getBoundingClientRect();
                const isInside = e.clientX >= box.left && e.clientX <= box.right && e.clientY >= box.top && e.clientY <= box.bottom;
                if (!isInside) popup.close();
            });

            const show = () => {
                popup.showModal();
                if (isPreview) return;
                // Without max-age the cookie ends with the browser session, i.e. once per visit
                const lifetime = { daily: '; max-age=86400', once: '; max-age=31536000' }[frequency] || '';
                document.cookie = seenCookie + '; path=/; SameSite=Lax' + lifetime;
            };

            // Wait for the image so visitors never see an empty box; a broken image shows nothing
            const image = popup.querySelector('.notice-popup--image img');
            if (!image) {
                show();
            } else if (image.complete) {
                if (image.naturalWidth) show();
            } else {
                image.addEventListener('load', show, { once: true });
            }
        })();
    </script>
@endif
