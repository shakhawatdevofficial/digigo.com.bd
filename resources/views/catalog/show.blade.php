<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ $product->name }} - Catalog | {{ setting('site_name', 'DigiGo') }}</title>
    <meta name="description" content="{{ Str::limit(strip_tags($product->short_description ?: $product->description), 160) }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Browser Favicon -->
    <link rel="icon" href="{{ default_site_favicon() }}">

    <!-- Google Fonts: Plus Jakarta Sans & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Outfit:wght@500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap"
        rel="stylesheet">

    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f5f3ff',
                            100: '#ede9fe',
                            200: '#ddd6fe',
                            300: '#c4b5fd',
                            400: '#a78bfa',
                            500: '#8b5cf6',
                            600: '#7c3aed',
                            700: '#6d28d9',
                            800: '#5b21b6',
                            900: '#4c1d95',
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'Hind Siliguri', 'sans-serif'],
                        display: ['Outfit', 'Plus Jakarta Sans', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        .font-display {
            font-family: 'Outfit', 'Plus Jakarta Sans', sans-serif;
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Hind Siliguri', sans-serif;
            background: linear-gradient(180deg, #f3edff 0%, #f9f6ff 30%, #f6f0fe 70%, #ede3fc 100%);
            min-height: 100vh;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1edfa;
        }

        ::-webkit-scrollbar-thumb {
            background: #c4b5fd;
            border-radius: 9999px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #a78bfa;
        }

        /* Modal Inner Scrollbar */
        .custom-modal-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-modal-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 9999px;
        }

        .custom-modal-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }

        .custom-modal-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .custom-modal-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 #f1f5f9;
        }

        /* Render HTML Content from Admin Editor cleanly */
        .product-description-html {
            color: #334155;
            line-height: 1.75;
            font-size: 0.95rem;
        }

        .product-description-html p {
            margin-bottom: 1rem;
        }

        .product-description-html h1,
        .product-description-html h2,
        .product-description-html h3,
        .product-description-html h4 {
            color: #0f172a;
            font-weight: 800;
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
        }

        .product-description-html h2 {
            font-size: 1.4rem;
        }

        .product-description-html h3 {
            font-size: 1.2rem;
        }

        .product-description-html ul,
        .product-description-html ol {
            margin-left: 1.5rem;
            margin-bottom: 1rem;
        }

        .product-description-html ul {
            list-style-type: disc;
        }

        .product-description-html ol {
            list-style-type: decimal;
        }

        .product-description-html li {
            margin-bottom: 0.35rem;
        }

        .product-description-html img {
            max-width: 100%;
            height: auto;
            border-radius: 0.75rem;
            margin: 1.25rem 0;
        }

        .product-description-html a {
            color: #7c3aed;
            text-decoration: underline;
        }
    </style>
</head>

<body class="text-slate-800 antialiased selection:bg-purple-600 selection:text-white flex flex-col min-h-screen">

    <!-- Toast Notification Container -->
    <div id="catalogToastContainer"
        class="fixed top-5 right-5 z-50 flex flex-col gap-2 pointer-events-none max-w-sm w-full px-4"></div>

    <!-- =========================================================================
         Header Navigation Bar: Back to Catalog Button & Contact Us Link
         ========================================================================= -->
    <header class="w-full z-20 pt-4 sm:pt-6 md:pt-8 px-4 sm:px-8 lg:px-12 xl:px-16 pointer-events-auto">
        <div class="w-full flex items-center justify-between gap-4">
            <!-- Left: Back Button (Links back to Catalog) -->
            <a href="{{ route('catalog') }}"
                class="inline-flex items-center gap-2 px-3.5 py-1.5 sm:px-4.5 sm:py-2 rounded-full border border-purple-200 bg-white/90 hover:bg-purple-600 text-purple-700 hover:text-white text-xs sm:text-sm font-bold shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer group"
                title="Back to Catalog">
                <i class="fa-solid fa-arrow-left text-xs transition-transform group-hover:-translate-x-1"></i>
                <span>Back to Catalog</span>
            </a>

            <!-- Right: Contact Us Button -->
            <button type="button"
                onclick="openContactModal()"
                class="inline-flex items-center gap-2 px-3.5 py-1.5 sm:px-4.5 sm:py-2 rounded-full border border-purple-200 bg-white/90 hover:bg-purple-600 text-purple-700 hover:text-white text-xs sm:text-sm font-bold shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer group"
                title="Contact Us">
                <i class="fa-solid fa-headset text-xs transition-transform group-hover:scale-110"></i>
                <span>Contact Us</span>
            </button>
        </div>
    </header>

    <!-- =========================================================================
         Main Product Grid Container
         ========================================================================= -->
    <main class="w-full px-4 sm:px-8 lg:px-12 xl:px-16 flex-1 py-6 sm:py-8 max-w-7xl mx-auto">

        <!-- Breadcrumbs Navigation -->
        <nav class="flex items-center gap-2 text-xs sm:text-sm text-slate-500 mb-6 flex-wrap" aria-label="Breadcrumb">
            <a href="{{ route('homepage') }}" class="hover:text-purple-700 transition">Home</a>
            <span>/</span>
            <span class="text-slate-900 font-bold truncate max-w-xs">{{ $product->name }}</span>
        </nav>

        <!-- Product Main Card (Left: Main Image | Right: Details & Buy Now) -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-8 lg:p-10 shadow-sm border border-purple-100">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

                <!-- Left Column: Main Product Image Only (NO Thumbnail Gallery Below) -->
                <div class="lg:col-span-5 w-full">
                    <div class="relative aspect-square w-full rounded-2xl sm:rounded-3xl overflow-hidden bg-slate-50 border border-slate-100 shadow-sm group">
                        @if($product->thumbnail_url)
                            <img src="{{ $product->thumbnail_url }}"
                                alt="{{ $product->name }}"
                                class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-300 block">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-tr from-purple-600 to-indigo-600 text-white p-6">
                                <i class="fa-solid fa-shapes text-5xl text-purple-200 mb-3"></i>
                                <span class="text-lg font-bold text-center">{{ $product->name }}</span>
                            </div>
                        @endif

                        @if($product->is_featured)
                            <span class="absolute top-3 right-3 bg-amber-400 text-amber-950 text-xs font-black px-3 py-1 rounded-full shadow-sm flex items-center gap-1 z-10">
                                <i class="fa-solid fa-star text-[10px]"></i>
                                Featured
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Right Column: Product Information, Price & Buy Now -->
                <div class="lg:col-span-7 flex flex-col justify-between space-y-5">
                    <div>
                        <!-- Badges: Category & Stock Status -->
                        <div class="flex items-center gap-2 flex-wrap mb-3">
                            @if($product->category)
                                <a href="{{ route('category.show', $product->category->slug) }}"
                                    class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-100 hover:bg-purple-100 transition">
                                    {{ $product->category->name }}
                                </a>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-100">
                                    Digital Product
                                </span>
                            @endif

                            <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                                <i class="fa-solid fa-circle-check text-[10px]"></i> In Stock (Instant Delivery)
                            </span>
                        </div>

                        <!-- Product Title -->
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            {{ $product->name }}
                        </h1>

                        <!-- Ratings and Reviews -->
                        <div class="flex items-center gap-2 mt-2.5 text-xs sm:text-sm">
                            <div class="flex items-center text-amber-400 gap-0.5">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="fa-solid fa-star text-xs"></i>
                                @endfor
                            </div>
                            <span class="font-bold text-slate-800">{{ number_format((float) $product->rating, 1) }}</span>
                            <span class="text-slate-400">|</span>
                            <span class="text-slate-500 font-medium">
                                {{ $product->reviews->count() > 0 ? $product->reviews->count() . ' reviews' : 'No reviews yet' }}
                            </span>
                        </div>

                        <!-- Price Banner -->
                        <div class="mt-5 p-4 sm:p-5 rounded-2xl bg-purple-50/60 border border-purple-100/80 flex items-baseline gap-3">
                            <span id="catalogEffectivePrice" class="text-3xl sm:text-4xl font-black text-purple-700">
                                ৳{{ number_format($effectivePrice) }}
                            </span>

                            @if($oldPrice && $oldPrice > $effectivePrice)
                                <span id="catalogOldPrice" class="text-base sm:text-lg text-slate-400 line-through">
                                    ৳{{ number_format($oldPrice) }}
                                </span>

                                @php
                                    $discountPct = round((($oldPrice - $effectivePrice) / $oldPrice) * 100);
                                @endphp
                                @if($discountPct > 0)
                                    <span id="catalogDiscountBadge" class="bg-red-500 text-white text-[11px] font-bold px-2 py-0.5 rounded-full">
                                        {{ $discountPct }}% OFF
                                    </span>
                                @endif
                            @endif
                        </div>

                        <!-- Subscription Packages / Plans (Matches Product Details Page) -->
                        @if(!empty($product->plans) && count($product->plans) > 0)
                            <div class="mt-5 space-y-2.5">
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                                    Select Subscription Plan / Validity:
                                </label>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                    @foreach($product->plans as $plan)
                                        <button type="button"
                                            onclick="selectCatalogPlan(this, {{ $plan->id }}, {{ $plan->effective_price }}, {{ $plan->sale_price ? $plan->price : 'null' }})"
                                            class="catalog-plan-btn p-3 rounded-xl border text-left transition {{ ($defaultPlan?->id == $plan->id) ? 'border-purple-600 bg-purple-50/60 ring-2 ring-purple-600/20' : 'border-slate-200 bg-white hover:border-purple-300' }}">
                                            <p class="text-xs font-bold text-slate-900 leading-tight">{{ $plan->name }}</p>
                                            <div class="flex items-baseline gap-1.5 mt-1">
                                                <span class="text-sm font-extrabold text-purple-700">৳{{ number_format($plan->effective_price) }}</span>
                                                @if($plan->sale_price)
                                                    <span class="text-[10px] text-slate-400 line-through">৳{{ number_format($plan->price) }}</span>
                                                @endif
                                            </div>
                                            @if($plan->validity)
                                                <p class="text-[10px] text-slate-500 mt-0.5"><i class="fa-solid fa-clock text-[9px] mr-0.5"></i>{{ is_numeric($plan->validity) ? $plan->validity . ' Days' : $plan->validity }}</p>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Key Service Features Checklist -->
                        @php
                            $featuresList = !empty($product->features) && is_array($product->features)
                                ? $product->features
                                : [
                                    'Instant automated delivery after payment',
                                    '100% Genuine subscription license guaranteed',
                                    'Full support & warranty coverage included'
                                ];
                        @endphp
                        <div class="mt-6 space-y-2.5">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-900 uppercase tracking-wider">
                                Key Service Features:
                            </h3>
                            <ul class="space-y-2 text-xs sm:text-sm text-slate-700">
                                @foreach($featuresList as $feature)
                                    <li class="flex items-start gap-2.5">
                                        <i class="fa-solid fa-check text-purple-600 mt-1 shrink-0 text-xs"></i>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <!-- Buy Now Button (Links to Main Product Details Page) -->
                    <div class="pt-6 border-t border-slate-100">
                        <a href="{{ route('product.show', $product->slug) }}"
                            id="buyNowBtn"
                            class="inline-flex w-full sm:w-auto min-w-[220px] h-13 p-4 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-blue-700 text-white font-black text-base shadow-lg shadow-purple-600/25 hover:shadow-xl hover:shadow-purple-600/35 transition-all transform hover:-translate-y-0.5 cursor-pointer items-center justify-center gap-2.5 group"
                            title="Buy Now - View on Product Page">
                            <i class="fa-solid fa-bolt text-amber-300 text-sm transition-transform group-hover:scale-125"></i>
                            <span>Buy Now</span>
                        </a>
                    </div>

                </div>

            </div>
        </div>

        <!-- =========================================================================
             Product Description Section: Renders Content set via Admin HTML Editor
             ========================================================================= -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-6 sm:p-8 lg:p-10 border border-purple-100 shadow-sm mt-8">
            <div class="border-b border-slate-100 pb-4 mb-6">
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 border-b-2 border-purple-600 inline-block pb-4 -mb-4.5">
                    Product Description
                </h2>
            </div>

            <!-- HTML Content from Admin Editor -->
            <div class="product-description-html">
                @if(!empty($product->description))
                    {!! $product->description !!}
                @elseif(!empty($product->short_description))
                    <p>{{ $product->short_description }}</p>
                @else
                    <p class="text-slate-400 italic">No detailed description has been provided for this product yet.</p>
                @endif
            </div>
        </div>

    </main>

    <!-- =========================================================================
         Footer Accent Waves
         ========================================================================= -->
    <footer class="relative w-full overflow-hidden pointer-events-none select-none z-0 mt-auto">
        <img src="{{ asset('assets/images/catalog/footer_geometry.png') }}" alt="Footer Geometry Decoration"
            class="w-full h-auto max-h-36 sm:max-h-52 md:max-h-64 object-cover sm:object-contain object-bottom mx-auto block">
    </footer>

    <!-- =========================================================================
         Contact Modal with Backdrop Overlay, Cancel Button, & AJAX Submission
         ========================================================================= -->
    <div id="contactModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="contactModalTitle">
        <!-- Backdrop Overlay (Click Outside to Close) -->
        <div id="contactModalBackdrop" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity duration-300" onclick="closeContactModal()"></div>

        <!-- Modal Dialog Container (Safe Flex Centering with Scrollable Viewport Fallback) -->
        <div class="fixed inset-0 z-10 overflow-y-auto p-3 sm:p-6 flex items-center justify-center">
            <!-- Modal Card (Strict max-height so it always fits phone screen, flex-col with scrollable body) -->
            <div id="contactModalCard"
                 class="relative bg-white rounded-2xl sm:rounded-3xl max-w-2xl w-full shadow-2xl border border-purple-100 transform transition-all duration-300 scale-95 opacity-0 my-auto max-h-[92vh] sm:max-h-[88vh] flex flex-col overflow-hidden">

                <!-- Header (Pinned at top - always visible) -->
                <div class="flex items-start justify-between gap-4 p-4 sm:p-6 pb-3 sm:pb-4 border-b border-slate-100 shrink-0 bg-white">
                    <div>
                        <h2 id="contactModalTitle" class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight">
                            Have Any Inquiries? <span class="text-purple-600">Let's Talk!</span>
                        </h2>
                        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1">
                            Fill out the form below and our customer support team will reply within a few hours.
                        </p>
                    </div>

                    <!-- Top Close (X) Button -->
                    <button type="button"
                            onclick="closeContactModal()"
                            class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center transition cursor-pointer shrink-0"
                            title="Close Modal">
                        <i class="fa-solid fa-xmark text-sm sm:text-base"></i>
                    </button>
                </div>

                <!-- Form wraps scrollable body & pinned footer -->
                <form id="modalContactForm" action="{{ route('contact.send') }}" method="POST" class="flex-1 flex flex-col min-h-0 overflow-hidden">
                    @csrf

                    <!-- Scrollable Form Body with Visible Scrollbar -->
                    <div class="flex-1 overflow-y-auto p-4 sm:p-6 py-3 sm:py-4 custom-modal-scrollbar space-y-3.5 sm:space-y-4">
                        <!-- Success Alert -->
                        <div id="modalContactSuccess" class="hidden p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-base mt-0.5 shrink-0"></i>
                            <div>
                                <h4 class="font-bold text-emerald-900">Message Sent Successfully!</h4>
                                <p id="modalContactSuccessMsg" class="text-xs mt-0.5 text-emerald-700">Thank you! Your message has been sent successfully. We will get back to you shortly.</p>
                            </div>
                        </div>

                        <!-- Error Alert -->
                        <div id="modalContactError" class="hidden p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-exclamation text-rose-600 text-base mt-0.5 shrink-0"></i>
                            <div class="flex-1">
                                <h4 class="font-bold text-rose-900">Please check the errors below</h4>
                                <ul id="modalContactErrorList" class="text-xs list-disc list-inside mt-1 space-y-0.5 text-rose-700"></ul>
                            </div>
                        </div>

                        <!-- 2 Columns: Name & Email -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                            <!-- Your Name -->
                            <div>
                                <label for="modal_name" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    YOUR NAME <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="text"
                                           name="name"
                                           id="modal_name"
                                           required
                                           placeholder="e.g. Shakil Ahmed"
                                           class="w-full h-10 sm:h-11 pl-9 sm:pl-10 pr-3.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 transition">
                                    <i class="fa-regular fa-user absolute left-3 sm:left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs sm:text-sm"></i>
                                </div>
                                <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="name"></span>
                            </div>

                            <!-- Email Address -->
                            <div>
                                <label for="modal_email" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    EMAIL ADDRESS <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="email"
                                           name="email"
                                           id="modal_email"
                                           required
                                           placeholder="e.g. shakil@example.com"
                                           class="w-full h-10 sm:h-11 pl-9 sm:pl-10 pr-3.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 transition">
                                    <i class="fa-regular fa-envelope absolute left-3 sm:left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs sm:text-sm"></i>
                                </div>
                                <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="email"></span>
                            </div>
                        </div>

                        <!-- 2 Columns: Phone Number & Subject -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                            <!-- Phone Number -->
                            <div>
                                <label for="modal_phone" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    PHONE NUMBER <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="tel"
                                           name="phone"
                                           id="modal_phone"
                                           required
                                           placeholder="e.g. 01700000000"
                                           class="w-full h-10 sm:h-11 pl-9 sm:pl-10 pr-3.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 transition">
                                    <i class="fa-solid fa-phone absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs sm:text-sm"></i>
                                </div>
                                <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="phone"></span>
                            </div>

                            <!-- Subject -->
                            <div>
                                <label for="modal_subject" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                    SUBJECT <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="text"
                                           name="subject"
                                           id="modal_subject"
                                           required
                                           placeholder="e.g. License Activation Query"
                                           class="w-full h-10 sm:h-11 pl-9 sm:pl-10 pr-3.5 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 transition">
                                    <i class="fa-regular fa-bookmark absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs sm:text-sm"></i>
                                </div>
                                <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="subject"></span>
                            </div>
                        </div>

                        <!-- Message -->
                        <div>
                            <label for="modal_message" class="block text-[11px] sm:text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                MESSAGE <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <textarea name="message"
                                          id="modal_message"
                                          rows="3"
                                          required
                                          placeholder="Please describe your question, issue, or order requirements in detail..."
                                          class="w-full p-3 pl-9 sm:pl-10 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 transition"></textarea>
                                <i class="fa-regular fa-comment-dots absolute left-3 sm:left-3.5 top-3 text-slate-400 text-xs sm:text-sm"></i>
                            </div>
                            <span class="field-error text-[11px] text-rose-600 font-medium mt-1 hidden" data-field="message"></span>
                        </div>
                    </div>

                    <!-- Footer (Pinned at bottom - always visible on all devices) -->
                    <div class="p-3.5 sm:p-5 pt-3 sm:pt-4 border-t border-slate-100 bg-slate-50/70 shrink-0 flex items-center justify-end gap-2.5 sm:gap-3">
                        <button type="button"
                                onclick="closeContactModal()"
                                class="px-4 sm:px-5 h-10 sm:h-11 rounded-xl border border-slate-300 hover:bg-slate-200 text-slate-700 font-bold text-xs sm:text-sm transition cursor-pointer">
                            Cancel
                        </button>

                        <button type="submit"
                                id="modalContactSubmitBtn"
                                class="px-5 sm:px-7 h-10 sm:h-11 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs sm:text-sm shadow-md shadow-blue-600/25 transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                            <span id="modalContactSpinner" class="hidden">
                                <i class="fa-solid fa-circle-notch fa-spin text-xs"></i>
                            </span>
                            <span id="modalContactIcon">
                                <i class="fa-solid fa-paper-plane text-xs"></i>
                            </span>
                            <span id="modalContactSubmitText">Send Message</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Modal Open / Close Controller
        window.openContactModal = function() {
            const modal = document.getElementById('contactModal');
            const card = document.getElementById('contactModalCard');
            if (!modal || !card) return;

            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');

            setTimeout(() => {
                card.classList.remove('scale-95', 'opacity-0');
                card.classList.add('scale-100', 'opacity-100');
            }, 10);
        };

        window.closeContactModal = function() {
            const modal = document.getElementById('contactModal');
            const card = document.getElementById('contactModalCard');
            if (!modal || !card) return;

            card.classList.remove('scale-100', 'opacity-100');
            card.classList.add('scale-95', 'opacity-0');

            setTimeout(() => {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }, 200);
        };

        // Close on Escape Key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.closeContactModal();
            }
        });

        // Contact Modal AJAX Form Handling
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('modalContactForm');
            if (!form) return;

            const submitBtn = document.getElementById('modalContactSubmitBtn');
            const submitText = document.getElementById('modalContactSubmitText');
            const submitIcon = document.getElementById('modalContactIcon');
            const submitSpinner = document.getElementById('modalContactSpinner');
            const successBox = document.getElementById('modalContactSuccess');
            const successMsg = document.getElementById('modalContactSuccessMsg');
            const errorBox = document.getElementById('modalContactError');
            const errorList = document.getElementById('modalContactErrorList');
            const fieldErrorSpans = form.querySelectorAll('.field-error');

            const clearErrors = () => {
                errorBox.classList.add('hidden');
                errorList.innerHTML = '';
                fieldErrorSpans.forEach(span => {
                    span.textContent = '';
                    span.classList.add('hidden');
                });
                form.querySelectorAll('.border-rose-500').forEach(input => {
                    input.classList.remove('border-rose-500');
                    input.classList.add('border-slate-300');
                });
            };

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                clearErrors();
                successBox.classList.add('hidden');

                // Client side validation
                const fields = ['name', 'email', 'phone', 'subject', 'message'];
                let clientHasError = false;

                fields.forEach(field => {
                    const input = form.querySelector(`[name="${field}"]`);
                    if (!input || !input.value.trim()) {
                        clientHasError = true;
                        input.classList.remove('border-slate-300');
                        input.classList.add('border-rose-500');
                        const errSpan = form.querySelector(`.field-error[data-field="${field}"]`);
                        if (errSpan) {
                            errSpan.textContent = `The ${field} field is required.`;
                            errSpan.classList.remove('hidden');
                        }
                    }
                });

                if (clientHasError) {
                    errorBox.classList.remove('hidden');
                    const li = document.createElement('li');
                    li.textContent = 'Please fill out all required fields.';
                    errorList.appendChild(li);
                    return;
                }

                // Loading State
                submitBtn.disabled = true;
                submitSpinner.classList.remove('hidden');
                submitIcon.classList.add('hidden');
                submitText.textContent = 'Sending...';

                const formData = new FormData(form);
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || ''
                    }
                })
                .then(async (response) => {
                    const data = await response.json();
                    if (!response.ok) {
                        throw { status: response.status, data: data };
                    }
                    return data;
                })
                .then(data => {
                    form.reset();
                    successBox.classList.remove('hidden');
                    successMsg.textContent = data.message || 'Thank you! Your message has been sent successfully.';
                    if (window.showCatalogToast) {
                        window.showCatalogToast('Thank you! Your message has been sent successfully.', 'success');
                    }
                    setTimeout(() => {
                        window.closeContactModal();
                        successBox.classList.add('hidden');
                    }, 2500);
                })
                .catch(err => {
                    errorBox.classList.remove('hidden');
                    if (err.data && err.data.errors) {
                        Object.keys(err.data.errors).forEach(key => {
                            const messages = err.data.errors[key];
                            const errSpan = form.querySelector(`.field-error[data-field="${key}"]`);
                            if (errSpan) {
                                errSpan.textContent = messages[0];
                                errSpan.classList.remove('hidden');
                            }
                            const input = form.querySelector(`[name="${key}"]`);
                            if (input) {
                                input.classList.remove('border-slate-300');
                                input.classList.add('border-rose-500');
                            }
                            messages.forEach(msg => {
                                const li = document.createElement('li');
                                li.textContent = msg;
                                errorList.appendChild(li);
                            });
                        });
                    } else {
                        const li = document.createElement('li');
                        li.textContent = (err.data && err.data.message) ? err.data.message : 'Something went wrong. Please try again.';
                        errorList.appendChild(li);
                    }
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitSpinner.classList.add('hidden');
                    submitIcon.classList.remove('hidden');
                    submitText.textContent = 'Send Message';
                });
            });
        });

        // Toast Notification System
        window.showCatalogToast = function(message, type = 'success') {
            const container = document.getElementById('catalogToastContainer');
            if (!container) return;

            const isSuccess = type === 'success';
            const toast = document.createElement('div');
            toast.className = `pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-2xl border shadow-xl backdrop-blur-md transition-all duration-300 transform translate-y-3 opacity-0 ${
                isSuccess
                    ? 'bg-slate-900/95 text-white border-purple-500/50 shadow-purple-950/20'
                    : 'bg-rose-900/95 text-white border-rose-700 shadow-rose-950/20'
            }`;

            const iconClass = isSuccess ? 'fa-solid fa-circle-check text-emerald-400' :
                'fa-solid fa-circle-exclamation text-rose-300';

            toast.innerHTML = `
                <div class="w-7 h-7 rounded-lg ${isSuccess ? 'bg-emerald-500/20' : 'bg-rose-500/20'} flex items-center justify-center shrink-0">
                    <i class="${iconClass} text-sm"></i>
                </div>
                <div class="flex-1 text-xs font-semibold leading-relaxed pr-2">
                    ${message}
                </div>
                <button type="button" class="text-slate-400 hover:text-white transition p-1 shrink-0" aria-label="Close">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            `;

            container.appendChild(toast);

            requestAnimationFrame(() => {
                toast.classList.remove('translate-y-3', 'opacity-0');
                toast.classList.add('translate-y-0', 'opacity-100');
            });

            const closeToast = () => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-2', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            };

            toast.querySelector('button')?.addEventListener('click', closeToast);
            setTimeout(closeToast, 4000);
        };

        // Plan selection update
        window.selectCatalogPlan = function(btn, planId, effectivePrice, oldPrice) {
            document.querySelectorAll('.catalog-plan-btn').forEach(b => {
                b.classList.remove('border-purple-600', 'bg-purple-50/60', 'ring-2', 'ring-purple-600/20');
                b.classList.add('border-slate-200', 'bg-white');
            });
            btn.classList.remove('border-slate-200', 'bg-white');
            btn.classList.add('border-purple-600', 'bg-purple-50/60', 'ring-2', 'ring-purple-600/20');

            const priceEl = document.getElementById('catalogEffectivePrice');
            if (priceEl) {
                priceEl.textContent = '৳' + Number(effectivePrice).toLocaleString();
            }

            const oldPriceEl = document.getElementById('catalogOldPrice');
            const discountBadge = document.getElementById('catalogDiscountBadge');

            if (oldPrice && Number(oldPrice) > Number(effectivePrice)) {
                if (oldPriceEl) {
                    oldPriceEl.textContent = '৳' + Number(oldPrice).toLocaleString();
                    oldPriceEl.classList.remove('hidden');
                }
                const pct = Math.round(((Number(oldPrice) - Number(effectivePrice)) / Number(oldPrice)) * 100);
                if (discountBadge && pct > 0) {
                    discountBadge.textContent = pct + '% OFF';
                    discountBadge.classList.remove('hidden');
                }
            } else {
                if (oldPriceEl) oldPriceEl.classList.add('hidden');
                if (discountBadge) discountBadge.classList.add('hidden');
            }
        };
    </script>
</body>

</html>

