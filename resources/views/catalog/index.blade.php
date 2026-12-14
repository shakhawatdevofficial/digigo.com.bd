<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Product Catalog - Explore Our Digital Products | {{ setting('site_name', 'DigiGo') }}</title>
    <meta name="description"
        content="Explore our complete catalog of digital software, subscription keys, AI tools, and entertainment services.">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Browser Favicon -->
    <link rel="icon" href="{{ default_site_favicon() }}">

    <!-- Google Fonts: Plus Jakarta Sans, Outfit, and Hind Siliguri -->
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

        /* Product Card Glow and Hover */
        .catalog-card {
            transition: all 0.28s ease;
        }

        .catalog-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 18px 30px -8px rgba(124, 58, 237, 0.16);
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
    </style>
</head>

<body class="text-slate-800 antialiased selection:bg-purple-600 selection:text-white flex flex-col min-h-screen">


    <div class="flex justify-center items-center w-full my-4">
        <a href="https://www.freelancer.com.de/" target="_blank">
            <img src="{{ asset('assets/images/catalog/logo_fdet.png') }}" alt="Hero Background" class="brightness-0 h-8">
        </a>
    </div>

    <!-- Floating Navbar on Top of the Hero Background -->
    <header class="w-full z-20 pt-4 sm:pt-6 md:pt-8 px-4 sm:px-8 lg:px-12 xl:px-16 pointer-events-auto">
        <!-- Desktop Header (sm and up) -->
        <div class="hidden sm:flex w-full items-center justify-between gap-4">
            <!-- Left: DigiGo Logo -->
            <a href="{{ route('homepage') }}" class="flex items-center shrink-0 group min-w-[130px] md:min-w-[160px]"
                aria-label="DigiGo Homepage">
                <img src="{{ default_site_logo() }}" alt="{{ setting('site_name', 'DigiGo') }}"
                    class="h-8 md:h-10 w-auto max-w-[130px] md:max-w-[160px] object-contain transition-transform group-hover:scale-105">
            </a>

            <!-- Center: Product Catalog Title -->
            <div class="font-display text-center flex-1 px-2">
                <h1 class="text-2xl md:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Product <span class="text-purple-600">Catalog</span>
                </h1>
                <p class="text-xs md:text-sm font-semibold text-slate-500 mt-1 tracking-wide">
                    Explore Our Digital Products
                </p>
            </div>

            <!-- Right: Freelancer Logo & Contact Us Link -->
            <div class="flex items-center justify-end gap-3 sm:gap-4 shrink-0 min-w-[130px] md:min-w-[160px]">
                <button type="button"
                    onclick="openContactModal()"
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-full border border-purple-200 bg-white/90 hover:bg-purple-600 text-purple-700 hover:text-white text-xs sm:text-sm font-bold shadow-xs hover:shadow-md transition-all duration-200 cursor-pointer group"
                    title="Contact Us">
                    <i class="fa-solid fa-headset text-xs transition-transform group-hover:scale-110"></i>
                    <span>Contact Us</span>
                </button>
            </div>
        </div>

        <!-- Mobile Header (< sm: Clean 2-Row Layout, No Squishing, No Freelancer Logo) -->
        <div class="flex sm:hidden flex-col gap-2.5 w-full">
            <!-- Mobile Row 1: DigiGo Logo on Left, Contact Us on Right -->
            <div class="flex items-center justify-between w-full">
                <a href="{{ route('homepage') }}" class="shrink-0" aria-label="DigiGo Homepage">
                    <img src="{{ default_site_logo() }}" alt="{{ setting('site_name', 'DigiGo') }}"
                        class="h-7 w-auto max-w-[120px] object-contain">
                </a>

                <button type="button"
                    onclick="openContactModal()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-purple-200 bg-white/95 hover:bg-purple-600 text-purple-700 hover:text-white text-xs font-bold shadow-xs cursor-pointer active:scale-95 transition-all group"
                    title="Contact Us">
                    <i class="fa-solid fa-headset text-[11px] text-purple-600 group-hover:text-white"></i>
                    <span>Contact Us</span>
                </button>
            </div>

            <!-- Mobile Row 2: Product Catalog Title Centered Full Width -->
            <div class="font-display text-center w-full pt-0.5">
                <h1 class="text-xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    Product <span class="text-purple-600">Catalog</span>
                </h1>
                <p class="text-[11px] font-semibold text-slate-500 mt-0.5 tracking-wide">
                    Explore Our Digital Products
                </p>
            </div>
        </div>
    </header>

    <!-- =========================================================================
         Category Section Header: "Digital Product | All Digital Product" (Full Width)
         Left: Title | Right: Button
         ========================================================================= -->
    <section class="hidden w-full px-4 sm:px-8 lg:px-12 xl:px-16 mt-4 sm:mt-8 mb-6" aria-label="Catalog Title Bar">
        <div class="w-full flex items-center justify-between flex-wrap gap-4 pb-2">


            <!-- Left: Icon & Section Title -->
            <div class="flex items-center gap-3">


                <img src="{{ asset('assets/images/digigo logo.png') }}" alt="Hero Background" class="h-8">

                <div class="flex items-baseline gap-2 sm:gap-3 flex-wrap">
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                        Digital Product
                    </h2>

                </div>
            </div>

            <!-- Right: All Digital Product Pill Button -->
            <a href="{{ route('search', ['product_type' => 'digital']) }}"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-purple-600/25 hover:shadow-lg hover:shadow-purple-600/35 transition-all transform hover:-translate-y-0.5 cursor-pointer">
                <span>All Digital Product</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </a>
        </div>
    </section>

    <!-- =========================================================================
         Product Grid: 4 Products Per Row, Full Width & Fully Responsive
         ========================================================================= -->
    <main class="w-full mt-10 px-4 sm:px-8 lg:px-12 xl:px-16 flex-1 pb-12">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-4 gap-5 sm:gap-6 w-full">

            {{-- Loop through actual catalog products from database --}}
            @forelse($catalogProducts as $product)
                <div
                    class="catalog-card rounded-2xl sm:rounded-3xl bg-white p-3 sm:p-3.5 shadow-sm border border-purple-100/80 flex flex-col justify-between group transition-all duration-300 hover:shadow-lg hover:-translate-y-1">
                    <div>
                        <!-- Product Image (Full Image, Edge-to-Edge in Container, No Border, Clickable to Product Page) -->
                        <a href="{{ route('catalog.product.show', $product->slug) }}"
                            class="block rounded-xl sm:rounded-2xl overflow-hidden relative w-full aspect-square bg-slate-100 cursor-pointer group/img"
                            title="View {{ $product->name }}">
                            @if ($product->thumbnail_url)
                                <img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}"
                                    class="w-full h-full object-cover object-center group-hover/img:scale-105 transition-transform duration-300 block cursor-pointer">
                            @else
                                <div
                                    class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-tr from-purple-600 to-indigo-600 text-white p-4">
                                    <i class="fa-solid fa-bolt text-2xl text-purple-200 mb-1"></i>
                                    <span
                                        class="font-bold text-xs text-center line-clamp-2">{{ $product->name }}</span>
                                </div>
                            @endif

                            @if ($product->is_featured)
                                <span
                                    class="absolute top-2.5 right-2.5 bg-amber-400 text-amber-950 text-[10px] font-black px-2 py-0.5 rounded-full shadow-xs flex items-center gap-1 z-10 pointer-events-none">
                                    <i class="fa-solid fa-star text-[8px]"></i>
                                    Featured
                                </span>
                            @endif
                        </a>

                        <!-- Product Title (Clickable to Product Page) -->
                        <h3 class="text-base sm:text-lg font-black text-slate-900 group-hover:text-purple-700 transition-colors mt-3 line-clamp-1"
                            title="{{ $product->name }}">
                            <a href="{{ route('catalog.product.show', $product->slug) }}"
                                class="cursor-pointer hover:underline decoration-purple-500">
                                {{ $product->name }}
                            </a>
                        </h3>

                        <!-- Category & Brand Badges (Clickable) -->
                        <div class="flex items-center gap-1.5 sm:gap-2 mt-2.5 flex-wrap">
                            {{-- Category Badge: Links to category page --}}
                            @if ($product->category)
                                <a href="{{ route('category.show', $product->category->slug) }}"
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-purple-50 hover:bg-purple-100 text-purple-700 hover:text-purple-800 border border-purple-100 transition-colors cursor-pointer truncate max-w-[150px]"
                                    title="Category: {{ $product->category->name }}">
                                    {{ $product->category->name }}
                                </a>
                            @else
                                <span
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-100">
                                    {{ $product->isDigital() ? 'Digital Product' : 'Physical Item' }}
                                </span>
                            @endif

                            {{-- Brand Badge: Shows brand logo image only and links to brand page --}}
                            @if ($product->brand)
                                <a href="{{ route('brand.show', $product->brand->slug) }}"
                                    class="inline-flex items-center justify-center py-0.5 px-2 rounded-full bg-slate-50 hover:bg-purple-50 border border-slate-200 hover:border-purple-300 transition-all cursor-pointer shadow-2xs group/brand"
                                    title="Brand: {{ $product->brand->name }}">
                                    @if ($product->brand->logo_url)
                                        <img src="{{ $product->brand->logo_url }}" alt="{{ $product->brand->name }}"
                                            class="h-6 sm:h-6 w-auto max-w-[48px] object-contain shrink-0 transition-transform group-hover/brand:scale-105">
                                    @else
                                        <span
                                            class="text-[11px] font-semibold text-slate-600 group-hover/brand:text-purple-700 px-1">{{ $product->brand->name }}</span>
                                    @endif
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <!-- Fallback sample cards if no products marked as catalog yet -->
                <div class="col-span-full text-center py-12">
                    <i class="fa-solid fa-box-open text-4xl sm:text-5xl text-purple-600 mb-3"></i>
                    <h3 class="text-lg sm:text-xl font-bold text-slate-900">No Catalog Products Found</h3>
                    <p class="text-sm sm:text-base text-slate-500 mt-1">We couldn't find any products marked as catalog
                        yet. Please check back later.</p>
                </div>
            @endforelse

        </div>

        <!-- =========================================================================
             Dynamic Pagination (Driven by Laravel Paginator)
             ========================================================================= -->
        <div class="mt-10 sm:mt-14 flex items-center justify-center">
            @if ($catalogProducts->hasPages())
                <nav class="inline-flex items-center gap-1.5 bg-white/90 backdrop-blur-xs p-1.5 rounded-full border border-purple-200/80 shadow-xs"
                    aria-label="Pagination">
                    {{-- Previous Page Link --}}
                    @if ($catalogProducts->onFirstPage())
                        <span
                            class="w-8 h-8 rounded-full flex items-center justify-center text-slate-300 text-xs cursor-not-allowed">
                            <i class="fa-solid fa-arrow-left"></i>
                        </span>
                    @else
                        <a href="{{ $catalogProducts->previousPageUrl() }}"
                            class="w-8 h-8 rounded-full text-slate-600 hover:text-purple-700 hover:bg-purple-50 flex items-center justify-center text-xs transition"
                            aria-label="Previous">
                            <i class="fa-solid fa-arrow-left"></i>
                        </a>
                    @endif

                    {{-- Dynamic Numbers Range --}}
                    @foreach ($catalogProducts->getUrlRange(1, $catalogProducts->lastPage()) as $page => $url)
                        @if ($page == $catalogProducts->currentPage())
                            <span
                                class="w-8 h-8 rounded-full bg-purple-600 text-white flex items-center justify-center font-bold text-xs shadow-xs">
                                {{ $page }}
                            </span>
                        @elseif ($page <= 2 || $page >= $catalogProducts->lastPage() - 1 || abs($page - $catalogProducts->currentPage()) <= 1)
                            <a href="{{ $url }}"
                                class="w-8 h-8 rounded-full text-slate-600 hover:text-purple-700 hover:bg-purple-50 flex items-center justify-center font-bold text-xs transition">
                                {{ $page }}
                            </a>
                        @elseif (abs($page - $catalogProducts->currentPage()) == 2)
                            <span class="px-1 text-slate-400 text-xs">...</span>
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($catalogProducts->hasMorePages())
                        <a href="{{ $catalogProducts->nextPageUrl() }}"
                            class="w-8 h-8 rounded-full text-slate-600 hover:text-purple-700 hover:bg-purple-50 flex items-center justify-center text-xs transition"
                            aria-label="Next">
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    @else
                        <span
                            class="w-8 h-8 rounded-full flex items-center justify-center text-slate-300 text-xs cursor-not-allowed">
                            <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    @endif
                </nav>
            @elseif($catalogProducts->total() > 0)
                <div
                    class="inline-flex items-center gap-1.5 bg-white/90 backdrop-blur-xs px-4 py-2 rounded-full border border-purple-200/80 shadow-xs text-xs font-semibold text-slate-500">
                    Showing all {{ $catalogProducts->total() }}
                    {{ Str::plural('product', $catalogProducts->total()) }} in catalog
                </div>
            @endif
        </div>

    </main>

    <!-- =========================================================================
         Bottom CTA Banner Card: QR Code & Order Text
         ========================================================================= -->
    <section class="mt-8 sm:mt-12 mb-6 sm:-mb-20 md:-mb-24 lg:-mb-28 w-full relative z-10 px-4 sm:px-8 lg:px-12"
        aria-label="Catalog Order Call to Action">
        <div
            class="max-w-5xl mx-auto rounded-3xl p-5 sm:p-7 bg-gradient-to-r from-purple-100/95 via-purple-50/90 to-purple-100/95 border border-purple-200/90 shadow-md relative overflow-hidden flex flex-col md:flex-row items-center justify-between gap-5 sm:gap-8">

            <!-- Left: Viewfinder Corner Bracket QR Code Box -->
            <div
                class="relative p-2.5 sm:p-3 bg-white rounded-2xl shadow-xs shrink-0 flex items-center justify-center">
                <!-- 4 Purple Viewfinder Focus Corner Brackets -->
                <span
                    class="absolute top-1 left-1 w-4 h-4 border-t-2 border-l-2 border-purple-600 rounded-tl-md"></span>
                <span
                    class="absolute top-1 right-1 w-4 h-4 border-t-2 border-r-2 border-purple-600 rounded-tr-md"></span>
                <span
                    class="absolute bottom-1 left-1 w-4 h-4 border-b-2 border-l-2 border-purple-600 rounded-bl-md"></span>
                <span
                    class="absolute bottom-1 right-1 w-4 h-4 border-b-2 border-r-2 border-purple-600 rounded-br-md"></span>

                <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&data={{ urlencode('https://digigo.com.bd') }}&color=1a103c"
                    alt="Scan to order catalog products" class="w-20 h-20 sm:w-24 sm:h-24 object-contain">
            </div>

            <!-- Subtle Vertical Divider -->
            <div class="h-16 w-[1.5px] bg-purple-200/90 hidden md:block shrink-0"></div>

            <!-- Middle: Bengali Call to Action Heading -->
            <div class="flex-1 text-center md:text-left">
                <h3 class="text-xl sm:text-2xl lg:text-[26px] font-black text-slate-900 leading-snug tracking-tight">
                    Scan করে <a href="https://digigo.com.bd" target="_blank" rel="noopener noreferrer"
                        class="text-purple-700 font-extrabold hover:underline" title="Visit digigo.com.bd">Digigo</a>
                    থেকে <br>
                    আপনার পছন্দের <span class="text-slate-900 font-bold">Digital Product</span> <br>
                    এখনই <span class="text-purple-700 font-black relative inline-block">Order<svg
                            class="absolute -bottom-1 left-0 w-full h-2 text-purple-600 overflow-visible"
                            viewBox="0 0 100 12" fill="none">
                            <path d="M2 3 Q 50 12 98 3" stroke="currentColor" stroke-width="3.5"
                                stroke-linecap="round" />
                        </svg></span> করুন
                </h3>
            </div>

            <!-- Right: DigiGo Brand Logo Only (Clickable Link to digigo.com.bd) -->
            <div class="shrink-0 items-center justify-center hidden md:flex pr-2">
                <a href="https://digigo.com.bd" target="_blank" rel="noopener noreferrer"
                    class="inline-block group cursor-pointer" title="Visit digigo.com.bd">
                    <img src="{{ default_site_logo() }}" alt="{{ setting('site_name', 'DigiGo') }}"
                        class="h-12 sm:h-16 md:h-20 w-auto max-w-[160px] md:max-w-[210px] object-contain transition-transform duration-300 group-hover:scale-105 cursor-pointer">
                </a>
            </div>

        </div>
    </section>

    <!-- =========================================================================
         Footer Accent Waves (Using footer_geometry.png)
         ========================================================================= -->
    <footer class="relative w-full overflow-hidden pointer-events-none select-none z-0 mt-auto">
        <img src="{{ asset('assets/images/catalog/footer_geometry.png') }}" alt="Footer Geometry Decoration"
            class="w-full  h-auto max-h-36 sm:max-h-52 md:max-h-64 object-cover sm:object-contain object-bottom mx-auto block">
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
                                    <i class="fa-solid fa-phone absolute left-3 sm:left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs sm:text-sm"></i>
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

        // Ajax Add To Cart
        window.digigoAddToCart = function(productId, planId = null, quantity = 1, btn = null) {
            let originalContent = '';
            if (btn) {
                originalContent = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i>';
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            fetch('/cart/add', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        plan_id: planId,
                        quantity: quantity
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = originalContent;
                    }

                    if (data.success) {
                        window.showCatalogToast(data.message || 'Product added to your cart!', 'success');
                    } else {
                        window.showCatalogToast(data.message || 'Failed to add item to cart.', 'error');
                    }
                })
                .catch(err => {
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = originalContent;
                    }
                    window.showCatalogToast('Error adding to cart. Please check your connection.', 'error');
                });
        };
    </script>
</body>

</html>
