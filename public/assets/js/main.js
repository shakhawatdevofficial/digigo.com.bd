/**
 * DigiGo - Frontend Vanilla JavaScript
 * Handles:
 * 1. Mobile & Desktop Sidebar Drawer & Overlay
 * 2. Sidebar Tabs (CATEGORIES / MENU)
 * 3. Mobile Fullscreen Search Modal & Popular Tag Filters
 * 4. Hero Banner Carousel (Continuous Auto-play, Dots, Hover Arrows, Touch Swipe)
 * 5. Sticky Header Scroll Effect
 */

document.addEventListener('DOMContentLoaded', () => {
    /* =========================================================================
       1. Sidebar Drawer & Overlay
       ========================================================================= */
    const sidebar = document.getElementById('categorySidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggleButtons = document.querySelectorAll('.js-sidebar-toggle');
    const closeButtons = document.querySelectorAll('.js-sidebar-close');

    const openSidebar = () => {
        if (!sidebar || !overlay) return;
        sidebar.classList.add('open');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    };

    const closeSidebar = () => {
        if (!sidebar || !overlay) return;
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
    };

    const toggleSidebar = () => {
        if (sidebar && sidebar.classList.contains('open')) {
            closeSidebar();
        } else {
            openSidebar();
        }
    };

    toggleButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            toggleSidebar();
        });
    });

    closeButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            closeSidebar();
        });
    });

    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    /* =========================================================================
       2. Sidebar Tabs (CATEGORIES vs MENU - Matching Screenshots 2 & 3)
       ========================================================================= */
    const tabButtons = document.querySelectorAll('.sidebar-tab-btn');
    const tabCategories = document.getElementById('tabCategories');
    const tabMenu = document.getElementById('tabMenu');

    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            const target = button.getAttribute('data-tab');

            tabButtons.forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');

            if (target === 'categories') {
                if (tabCategories) tabCategories.classList.add('active');
                if (tabMenu) tabMenu.classList.remove('active');
            } else if (target === 'menu') {
                if (tabMenu) tabMenu.classList.add('active');
                if (tabCategories) tabCategories.classList.remove('active');
            }
        });
    });

    /* =========================================================================
       3. Mobile Fullscreen Search Modal & Live AJAX Search Suggestions
       ========================================================================= */
    const searchModal = document.getElementById('mobileSearchModal');
    const searchOpenButtons = document.querySelectorAll('.js-search-modal-open');
    const searchCloseButtons = document.querySelectorAll('.js-search-modal-close');
    const searchInput = document.getElementById('mobileSearchInput');
    const popularTags = document.querySelectorAll('.popular-tag-btn');
    const historyRemoveBtn = document.querySelector('.tag-remove');

    // Suggestions Elements (Mobile & Desktop)
    const mobileSearchClear = document.getElementById('mobileSearchClear');
    const mobileSearchSpinner = document.getElementById('mobileSearchSpinner');
    const mobileSearchSuggestions = document.getElementById('mobileSearchSuggestions');
    const mobileSuggestionsList = document.getElementById('mobileSuggestionsList');
    const mobileSearchCount = document.getElementById('mobileSearchCount');
    const mobilePopularRequests = document.getElementById('mobilePopularRequests');

    const desktopSearchInput = document.getElementById('desktopSearchInput');
    const desktopSearchClear = document.getElementById('desktopSearchClear');
    const desktopSearchSpinner = document.getElementById('desktopSearchSpinner');
    const desktopSearchSuggestions = document.getElementById('desktopSearchSuggestions');
    const desktopSearchWrapper = document.getElementById('desktopSearchWrapper');

    const suggestionsUrl = window.DIGIGO_SEARCH_SUGGESTIONS_URL || '/search/suggestions';
    const searchCache = new Map();
    let mobileAbortController = null;
    let desktopAbortController = null;
    let mobileDebounceTimer = null;
    let desktopDebounceTimer = null;

    const escapeHtml = (text) => {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    };

    const renderSuggestionsHtml = (data, query, isMobile = false) => {
        if (!data || !data.products || data.products.length === 0) {
            return `
                <div class="py-8 px-4 text-center">
                    <div class="w-11 h-11 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </div>
                    <p class="text-xs font-semibold text-slate-700">No products found for "${escapeHtml(query)}"</p>
                    <p class="text-[11px] text-slate-400 mt-1">Try another keyword or browse our full store</p>
                    <a href="${data?.view_all_url || `/shop?q=${encodeURIComponent(query)}`}" class="inline-flex items-center gap-1.5 mt-3 px-3.5 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 text-xs font-bold transition">
                        <span>Open Catalog</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            `;
        }

        const itemsHtml = data.products.map(prod => `
            <a href="${prod.url}" class="group flex items-center gap-3 p-2.5 rounded-xl hover:bg-blue-50/50 transition border border-transparent hover:border-blue-100">
                <div class="w-12 h-12 rounded-lg overflow-hidden bg-slate-100 flex-shrink-0 border border-slate-200">
                    <img src="${prod.thumbnail}" alt="${escapeHtml(prod.name)}" class="w-full h-full object-cover group-hover:scale-105 transition duration-200" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?auto=format&fit=crop&w=800&q=80'">
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-sm font-semibold text-slate-800 group-hover:text-blue-600 truncate transition leading-snug">
                        ${escapeHtml(prod.name)}
                    </h4>
                    <div class="flex items-center flex-wrap gap-2 mt-1">
                        <span class="text-sm font-extrabold text-blue-700 leading-none">
                            ${prod.formatted_price}
                        </span>
                        ${prod.formatted_old_price ? `<span class="text-xs text-slate-400 line-through leading-none">${prod.formatted_old_price}</span>` : ''}
                        ${prod.category ? `<span class="text-[10px] font-medium text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded leading-none truncate max-w-[130px]">${escapeHtml(prod.category)}</span>` : ''}
                    </div>
                </div>
                <div class="text-slate-300 group-hover:text-blue-600 group-hover:translate-x-0.5 transition flex-shrink-0 pr-1">
                    <i class="fa-solid fa-chevron-right text-xs"></i>
                </div>
            </a>
        `).join('');

        const footerHtml = `
            <div class="p-2 border-t border-slate-100 bg-slate-50/70">
                <a href="${data.view_all_url || `/shop?q=${encodeURIComponent(query)}`}" class="w-full py-2 px-3 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition shadow-xs">
                    <span>View all ${data.total} results for "${escapeHtml(query)}"</span>
                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                </a>
            </div>
        `;

        if (isMobile) {
            return `
                <div class="space-y-1">
                    ${itemsHtml}
                </div>
                <div class="pt-2">
                    ${footerHtml}
                </div>
            `;
        }

        return `
            <div class="p-2 space-y-1 max-h-[380px] overflow-y-auto">
                ${itemsHtml}
            </div>
            ${footerHtml}
        `;
    };

    // Mobile Live Search logic
    const renderMobileData = (data, query) => {
        if (!mobileSearchSuggestions || !mobileSuggestionsList) return;
        if (mobilePopularRequests) mobilePopularRequests.classList.add('hidden');
        if (mobileSearchCount) {
            mobileSearchCount.textContent = data.total > 0 ? `${data.total} found` : '';
        }
        mobileSuggestionsList.innerHTML = renderSuggestionsHtml(data, query, true);
        mobileSearchSuggestions.classList.remove('hidden');
    };

    const fetchMobileSuggestions = (query) => {
        const trimmed = query.trim();
        if (!trimmed) {
            if (mobileSearchSuggestions) mobileSearchSuggestions.classList.add('hidden');
            if (mobilePopularRequests) mobilePopularRequests.classList.remove('hidden');
            if (mobileSearchClear) mobileSearchClear.classList.add('hidden');
            if (mobileSearchSpinner) mobileSearchSpinner.classList.add('hidden');
            return;
        }

        if (mobileSearchClear) mobileSearchClear.classList.remove('hidden');

        if (searchCache.has(trimmed)) {
            const cached = searchCache.get(trimmed);
            if (mobileSearchSpinner) mobileSearchSpinner.classList.add('hidden');
            renderMobileData(cached, trimmed);
            return;
        }

        if (mobileAbortController) {
            mobileAbortController.abort();
        }
        mobileAbortController = new AbortController();

        if (mobileSearchSpinner) mobileSearchSpinner.classList.remove('hidden');

        fetch(`${suggestionsUrl}?q=${encodeURIComponent(trimmed)}`, {
            headers: { 'Accept': 'application/json' },
            signal: mobileAbortController.signal,
        })
        .then(res => res.json())
        .then(data => {
            searchCache.set(trimmed, data);
            if (mobileSearchSpinner) mobileSearchSpinner.classList.add('hidden');
            renderMobileData(data, trimmed);
        })
        .catch(err => {
            if (err.name !== 'AbortError') {
                if (mobileSearchSpinner) mobileSearchSpinner.classList.add('hidden');
            }
        });
    };

    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            clearTimeout(mobileDebounceTimer);
            mobileDebounceTimer = setTimeout(() => {
                fetchMobileSuggestions(e.target.value);
            }, 250);
        });
    }

    if (mobileSearchClear && searchInput) {
        mobileSearchClear.addEventListener('click', () => {
            searchInput.value = '';
            fetchMobileSuggestions('');
            searchInput.focus();
        });
    }

    // Desktop Live Search logic
    const renderDesktopData = (data, query) => {
        if (!desktopSearchSuggestions) return;
        desktopSearchSuggestions.innerHTML = renderSuggestionsHtml(data, query, false);
        desktopSearchSuggestions.classList.remove('hidden');
    };

    const fetchDesktopSuggestions = (query) => {
        const trimmed = query.trim();
        if (!trimmed) {
            if (desktopSearchSuggestions) {
                desktopSearchSuggestions.classList.add('hidden');
                desktopSearchSuggestions.innerHTML = '';
            }
            if (desktopSearchClear) desktopSearchClear.classList.add('hidden');
            if (desktopSearchSpinner) desktopSearchSpinner.classList.add('hidden');
            return;
        }

        if (desktopSearchClear) desktopSearchClear.classList.remove('hidden');

        if (searchCache.has(trimmed)) {
            const cached = searchCache.get(trimmed);
            if (desktopSearchSpinner) desktopSearchSpinner.classList.add('hidden');
            renderDesktopData(cached, trimmed);
            return;
        }

        if (desktopAbortController) {
            desktopAbortController.abort();
        }
        desktopAbortController = new AbortController();

        if (desktopSearchSpinner) desktopSearchSpinner.classList.remove('hidden');

        fetch(`${suggestionsUrl}?q=${encodeURIComponent(trimmed)}`, {
            headers: { 'Accept': 'application/json' },
            signal: desktopAbortController.signal,
        })
        .then(res => res.json())
        .then(data => {
            searchCache.set(trimmed, data);
            if (desktopSearchSpinner) desktopSearchSpinner.classList.add('hidden');
            renderDesktopData(data, trimmed);
        })
        .catch(err => {
            if (err.name !== 'AbortError') {
                if (desktopSearchSpinner) desktopSearchSpinner.classList.add('hidden');
            }
        });
    };

    if (desktopSearchInput) {
        desktopSearchInput.addEventListener('input', (e) => {
            clearTimeout(desktopDebounceTimer);
            desktopDebounceTimer = setTimeout(() => {
                fetchDesktopSuggestions(e.target.value);
            }, 250);
        });

        desktopSearchInput.addEventListener('focus', () => {
            if (desktopSearchInput.value.trim()) {
                fetchDesktopSuggestions(desktopSearchInput.value);
            }
        });
    }

    if (desktopSearchClear && desktopSearchInput) {
        desktopSearchClear.addEventListener('click', () => {
            desktopSearchInput.value = '';
            fetchDesktopSuggestions('');
            desktopSearchInput.focus();
        });
    }

    // Click outside closes desktop suggestions dropdown
    document.addEventListener('click', (e) => {
        if (desktopSearchWrapper && !desktopSearchWrapper.contains(e.target)) {
            if (desktopSearchSuggestions) {
                desktopSearchSuggestions.classList.add('hidden');
            }
        }
    });

    const openSearchModal = () => {
        if (!searchModal) return;
        searchModal.classList.add('active');
        document.body.style.overflow = 'hidden';
        if (searchInput) {
            setTimeout(() => searchInput.focus(), 150);
        }
    };

    const closeSearchModal = () => {
        if (!searchModal) return;
        searchModal.classList.remove('active');
        document.body.style.overflow = '';
    };

    searchOpenButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openSearchModal();
        });
    });

    searchCloseButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            closeSearchModal();
        });
    });

    // Populate search input on popular tag click and trigger live search
    popularTags.forEach(tag => {
        tag.addEventListener('click', (e) => {
            e.preventDefault();
            const tagValue = tag.textContent.trim();
            if (searchInput) {
                searchInput.value = tagValue;
                searchInput.focus();
                fetchMobileSuggestions(tagValue);
            }
        });
    });

    // Clear history item
    if (historyRemoveBtn) {
        historyRemoveBtn.addEventListener('click', () => {
            const historyTag = historyRemoveBtn.closest('.history-tag');
            if (historyTag) {
                historyTag.remove();
            }
        });
    }

    /* =========================================================================
       4. Keyboard Shortcuts (Escape to close modals)
       ========================================================================= */
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (desktopSearchSuggestions) {
                desktopSearchSuggestions.classList.add('hidden');
            }
            if (searchModal && searchModal.classList.contains('active')) {
                closeSearchModal();
            }
            if (sidebar && sidebar.classList.contains('open')) {
                closeSidebar();
            }
        }
    });

    /* =========================================================================
       5. Hero Banner Carousel with Continuous Auto-play & Touch Swipe
       ========================================================================= */
    const carousel = document.getElementById('heroCarousel');
    if (carousel) {
        const slides = carousel.querySelectorAll('.carousel-slide');
        const dots = carousel.querySelectorAll('.dot-btn');
        const prevBtn = carousel.querySelector('.js-carousel-prev');
        const nextBtn = carousel.querySelector('.js-carousel-next');
        
        let currentSlide = 0;
        let slideInterval = null;
        const autoPlayDelay = parseInt(carousel.getAttribute('data-delay') || '4000', 10);
        const isAutoPlayEnabled = carousel.getAttribute('data-autoplay') !== 'false';

        const goToSlide = (index) => {
            if (index < 0) {
                index = slides.length - 1;
            } else if (index >= slides.length) {
                index = 0;
            }

            slides.forEach((slide, idx) => {
                slide.classList.toggle('active', idx === index);
            });

            dots.forEach((dot, idx) => {
                dot.classList.toggle('active', idx === index);
                dot.setAttribute('aria-selected', idx === index ? 'true' : 'false');
            });

            currentSlide = index;
        };

        const nextSlide = () => goToSlide(currentSlide + 1);
        const prevSlide = () => goToSlide(currentSlide - 1);

        const startAutoPlay = () => {
            stopAutoPlay();
            if (isAutoPlayEnabled && slides.length > 1) {
                slideInterval = setInterval(nextSlide, autoPlayDelay);
            }
        };

        const stopAutoPlay = () => {
            if (slideInterval) {
                clearInterval(slideInterval);
                slideInterval = null;
            }
        };

        // Dot button click handlers
        dots.forEach(dot => {
            dot.addEventListener('click', () => {
                const slideIndex = parseInt(dot.getAttribute('data-slide'), 10);
                goToSlide(slideIndex);
                startAutoPlay();
            });
        });

        // Arrow button click handlers
        if (prevBtn) {
            prevBtn.addEventListener('click', (e) => {
                e.preventDefault();
                prevSlide();
                startAutoPlay();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', (e) => {
                e.preventDefault();
                nextSlide();
                startAutoPlay();
            });
        }

        // Pause on desktop mouse hover & resume on mouse leave
        carousel.addEventListener('mouseenter', stopAutoPlay);
        carousel.addEventListener('mouseleave', startAutoPlay);

        // Mobile Touch Swipe support (left / right swipe)
        let touchStartX = 0;
        let touchEndX = 0;

        carousel.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        carousel.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            const swipeDistance = touchEndX - touchStartX;
            if (Math.abs(swipeDistance) > 40) {
                if (swipeDistance < 0) {
                    nextSlide(); // Swiped left -> next slide
                } else {
                    prevSlide(); // Swiped right -> prev slide
                }
                startAutoPlay();
            }
        }, { passive: true });

        // Start Auto-play immediately
        startAutoPlay();
    }

    /* =========================================================================
       6. Sticky Navbar Logic (Guaranteed Scroll Pinned)
       ========================================================================= */
    const subHeaderBar = document.querySelector('.sub-header-bar');
    const topHeader = document.querySelector('.top-header');

    const handleStickyNav = () => {
        const scrollY = window.pageYOffset || document.documentElement.scrollTop || window.scrollY || 0;
        const isDesktop = window.innerWidth > 992;
        
        if (isDesktop && subHeaderBar) {
            if (scrollY >= 65) {
                subHeaderBar.classList.add('is-fixed');
            } else {
                subHeaderBar.classList.remove('is-fixed');
            }
        } else if (subHeaderBar) {
            subHeaderBar.classList.remove('is-fixed');
        }

        if (topHeader) {
            topHeader.classList.toggle('is-scrolled', scrollY > 20);
        }
    };

    window.addEventListener('scroll', handleStickyNav, { passive: true });
    window.addEventListener('resize', handleStickyNav, { passive: true });
    handleStickyNav();

    /* =========================================================================
       7. Recently Viewed Products (Owl Carousel 2 Initialization)
       ========================================================================= */
    if (typeof jQuery !== 'undefined' && jQuery.fn.owlCarousel) {
        $('#recentlyViewedCarousel').owlCarousel({
            loop: false,
            margin: 14,
            nav: false,
            dots: true,
            autoplay: true,
            autoplayTimeout: 5000,
            autoplayHoverPause: true,
            smartSpeed: 450,
            responsive: {
                0: {
                    items: 2,
                    margin: 10
                },
                480: {
                    items: 2,
                    margin: 12
                },
                768: {
                    items: 3,
                    margin: 14
                },
                1024: {
                    items: 4,
                    margin: 14
                },
                1280: {
                    items: 5,
                    margin: 16
                }
            }
        });

        /* =========================================================================
           8. Featured Brands (Owl Carousel: 6 on PC, 3 on Mobile, 3s Autoplay)
           ========================================================================= */
        $('#brandsCarousel').owlCarousel({
            loop: true,
            margin: 14,
            nav: false,
            dots: false,
            autoplay: true,
            autoplayTimeout: 3000,
            autoplayHoverPause: true,
            smartSpeed: 500,
            responsive: {
                0: {
                    items: 3,
                    margin: 8
                },
                576: {
                    items: 4,
                    margin: 10
                },
                768: {
                    items: 5,
                    margin: 12
                },
                1024: {
                    items: 6,
                    margin: 14
                }
            }
        });

        /* =========================================================================
           9. New Arrival Products (Owl Carousel 2: 4 on Desktop for larger cards)
           ========================================================================= */
        $('#newArrivalCarousel').owlCarousel({
            loop: false,
            margin: 18,
            nav: false,
            dots: true,
            autoplay: false,
            smartSpeed: 450,
            responsive: {
                0: {
                    items: 2,
                    margin: 10
                },
                576: {
                    items: 2,
                    margin: 12
                },
                768: {
                    items: 3,
                    margin: 14
                },
                1024: {
                    items: 4,
                    margin: 16
                },
                1280: {
                    items: 4,
                    margin: 18
                }
            }
        });

        /* =========================================================================
           10. Most Sold Products (Owl Carousel 2 Initialization - 4 on Desktop, max 10 products)
           ========================================================================= */
        $('#mostSoldCarousel').owlCarousel({
            loop: false,
            margin: 16,
            nav: false,
            dots: true,
            autoplay: false,
            smartSpeed: 450,
            responsive: {
                0: {
                    items: 2,
                    margin: 10
                },
                576: {
                    items: 2,
                    margin: 12
                },
                768: {
                    items: 3,
                    margin: 14
                },
                1024: {
                    items: 4,
                    margin: 16
                },
                1280: {
                    items: 4,
                    margin: 16
                }
            }
        });

        /* =========================================================================
           11. Digital Deals Carousel (Owl Carousel 2 Initialization)
           ========================================================================= */
        $('#digitalDealsCarousel').owlCarousel({
            loop: false,
            margin: 14,
            nav: false,
            dots: true,
            autoplay: false,
            smartSpeed: 450,
            touchDrag: true,
            mouseDrag: true,
            responsive: {
                0: {
                    items: 2,
                    margin: 10
                },
                576: {
                    items: 2,
                    margin: 12
                },
                768: {
                    items: 3,
                    margin: 14
                },
                1024: {
                    items: 3,
                    margin: 14
                }
            }
        });

        if ($('#digitalGoodsCarousel.owl-carousel').length) {
            $('#digitalGoodsCarousel').owlCarousel({
                loop: false,
                margin: 16,
                nav: false,
                dots: true,
                autoplay: false,
                smartSpeed: 450,
                responsive: {
                    0: { items: 2, margin: 10 },
                    576: { items: 3, margin: 12 },
                    768: { items: 4, margin: 14 },
                    1024: { items: 5, margin: 16 }
                }
            });
        }
    }

    /* =========================================================================
       6. Global Toast Notification Helper
       ========================================================================= */
    window.showDigigoToast = function(message, type = 'success') {
        let container = document.getElementById('digigoToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'digigoToastContainer';
            container.className = 'fixed bottom-20 md:bottom-6 right-0 md:right-6 z-50 flex flex-col gap-2 pointer-events-none max-w-sm w-full px-4 items-center md:items-end';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = `pointer-events-auto cursor-pointer transform transition-all duration-300 ease-out translate-y-2 opacity-0 flex items-center gap-3 p-4 rounded-xl shadow-2xl text-white text-xs font-semibold select-none active:scale-95 ${
            type === 'success' ? 'bg-slate-900/95 backdrop-blur-md border border-slate-700' : 'bg-rose-600/95 backdrop-blur-md'
        }`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('title', 'Tap or click to dismiss');

        const icon = type === 'success'
            ? '<i class="fa-solid fa-circle-check text-emerald-400 text-base shrink-0"></i>'
            : '<i class="fa-solid fa-triangle-exclamation text-white text-base shrink-0"></i>';

        toast.innerHTML = `
            ${icon}
            <div class="flex-1 leading-snug">${message}</div>
            <button type="button" class="text-white/60 hover:text-white ml-2 text-sm shrink-0" aria-label="Close">&times;</button>
        `;

        container.appendChild(toast);

        // Animate in
        requestAnimationFrame(() => {
            toast.classList.remove('translate-y-2', 'opacity-0');
        });

        let isDismissed = false;
        const dismissToast = () => {
            if (isDismissed) return;
            isDismissed = true;
            clearTimeout(dismissTimer);
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 250);
        };

        // Dismiss immediately when touched or clicked anywhere on the toaster
        toast.addEventListener('click', dismissToast);

        // Auto dismiss after 3.5s
        const dismissTimer = setTimeout(dismissToast, 3500);
    };

    /* =========================================================================
       6b. Global Custom Confirmation Dialog (Replaces native browser confirm())
       ========================================================================= */
    window.showDigigoConfirm = function({
        title = 'Are you sure?',
        message = 'This action cannot be undone.',
        confirmText = 'Yes, Proceed',
        cancelText = 'Cancel',
        type = 'danger',
        onConfirm = null
    } = {}) {
        let modal = document.getElementById('digigoCustomConfirmModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'digigoCustomConfirmModal';
            modal.className = 'fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity duration-200 opacity-0 pointer-events-none';
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            modal.innerHTML = `
                <div class="relative w-full max-w-md bg-white rounded-2xl border border-slate-100 p-6 shadow-2xl space-y-5 transform transition-transform duration-200 scale-95" id="digigoConfirmCard">
                    <div class="flex items-start gap-4">
                        <div id="digigoConfirmIconWrapper" class="w-12 h-12 rounded-full flex items-center justify-center shrink-0">
                            <i id="digigoConfirmIcon" class="fa-solid fa-triangle-exclamation text-xl"></i>
                        </div>
                        <div class="space-y-1.5 flex-1 min-w-0">
                            <h3 id="digigoConfirmTitle" class="text-base font-bold text-slate-900 leading-snug"></h3>
                            <p id="digigoConfirmMessage" class="text-xs text-slate-500 leading-relaxed"></p>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" id="digigoConfirmCancelBtn" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                            Cancel
                        </button>
                        <button type="button" id="digigoConfirmActionBtn" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white text-xs font-bold shadow-sm transition cursor-pointer">
                            Confirm
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        const card = document.getElementById('digigoConfirmCard');
        const iconWrapper = document.getElementById('digigoConfirmIconWrapper');
        const icon = document.getElementById('digigoConfirmIcon');
        const titleEl = document.getElementById('digigoConfirmTitle');
        const msgEl = document.getElementById('digigoConfirmMessage');
        const cancelBtn = document.getElementById('digigoConfirmCancelBtn');
        const actionBtn = document.getElementById('digigoConfirmActionBtn');

        titleEl.textContent = title;
        msgEl.textContent = message;
        cancelBtn.textContent = cancelText;

        if (type === 'danger') {
            iconWrapper.className = 'w-12 h-12 rounded-full flex items-center justify-center shrink-0 bg-rose-50 text-rose-600 border border-rose-100';
            icon.className = 'fa-solid fa-triangle-exclamation text-xl text-rose-600';
            actionBtn.className = 'inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white text-xs font-bold shadow-sm transition cursor-pointer bg-rose-600 hover:bg-rose-700';
            actionBtn.innerHTML = `<i class="fa-solid fa-trash text-xs"></i> <span>${confirmText}</span>`;
        } else if (type === 'warning') {
            iconWrapper.className = 'w-12 h-12 rounded-full flex items-center justify-center shrink-0 bg-amber-50 text-amber-600 border border-amber-100';
            icon.className = 'fa-solid fa-circle-exclamation text-xl text-amber-600';
            actionBtn.className = 'inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white text-xs font-bold shadow-sm transition cursor-pointer bg-amber-600 hover:bg-amber-700';
            actionBtn.innerHTML = `<span>${confirmText}</span>`;
        } else {
            iconWrapper.className = 'w-12 h-12 rounded-full flex items-center justify-center shrink-0 bg-blue-50 text-blue-600 border border-blue-100';
            icon.className = 'fa-solid fa-circle-question text-xl text-blue-600';
            actionBtn.className = 'inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-white text-xs font-bold shadow-sm transition cursor-pointer bg-blue-600 hover:bg-blue-700';
            actionBtn.innerHTML = `<span>${confirmText}</span>`;
        }

        const closeModal = () => {
            modal.classList.add('opacity-0', 'pointer-events-none');
            card.classList.add('scale-95');
            document.body.style.overflow = '';
        };

        // Open
        modal.classList.remove('opacity-0', 'pointer-events-none');
        card.classList.remove('scale-95');
        document.body.style.overflow = 'hidden';

        cancelBtn.onclick = closeModal;
        modal.onclick = (e) => {
            if (e.target === modal) closeModal();
        };

        actionBtn.onclick = () => {
            closeModal();
            if (typeof onConfirm === 'function') {
                onConfirm();
            }
        };
    };

    // Global Delegator for .js-custom-delete and .js-custom-confirm buttons in forms or links
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-custom-delete, .js-custom-confirm');
        if (!btn) return;

        // If inside admin panel and admin modal handled it, let admin logic execute
        if (document.getElementById('customDeleteModal') && btn.classList.contains('js-custom-delete') && btn.hasAttribute('data-action')) {
            return;
        }

        e.preventDefault();
        e.stopPropagation();

        const title = btn.getAttribute('data-title') || 'Confirm Action';
        const message = btn.getAttribute('data-message') || 'Are you sure you want to proceed? This action cannot be undone.';
        const confirmText = btn.getAttribute('data-confirm-text') || 'Yes, Proceed';
        const cancelText = btn.getAttribute('data-cancel-text') || 'Cancel';
        const type = btn.getAttribute('data-type') || 'danger';

        window.showDigigoConfirm({
            title,
            message,
            confirmText,
            cancelText,
            type,
            onConfirm: () => {
                const form = btn.closest('form');
                if (form) {
                    form.submit();
                } else if (btn.tagName === 'A' && btn.href) {
                    window.location.href = btn.href;
                }
            }
        });
    });

    /* =========================================================================
       7. Global AJAX Add To Cart Handler
       ========================================================================= */
    window.digigoAddToCart = function(productId, planId = null, quantity = 1, btn = null) {
        let originalContent = '';
        if (btn) {
            originalContent = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Adding...';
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
                // Update badge numbers
                document.querySelectorAll('.header-cart-badge').forEach(badge => {
                    badge.textContent = data.cart_count;
                    badge.classList.remove('hidden');
                });

                window.showDigigoToast(data.message || 'Added to cart!', 'success');
            } else {
                window.showDigigoToast(data.message || 'Failed to add item', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalContent;
            }
            window.showDigigoToast('Something went wrong. Please try again.', 'error');
        });
    };

    /* =========================================================================
       8. Global AJAX Wishlist Toggle Handler
       ========================================================================= */
    window.digigoToggleWishlist = function(productId, btn = null) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        fetch('/wishlist/toggle', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                product_id: productId
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Update badge numbers
                document.querySelectorAll('.header-wishlist-badge').forEach(badge => {
                    badge.textContent = data.wishlist_count;
                    if (data.wishlist_count > 0) {
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                });

                // Toggle icon visual if button provided
                if (btn) {
                    const icon = btn.querySelector('i');
                    if (icon) {
                        if (data.added) {
                            icon.classList.remove('fa-regular', 'text-slate-500');
                            icon.classList.add('fa-solid', 'text-red-500');
                            btn.classList.add('text-red-500');
                        } else {
                            icon.classList.remove('fa-solid', 'text-red-500');
                            icon.classList.add('fa-regular', 'text-slate-500');
                            btn.classList.remove('text-red-500');
                        }
                    }
                }

                window.showDigigoToast(data.message, data.added ? 'success' : 'success');
            } else {
                window.showDigigoToast(data.message || 'Error updating wishlist', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            window.showDigigoToast('Something went wrong. Please try again.', 'error');
        });
    };

    /* =========================================================================
       PWA (Progressive Web App) Service Worker & Install Prompts
       1. Service Worker Registration
       2. beforeinstallprompt Event Capture
       3. Sidebar "Download Mobile App" Blue Button
       4. 10-Second Left-Bottom Home Page Install Prompt
       5. iOS Safari instructions modal
       ========================================================================= */
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(err => {
                console.warn('PWA service worker registration failed:', err);
            });
        });
    }

    let deferredPwaPrompt = null;
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPwaPrompt = e;
    });

    window.addEventListener('appinstalled', () => {
        deferredPwaPrompt = null;
        localStorage.setItem('pwa_installed', 'true');
        const homePrompt = document.getElementById('pwaHomePrompt');
        if (homePrompt) homePrompt.classList.remove('show');
        if (typeof window.showDigigoToast === 'function') {
            window.showDigigoToast('Thank you for installing the DigiGo App!', 'success');
        }
    });

    window.triggerDigigoPwaInstall = function () {
        if (deferredPwaPrompt) {
            deferredPwaPrompt.prompt();
            deferredPwaPrompt.userChoice.then((choiceResult) => {
                if (choiceResult && choiceResult.outcome === 'accepted') {
                    localStorage.setItem('pwa_installed', 'true');
                }
                deferredPwaPrompt = null;
            });
        } else {
            const isIos = /iphone|ipad|ipod/.test(window.navigator.userAgent.toLowerCase());
            if (isIos) {
                const iosModal = document.getElementById('pwaIosModal');
                if (iosModal) iosModal.classList.add('active');
            } else if (window.matchMedia('(display-mode: standalone)').matches || localStorage.getItem('pwa_installed') === 'true') {
                alert('DigiGo app is already installed on your device!');
            } else {
                alert('To install DigiGo App: Tap your browser menu (⋮ or ⋯) and select "Install app" or "Add to Home screen".');
            }
        }
    };

    // 1. Sidebar Download Mobile App Button
    const sidebarInstallBtn = document.getElementById('sidebarPwaInstallBtn');
    if (sidebarInstallBtn) {
        sidebarInstallBtn.addEventListener('click', (e) => {
            e.preventDefault();
            window.triggerDigigoPwaInstall();
        });
    }

    // 2. 10-Second Left-Bottom Prompt on Homepage
    const pwaHomePrompt = document.getElementById('pwaHomePrompt');
    const pwaPromptInstallBtn = document.getElementById('pwaPromptInstallBtn');
    const pwaPromptDismissBtn = document.getElementById('pwaPromptDismissBtn');
    const pwaPromptCloseBtn = document.getElementById('pwaPromptCloseBtn');
    const pwaIosModalCloseBtn = document.getElementById('pwaIosModalCloseBtn');

    const dismissPwaPrompt = () => {
        if (pwaHomePrompt) {
            pwaHomePrompt.classList.remove('show');
            sessionStorage.setItem('pwa_home_prompt_dismissed', 'true');
        }
    };

    if (pwaPromptDismissBtn) pwaPromptDismissBtn.addEventListener('click', dismissPwaPrompt);
    if (pwaPromptCloseBtn) pwaPromptCloseBtn.addEventListener('click', dismissPwaPrompt);

    if (pwaPromptInstallBtn) {
        pwaPromptInstallBtn.addEventListener('click', (e) => {
            e.preventDefault();
            dismissPwaPrompt();
            window.triggerDigigoPwaInstall();
        });
    }

    if (pwaIosModalCloseBtn) {
        pwaIosModalCloseBtn.addEventListener('click', () => {
            const iosModal = document.getElementById('pwaIosModal');
            if (iosModal) iosModal.classList.remove('active');
        });
    }

    // Trigger on Home Page 10 seconds after visit
    const isHomePage = window.location.pathname === '/' || window.location.pathname === '';
    if (isHomePage && pwaHomePrompt) {
        const isDismissed = sessionStorage.getItem('pwa_home_prompt_dismissed') === 'true';
        const isInstalled = localStorage.getItem('pwa_installed') === 'true' || window.matchMedia('(display-mode: standalone)').matches;

        if (!isDismissed && !isInstalled) {
            setTimeout(() => {
                pwaHomePrompt.classList.add('show');
            }, 10000); // 10 seconds
        }
    }

    /* =========================================================================
       User Profile Menu Dropdown (Header)
       ========================================================================= */
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userMenuDropdown = document.getElementById('userMenuDropdown');

    if (userMenuBtn && userMenuDropdown && !userMenuBtn.dataset.hasDropdownListener) {
        userMenuBtn.dataset.hasDropdownListener = 'true';
        userMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const notifDropdown = document.getElementById('userNotificationDropdown');
            if (notifDropdown) notifDropdown.classList.add('hidden');
            userMenuDropdown.classList.toggle('hidden');
            const isExpanded = !userMenuDropdown.classList.contains('hidden');
            userMenuBtn.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
        });

        document.addEventListener('click', (e) => {
            if (!e.target.closest('#userMenuWrapper')) {
                userMenuDropdown.classList.add('hidden');
                userMenuBtn.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                userMenuDropdown.classList.add('hidden');
                userMenuBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }
});
