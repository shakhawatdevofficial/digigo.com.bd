<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') - @yield('title') | DigiGo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2 text-xl font-extrabold text-blue-600 tracking-tight">
                <i class="fa-solid fa-bag-shopping"></i>
                <span>DIGIGO</span>
            </a>
            <a href="{{ url('/') }}" class="text-sm font-semibold text-slate-600 hover:text-blue-600 transition">
                Back to Home
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-12">
        <div class="max-w-lg w-full bg-white rounded-3xl border border-slate-200 shadow-sm p-8 sm:p-10 text-center">
            <div class="w-20 h-20 rounded-2xl @yield('icon-bg', 'bg-blue-50 text-blue-600') flex items-center justify-center mx-auto mb-6 text-3xl">
                <i class="@yield('icon')"></i>
            </div>

            <span class="inline-block px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider @yield('badge-class', 'bg-blue-50 text-blue-700') mb-3">
                Error @yield('code')
            </span>

            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mb-3">
                @yield('title')
            </h1>

            <p class="text-sm sm:text-base text-slate-600 leading-relaxed mb-8">
                @yield('message')
            </p>

            <div class="flex items-center justify-center gap-3 flex-wrap">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition shadow-sm">
                    <i class="fa-solid fa-house"></i>
                    <span>Go to Homepage</span>
                </a>
                <button type="button" onclick="window.history.back()" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-bold transition cursor-pointer">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Go Back</span>
                </button>
            </div>
        </div>
    </main>

    <footer class="py-6 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} DigiGo. All rights reserved.
    </footer>
</body>
</html>
