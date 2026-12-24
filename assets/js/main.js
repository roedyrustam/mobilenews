(function () {
    'use strict';

    var config = window.mobilenews_ajax || {};
    var html = document.documentElement;

    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    /* Cookie consent categories (Functional, Analytics, Marketing). */
    function consentGranted(category) {
        if (!window.mobilenewsConsent || !window.mobilenewsConsent.enabled) {
            return true;
        }
        if (category === 'functional' && window.mobilenewsConsent.requireGeo === false) {
            return true;
        }
        if (typeof window.mobilenewsConsent.state !== 'function') {
            return false;
        }
        var state = window.mobilenewsConsent.state();
        return !!(state && state[category]);
    }

    /* Keep keyboard focus inside an open dialog/drawer while Tab is pressed. */
    function trapFocus(container, e) {
        if (e.key !== 'Tab') return;

        var focusables = Array.prototype.filter.call(
            container.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'),
            function (el) {
                return el.offsetParent !== null || el === document.activeElement;
            }
        );

        if (!focusables.length) return;

        var first = focusables[0];
        var last = focusables[focusables.length - 1];

        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    }

    /* ---------------------------------------------------------------
     * Dark mode
     * ------------------------------------------------------------- */
    function initDarkMode() {
        var toggles = document.querySelectorAll('#theme-toggle, #theme-toggle-mobile, #drawer-theme-toggle');
        var themeColorMeta = document.querySelector('meta[name="theme-color"]');
        var defaultThemeColor = themeColorMeta ? themeColorMeta.getAttribute('content') : '';
        var mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

        function applyTheme(isDark) {
            html.classList.toggle('dark', isDark);
            html.classList.toggle('light', !isDark);
            html.style.colorScheme = isDark ? 'dark' : 'light';

            toggles.forEach(function (toggle) {
                if (toggle.id === 'drawer-theme-toggle') {
                    toggle.setAttribute('aria-checked', isDark ? 'true' : 'false');
                } else {
                    toggle.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                }
            });

            if (themeColorMeta) {
                themeColorMeta.setAttribute('content', isDark ? '#09090b' : (defaultThemeColor || '#168098'));
            }

            document.dispatchEvent(new CustomEvent('mobilenews:themechange', { detail: { dark: isDark } }));
        }

        function getStoredTheme() {
            try {
                var value = localStorage.getItem('theme');
                return (value === 'dark' || value === 'light') ? value : null;
            } catch (err) {
                return null;
            }
        }

        toggles.forEach(function (toggle) {
            toggle.addEventListener('click', function (e) {
                e.preventDefault();
                var next = !html.classList.contains('dark');
                try {
                    localStorage.setItem('theme', next ? 'dark' : 'light');
                } catch (err) { /* ignore */ }
                applyTheme(next);
            });
        });

        // Follow OS preference changes while the visitor has not chosen manually
        // and the site's default color scheme follows the system.
        if (mediaQuery && typeof mediaQuery.addEventListener === 'function') {
            mediaQuery.addEventListener('change', function (event) {
                if (getStoredTheme() === null && (!config.dark_mode_default || config.dark_mode_default === 'auto')) {
                    applyTheme(event.matches);
                }
            });
        }

        // Keep multiple tabs in sync.
        window.addEventListener('storage', function (event) {
            if (event.key === 'theme') {
                var stored = getStoredTheme();
                if (stored !== null) {
                    applyTheme(stored === 'dark');
                }
            }
        });

        applyTheme(html.classList.contains('dark'));
    }

    /* ---------------------------------------------------------------
     * Location, weather & local news (only fetched when needed)
     * ------------------------------------------------------------- */
    var locationPromise = null;

    function fetchLocation() {
        if (!consentGranted('functional')) {
            locationPromise = null;
            return Promise.reject(new Error('consent_required'));
        }
        if (locationPromise) {
            return locationPromise;
        }

        try {
            var cached = sessionStorage.getItem('mobilenews_location');
            if (cached) {
                locationPromise = Promise.resolve(JSON.parse(cached));
                return locationPromise;
            }
        } catch (err) { /* ignore */ }

        locationPromise = fetch('https://ipapi.co/json/')
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Location lookup failed');
                }
                return response.json();
            })
            .then(function (data) {
                var location = {
                    city: typeof data.city === 'string' ? data.city : '',
                    region: typeof data.region === 'string' ? data.region : '',
                    region_code: typeof data.region_code === 'string' ? data.region_code : '',
                    country_code: typeof data.country_code === 'string' ? data.country_code : '',
                    latitude: data.latitude,
                    longitude: data.longitude
                };
                try {
                    sessionStorage.setItem('mobilenews_location', JSON.stringify(location));
                } catch (err) { /* ignore */ }
                return location;
            });

        return locationPromise;
    }

    function weatherIconFromCode(code) {
        if (code === 0) return '☀️';
        if (code >= 1 && code <= 3) return '⛅';
        if (code >= 45 && code <= 48) return '🌫️';
        if (code >= 51 && code <= 67) return '🌧️';
        if (code >= 71 && code <= 77) return '❄️';
        if (code >= 80 && code <= 82) return '🌦️';
        if (code >= 95 && code <= 99) return '⚡';
        return '🌡️';
    }

    function renderWeatherWidget(widget, city, temp, icon) {
        if (!widget) return;

        var link = document.createElement('a');
        link.href = 'https://www.accuweather.com/id/search-locations?query=' + encodeURIComponent(city);
        link.target = '_blank';
        link.rel = 'noopener';
        link.className = 'weather-link';
        link.style.cssText = 'text-decoration:none; display:flex; align-items:center; color:inherit;';

        var info = document.createElement('div');
        info.className = 'weather-info';

        var iconEl = document.createElement('span');
        iconEl.className = 'weather-icon';
        iconEl.style.cssText = 'font-size:1.2rem; margin-right:5px;';
        iconEl.textContent = icon;

        var cityEl = document.createElement('span');
        cityEl.className = 'weather-city';
        cityEl.style.cssText = 'font-size:14px; font-weight:600;';
        cityEl.textContent = city;

        var tempEl = document.createElement('span');
        tempEl.className = 'weather-temp';
        tempEl.style.cssText = 'font-size:14px; margin-left:4px;';
        tempEl.textContent = temp + '°C';

        info.appendChild(iconEl);
        info.appendChild(cityEl);
        info.appendChild(tempEl);
        link.appendChild(info);

        widget.textContent = '';
        widget.appendChild(link);
    }

    function getWeatherOpenMeteo(widget, location) {
        if (!location || typeof location.latitude === 'undefined' || typeof location.longitude === 'undefined') {
            widget.textContent = 'Cuaca tidak tersedia';
            return;
        }

        var url = 'https://api.open-meteo.com/v1/forecast?latitude=' +
            encodeURIComponent(location.latitude) + '&longitude=' +
            encodeURIComponent(location.longitude) + '&current_weather=true';

        fetch(url)
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data || !data.current_weather) {
                    throw new Error('Weather data unavailable');
                }
                var temp = Math.round(data.current_weather.temperature);
                renderWeatherWidget(widget, location.city || 'Lokasi Anda', temp, weatherIconFromCode(data.current_weather.weathercode));
            })
            .catch(function () {
                widget.textContent = 'Cuaca tidak tersedia';
            });
    }

    function getWeather(widget, location) {
        // Always proxy through the server so the API key is never in the browser.
        // Falls back to Open-Meteo (key-free) if the proxy returns an error.
        var lat = location.latitude;
        var lon = location.longitude;

        if (typeof lat === 'undefined' || typeof lon === 'undefined') {
            getWeatherOpenMeteo(widget, location);
            return;
        }

        var body = new FormData();
        body.append('action', 'mobilenews_weather');
        body.append('nonce', config.nonce || '');
        body.append('lat', lat);
        body.append('lon', lon);

        fetch(config.ajax_url, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (payload) {
                if (!payload || !payload.success || !payload.data) {
                    throw new Error('proxy_error');
                }
                var d = payload.data;
                renderWeatherWidget(widget, d.city || location.city || 'Lokasi Anda', d.temp, d.icon || '🌡️');
            })
            .catch(function () {
                // Graceful fallback: Open-Meteo needs no key.
                getWeatherOpenMeteo(widget, location);
            });
    }

    function getLocalNews(city) {
        var grid = document.getElementById('local-news-grid');
        city = city || config.geo_default_city || 'Jakarta';
        if (!grid) return;

        var skeletons = '';
        for (var i = 0; i < 4; i++) {
            skeletons += '<div class="skeleton-card"><div class="skeleton-image"></div><div class="skeleton-content"><div class="skeleton-line"></div><div class="skeleton-line short"></div></div></div>';
        }
        grid.innerHTML = skeletons;

        var body = new FormData();
        body.append('action', 'get_local_news');
        body.append('nonce', config.nonce || '');
        body.append('city', city);

        fetch(config.ajax_url, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (res) { return res.text(); })
            .then(function (response) {
                grid.innerHTML = response;
                var label = document.querySelector('.local-news-title span');
                if (label) {
                    label.textContent = city;
                }
            })
            .catch(function () {
                grid.textContent = 'Gagal memuat berita lokal.';
            });
    }

    window.mobilenewsLocate = function () {
        if (!consentGranted('functional')) {
            return Promise.resolve('');
        }
        return fetchLocation()
            .then(function (location) {
                var city = location.city || '';
                return city;
            })
            .catch(function () {
                return '';
            });
    };

    function initGeoFeatures() {
        var weatherWidget = document.getElementById('weather-widget');
        var localNewsGrid = document.getElementById('local-news-grid');

        if (!weatherWidget && !localNewsGrid) {
            return;
        }

        if (!consentGranted('functional')) {
            if (weatherWidget) {
                weatherWidget.textContent = config.consent_geo_blocked || 'Aktifkan cookie Fungsional untuk melihat cuaca.';
            }
            if (localNewsGrid) {
                getLocalNews(config.geo_default_city || 'Jakarta');
            }
            return;
        }

        fetchLocation()
            .then(function (location) {
                if (weatherWidget) {
                    getWeather(weatherWidget, location);
                }
                if (localNewsGrid) {
                    getLocalNews(location.city || config.geo_default_city || 'Jakarta');
                }
            })
            .catch(function () {
                if (weatherWidget) {
                    weatherWidget.textContent = 'Cuaca tidak tersedia';
                }
                if (localNewsGrid) {
                    getLocalNews(config.geo_default_city || 'Jakarta');
                }
            });
    }

    function detectVisitorRegion() {
        if (!consentGranted('functional')) {
            return Promise.reject(new Error('consent_required'));
        }

        var body = new FormData();
        body.append('action', 'mobilenews_detect_geo');
        body.append('nonce', config.nonce || '');

        return fetch(config.ajax_url, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (res) { return res.json(); })
            .then(function (payload) {
                if (payload && payload.success && payload.data) {
                    return payload.data;
                }
                throw new Error('Geo detection unavailable');
            });
    }

    function initRegionalLocate() {
        var btn = document.getElementById('regional-detect-location');
        if (!btn) return;

        btn.addEventListener('click', function () {
            if (btn.disabled) return;
            if (!consentGranted('functional')) {
                btn.setAttribute('title', config.consent_geo_blocked || '');
                var openConsent = document.querySelector('[data-mobilenews-consent-open]');
                if (openConsent) {
                    openConsent.click();
                }
                return;
            }
            btn.disabled = true;

            var form = btn.closest('form');
            var select = form ? form.querySelector('select[name="region"]') : null;

            function matchAndSubmit(data) {
                if (!select || !data) return false;

                var candidates = [];
                if (data.region) candidates.push(String(data.region));
                if (data.city) candidates.push(String(data.city));

                for (var c = 0; c < candidates.length; c++) {
                    var needle = candidates[c].toLowerCase();
                    if (!needle) continue;
                    for (var i = 0; i < select.options.length; i++) {
                        var option = select.options[i];
                        if (!option.value) continue;
                        var value = option.value.toLowerCase();
                        if (value === needle || needle.indexOf(value) !== -1 || value.indexOf(needle) !== -1) {
                            select.value = option.value;
                            form.submit();
                            return true;
                        }
                    }
                }
                return false;
            }

            detectVisitorRegion()
                .then(function (data) {
                    if (matchAndSubmit(data)) return;
                    return window.mobilenewsLocate().then(function (city) {
                        if (!matchAndSubmit({ city: city })) {
                            btn.disabled = false;
                        }
                    });
                })
                .catch(function () {
                    window.mobilenewsLocate().then(function (city) {
                        if (!matchAndSubmit({ city: city })) {
                            btn.disabled = false;
                        }
                    }).catch(function () {
                        btn.disabled = false;
                    });
                });
        });
    }

    /* ---------------------------------------------------------------
     * Archive filter chips & load more
     * ------------------------------------------------------------- */
    function initArchive() {
        var container = document.getElementById('mobilenews-archive-posts-container');
        var chips = document.querySelectorAll('.filter-chip');
        var loadMore = document.getElementById('mobilenews-load-more');
        var spinner = document.getElementById('load-more-spinner');
        var postList = document.getElementById('mobilenews-post-list');

        function archiveRequest(params) {
            var body = new FormData();
            body.append('action', 'mobilenews_filter_archive');
            body.append('nonce', config.nonce || '');
            Object.keys(params).forEach(function (key) {
                body.append(key, params[key]);
            });
            return fetch(config.ajax_url, { method: 'POST', body: body, credentials: 'same-origin' })
                .then(function (res) { return res.text(); });
        }

        chips.forEach(function (chip) {
            chip.addEventListener('click', function (e) {
                e.preventDefault();
                if (!container) return;

                var activeClasses = ['active', 'bg-primary', 'text-white'];
                var idleClasses = ['bg-soft-gray', 'text-text-dark', 'dark:bg-zinc-800', 'dark:text-white'];

                chips.forEach(function (c) {
                    c.classList.remove.apply(c.classList, activeClasses);
                    c.classList.add.apply(c.classList, idleClasses);
                });
                chip.classList.remove.apply(chip.classList, idleClasses);
                chip.classList.add.apply(chip.classList, activeClasses);

                var catField = document.getElementById('current-archive-cat');
                container.style.opacity = '0.5';

                archiveRequest({
                    category_id: catField ? catField.value : 0,
                    tag_id: chip.dataset.tagId || 'all',
                    paged: 1
                }).then(function (response) {
                    container.innerHTML = response;
                    container.style.opacity = '1';
                    if (loadMore) {
                        loadMore.dataset.page = '1';
                        loadMore.style.display = '';
                    }
                }).catch(function () {
                    container.style.opacity = '1';
                });
            });
        });

        if (loadMore) {
            loadMore.addEventListener('click', function () {
                var currentPage = parseInt(loadMore.dataset.page || '1', 10);
                var maxPage = parseInt(loadMore.dataset.maxPage || '1', 10);
                var catField = document.getElementById('current-archive-cat');
                var activeChip = document.querySelector('.filter-chip.active');
                var activeTag = activeChip ? (activeChip.dataset.tagId || 'all') : 'all';
                var isHome = loadMore.dataset.isHome === 'true';

                if (currentPage >= maxPage) {
                    loadMore.style.display = 'none';
                    return;
                }

                loadMore.disabled = true;
                if (spinner) spinner.classList.remove('hidden');

                archiveRequest({
                    category_id: catField ? catField.value : 0,
                    tag_id: activeTag,
                    paged: currentPage + 1,
                    is_home: isHome ? 'true' : 'false'
                }).then(function (response) {
                    if (response.trim() !== '') {
                        if (isHome && postList) {
                            postList.insertAdjacentHTML('beforeend', response);
                        } else if (container) {
                            container.insertAdjacentHTML('beforeend', response);
                        }
                        loadMore.dataset.page = String(currentPage + 1);
                        if (currentPage + 1 >= maxPage) {
                            loadMore.style.display = 'none';
                        }
                    } else {
                        loadMore.style.display = 'none';
                    }
                    loadMore.disabled = false;
                    if (spinner) spinner.classList.add('hidden');
                }).catch(function () {
                    loadMore.disabled = false;
                    if (spinner) spinner.classList.add('hidden');
                });
            });
        }
    }

    /* ---------------------------------------------------------------
     * Reading progress bar
     * ------------------------------------------------------------- */
    function initReadingProgress() {
        var progressBar = document.getElementById('reading-progress-bar');
        if (!progressBar) return;

        var update = function () {
            var scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            var docHeight = document.documentElement.scrollHeight - window.innerHeight;
            var percent = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
            progressBar.style.width = Math.max(0, Math.min(100, percent)) + '%';
        };

        window.addEventListener('scroll', update, { passive: true });
        update();
    }

    /* ---------------------------------------------------------------
     * Search overlay
     * ------------------------------------------------------------- */
    function initSearchOverlay() {
        var overlay  = document.getElementById('mobilenews-search-overlay');
        var input    = document.getElementById('mobilenews-search-input');
        var closeBtn = document.getElementById('mobilenews-search-close');
        var triggers = document.querySelectorAll('.mobilenews-search-trigger, .search-toggle-btn');
        if (!overlay) return;

        var lastFocused = null;
        var isOpen      = false;

        // ── Live search ──────────────────────────────────────────
        var liveResults = document.getElementById('mn-live-results');
        var recentPanel = document.getElementById('mn-search-recent');
        var liveTimer   = null;
        var lastQuery   = '';

        function escHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function renderLiveResults(data) {
            if (!liveResults) return;
            if (!data || !data.results || !data.results.length) {
                liveResults.innerHTML = '<p class="text-sm text-gray-400 py-4 text-center">'
                    + (data && data.query
                        ? 'Tidak ada hasil untuk &ldquo;' + escHtml(data.query) + '&rdquo;.'
                        : '')
                    + '</p>';
                liveResults.classList.remove('hidden');
                if (recentPanel) recentPanel.classList.add('hidden');
                return;
            }
            var html = '<ul class="divide-y divide-gray-100 dark:divide-gray-800" role="listbox">';
            data.results.forEach(function (item) {
                html += '<li role="option"><a href="' + escHtml(item.url) + '" class="mn-live-result">'
                    + (item.thumb
                        ? '<img src="' + escHtml(item.thumb) + '" alt="" class="mn-live-result__thumb" loading="lazy" decoding="async">'
                        : '<div class="mn-live-result__thumb mn-live-result__thumb--empty" aria-hidden="true"></div>')
                    + '<div class="mn-live-result__body">'
                    + '<span class="mn-live-result__cat">' + escHtml(item.cat || (item.type === 'mn_video' ? 'Video' : 'Berita')) + '</span>'
                    + '<span class="mn-live-result__title">' + escHtml(item.title) + '</span>'
                    + '<span class="mn-live-result__date">' + escHtml(item.date) + '</span>'
                    + '</div></a></li>';
            });
            if (data.total > data.results.length) {
                var sUrl = (config.ajax_url || '').replace('wp-admin/admin-ajax.php', '').replace(/\/$/, '')
                    + '/?s=' + encodeURIComponent(data.query);
                html += '<li class="text-center py-3"><a href="' + escHtml(sUrl)
                    + '" class="text-xs font-bold text-primary hover:underline">Lihat semua '
                    + data.total + ' hasil &rarr;</a></li>';
            }
            html += '</ul>';
            liveResults.innerHTML = html;
            liveResults.classList.remove('hidden');
            if (recentPanel) recentPanel.classList.add('hidden');
        }

        function fetchLiveSearch(q) {
            if (q === lastQuery) return;
            lastQuery = q;
            if (q.length < 2) {
                if (liveResults) liveResults.classList.add('hidden');
                if (recentPanel) recentPanel.classList.remove('hidden');
                return;
            }
            var body = new FormData();
            body.append('action', 'mobilenews_live_search');
            body.append('nonce', config.nonce || '');
            body.append('q', q);
            fetch(config.ajax_url, { method: 'POST', body: body, credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (payload) {
                    if (payload && payload.success) renderLiveResults(payload.data);
                })
                .catch(function (err) {
                    if (liveResults) {
                        liveResults.innerHTML = '<p class="text-sm text-gray-400 py-4 text-center">Gagal memuat hasil.</p>';
                        liveResults.classList.remove('hidden');
                    }
                    if (typeof console !== 'undefined' && console.warn) {
                        console.warn('[MN Search] Live search failed:', err && err.message);
                    }
                });
        }

        if (input) {
            input.addEventListener('input', function () {
                clearTimeout(liveTimer);
                var q = input.value.trim();
                liveTimer = setTimeout(function () { fetchLiveSearch(q); }, 350);
            });
        }

        // ── Open / close ──────────────────────────────────────────
        function openSearch(e) {
            if (e) e.preventDefault();
            if (isOpen) return;
            isOpen = true;
            lastFocused = document.activeElement;
            overlay.removeAttribute('inert');
            overlay.setAttribute('aria-hidden', 'false');
            overlay.classList.add('search-overlay--open');
            document.body.classList.add('overflow-hidden');
            if (input) setTimeout(function () { input.focus(); }, 60);
        }

        function closeSearch() {
            if (!isOpen) return;
            isOpen = false;
            overlay.classList.remove('search-overlay--open');
            overlay.setAttribute('aria-hidden', 'true');
            // Wait for CSS transition before re-applying inert.
            setTimeout(function () {
                overlay.setAttribute('inert', '');
                document.body.classList.remove('overflow-hidden');
                if (lastFocused && typeof lastFocused.focus === 'function') {
                    lastFocused.focus();
                }
            }, 280);
        }

        triggers.forEach(function (trigger) {
            trigger.addEventListener('click', openSearch);
        });
        if (closeBtn) closeBtn.addEventListener('click', closeSearch);
        document.addEventListener('keydown', function (e) {
            if (!isOpen) return;
            if (e.key === 'Escape') { closeSearch(); return; }
            trapFocus(overlay, e);
        });
    }

    /* ---------------------------------------------------------------
     * Mobile drawer menu
     * ------------------------------------------------------------- */
    function initMobileMenu() {
        var toggle = document.getElementById('mobile-menu-toggle');
        var closeBtn = document.getElementById('mobile-menu-close');
        var bottomBtn = document.getElementById('mobile-menu-trigger-bottom');
        var overlay = document.getElementById('mobile-menu-overlay');
        var menu = document.getElementById('mobile-menu-container');
        if (!menu) return;

        function openMenu(e) {
            if (e) e.preventDefault();
            overlay.classList.remove('hidden', 'pointer-events-none', 'opacity-0');
            overlay.classList.add('opacity-100', 'pointer-events-auto');
            menu.classList.remove('hidden');
            setTimeout(function () {
                menu.classList.remove('-translate-x-full');
                menu.classList.add('translate-x-0');
            }, 10);
            document.body.classList.add('overflow-hidden');
            menu.removeAttribute('inert');
            menu.inert = false;
            menu.setAttribute('aria-hidden', 'false');
            if (toggle) toggle.setAttribute('aria-expanded', 'true');
            setTimeout(function () {
                if (closeBtn) closeBtn.focus();
            }, 60);
        }

        function closeMenu() {
            overlay.classList.remove('opacity-100', 'pointer-events-auto');
            overlay.classList.add('opacity-0', 'pointer-events-none');
            menu.classList.remove('translate-x-0');
            menu.classList.add('-translate-x-full');
            document.body.classList.remove('overflow-hidden');
            menu.setAttribute('aria-hidden', 'true');
            menu.setAttribute('inert', '');
            menu.inert = true;
            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
                if (document.activeElement && menu.contains(document.activeElement)) {
                    toggle.focus();
                }
            }
            setTimeout(function () {
                overlay.classList.add('hidden');
                menu.classList.add('hidden');
            }, 300);
        }

        if (toggle) toggle.addEventListener('click', openMenu);
        if (bottomBtn) bottomBtn.addEventListener('click', openMenu);
        if (closeBtn) closeBtn.addEventListener('click', closeMenu);
        if (overlay) overlay.addEventListener('click', closeMenu);

        menu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (!link.classList.contains('mobile-menu-toggle')) {
                    closeMenu();
                }
            });
        });

        document.addEventListener('click', function (e) {
            var submenuToggle = e.target.closest('.mobile-menu-toggle');
            if (!submenuToggle) return;
            e.preventDefault();
            var parent = submenuToggle.parentElement;
            var submenu = parent ? parent.nextElementSibling : null;
            if (submenu && submenu.tagName === 'UL') {
                submenu.classList.toggle('hidden');
                var isExpanded = !submenu.classList.contains('hidden');
                submenuToggle.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
                var icon = submenuToggle.querySelector('span');
                if (icon) icon.classList.toggle('rotate-180');
                submenuToggle.classList.toggle('text-primary');
            }
        });

        var touchStartX = 0;
        menu.addEventListener('touchstart', function (e) {
            touchStartX = e.changedTouches[0].clientX;
        }, { passive: true });

        menu.addEventListener('touchend', function (e) {
            var touchEndX = e.changedTouches[0].clientX;
            if (touchEndX - touchStartX < -100) {
                closeMenu();
            }
        }, { passive: true });

        document.addEventListener('keydown', function (e) {
            if (!toggle || toggle.getAttribute('aria-expanded') !== 'true') return;
            if (e.key === 'Escape') {
                closeMenu();
                return;
            }
            trapFocus(menu, e);
        });

        var exploreTrigger = document.getElementById('mobile-explore-trigger');
        if (exploreTrigger) {
            exploreTrigger.addEventListener('click', function (e) {
                e.preventDefault();
                var searchTrigger = document.querySelector('.mobilenews-search-trigger');
                if (searchTrigger) searchTrigger.click();
            });
        }
    }

    /* ---------------------------------------------------------------
     * Scroll to top & bottom nav autohide & sticky ad
     * ------------------------------------------------------------- */
    function initScrollUi() {
        var scrollToTopBtn = document.getElementById('scroll-to-top');
        var bottomNav = document.getElementById('mobile-bottom-nav');

        if (scrollToTopBtn) {
            window.addEventListener('scroll', function () {
                if ((window.pageYOffset || document.documentElement.scrollTop) > 300) {
                    scrollToTopBtn.classList.remove('opacity-0', 'invisible', 'translate-y-10');
                    scrollToTopBtn.classList.add('opacity-100', 'visible', 'translate-y-0');
                } else {
                    scrollToTopBtn.classList.add('opacity-0', 'invisible', 'translate-y-10');
                    scrollToTopBtn.classList.remove('opacity-100', 'visible', 'translate-y-0');
                }
            }, { passive: true });

            scrollToTopBtn.addEventListener('click', function (e) {
                e.preventDefault();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        if (bottomNav && config.bottom_nav_autohide) {
            var lastScrollTop = 0;
            window.addEventListener('scroll', function () {
                var st = window.pageYOffset || document.documentElement.scrollTop;
                if (st > lastScrollTop && st > 100) {
                    bottomNav.style.transform = 'translateY(100%)';
                } else {
                    bottomNav.style.transform = 'translateY(0)';
                }
                lastScrollTop = st;
            }, { passive: true });
        }

        var stickyAd = document.getElementById('mobilenews-sticky-ad');
        var closeStickyAd = document.getElementById('close-sticky-ad');
        if (stickyAd) {
            try {
                if (sessionStorage.getItem('mobilenews_sticky_ad_closed') === '1') {
                    stickyAd.style.display = 'none';
                }
            } catch (err) { /* ignore */ }

            if (closeStickyAd) {
                closeStickyAd.addEventListener('click', function () {
                    stickyAd.style.transform = 'translateY(150%)';
                    try {
                        sessionStorage.setItem('mobilenews_sticky_ad_closed', '1');
                    } catch (err) { /* ignore */ }
                    setTimeout(function () {
                        stickyAd.style.display = 'none';
                    }, 300);
                });
            }
        }
    }

    /* ---------------------------------------------------------------
     * Cookie consent banner, preferences and category gating
     * ------------------------------------------------------------- */
    function initConsentUi() {
        var api = window.mobilenewsConsent;
        var banner = document.querySelector('[data-mobilenews-consent-banner]');
        if (!api || !banner) {
            return;
        }

        var checks = {
            functional: banner.querySelector('[data-mobilenews-consent-category="functional"]'),
            analytics: banner.querySelector('[data-mobilenews-consent-category="analytics"]'),
            marketing: banner.querySelector('[data-mobilenews-consent-category="marketing"]')
        };

        function syncFromState() {
            var state = typeof api.state === 'function' ? api.state() : {};
            Object.keys(checks).forEach(function (category) {
                if (checks[category]) {
                    checks[category].checked = !!(state && state[category]);
                }
            });
        }

        function close() {
            banner.hidden = true;
        }

        function open() {
            syncFromState();
            banner.hidden = false;
            var heading = banner.querySelector('#mobilenews-consent-title');
            if (heading && typeof heading.focus === 'function') {
                heading.focus();
            }
        }

        var accept = banner.querySelector('[data-mobilenews-consent-accept]');
        if (accept) {
            accept.addEventListener('click', function () {
                api.save({ functional: true, analytics: true, marketing: true });
                close();
            });
        }

        var reject = banner.querySelector('[data-mobilenews-consent-reject]');
        if (reject) {
            reject.addEventListener('click', function () {
                api.save({ functional: false, analytics: false, marketing: false });
                close();
            });
        }

        var save = banner.querySelector('[data-mobilenews-consent-save]');
        if (save) {
            save.addEventListener('click', function () {
                api.save({
                    functional: !!(checks.functional && checks.functional.checked),
                    analytics: !!(checks.analytics && checks.analytics.checked),
                    marketing: !!(checks.marketing && checks.marketing.checked)
                });
                close();
            });
        }

        document.querySelectorAll('[data-mobilenews-consent-open]').forEach(function (trigger) {
            trigger.addEventListener('click', function (e) {
                e.preventDefault();
                open();
            });
        });

        document.addEventListener('mobilenews:consent', function (event) {
            syncFromState();
            if (event.detail && event.detail.functional) {
                initGeoFeatures();
            }
        });

        syncFromState();
    }

    /* ---------------------------------------------------------------
     * PWA service worker + install prompt + update notification
     * ------------------------------------------------------------- */
    function initPWA() {
        if (!config.sw_url || !('serviceWorker' in navigator) || !window.isSecureContext) {
            return;
        }

        var deferredPrompt = null;
        var updateBanner   = null;

        // ── Register SW ────────────────────────────────────────────
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(config.sw_url, { scope: '/' })
                .then(function (reg) {

                    // Check for waiting SW (new version available).
                    function checkForWaiting() {
                        if (reg.waiting) {
                            showUpdateBanner(reg.waiting);
                        }
                    }

                    checkForWaiting();
                    reg.addEventListener('updatefound', function () {
                        var newWorker = reg.installing;
                        if (!newWorker) return;
                        newWorker.addEventListener('statechange', function () {
                            if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                                showUpdateBanner(newWorker);
                            }
                        });
                    });

                    // Auto-check for updates every 60 minutes.
                    setInterval(function () { reg.update(); }, 60 * 60 * 1000);

                    // Reload when SW activates new version.
                    var refreshing = false;
                    navigator.serviceWorker.addEventListener('controllerchange', function () {
                        if (!refreshing) {
                            refreshing = true;
                            window.location.reload();
                        }
                    });
                })
                .catch(function (err) {
                    // SW registration failed (HTTP, mixed content, or permissions)
                    if (typeof console !== 'undefined' && console.warn) {
                        console.warn('[MN PWA] Service worker registration failed:', err && err.message);
                    }
                });
        });

        // Request persistent storage to prevent mobile OS from silently evicting caches.
        if (navigator.storage && navigator.storage.persist) {
            navigator.storage.persist().catch(function (err) {
                // Non-critical — persist() may be denied by browser policy.
                if (typeof console !== 'undefined' && console.warn) {
                    console.warn('[MN PWA] storage.persist() denied:', err && err.message);
                }
            });
        }

        // ── Install prompt (A2HS) ───────────────────────────────────
        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            deferredPrompt = e;
            showInstallChip();
        });

        window.addEventListener('appinstalled', function () {
            deferredPrompt = null;
            hideInstallChip();
        });

        // ── Show "Update tersedia" banner ───────────────────────────
        function showUpdateBanner(worker) {
            if (updateBanner) return;
            updateBanner = document.createElement('div');
            updateBanner.id = 'mn-pwa-update-bar';
            updateBanner.setAttribute('role', 'status');
            updateBanner.setAttribute('aria-live', 'polite');
            updateBanner.style.cssText = [
                'position:fixed', 'bottom:0', 'left:0', 'right:0', 'z-index:9998',
                'background:var(--color-primary,#168098)', 'color:#fff',
                'padding:.75rem 1.25rem', 'display:flex', 'align-items:center',
                'justify-content:space-between', 'gap:1rem',
                'font-family:inherit', 'font-size:.875rem', 'font-weight:600',
                'box-shadow:0 -4px 16px rgba(0,0,0,.2)',
            ].join(';');

            var msg = document.createElement('span');
            msg.textContent = 'Versi baru tersedia.';

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = 'Perbarui Sekarang';
            btn.style.cssText = [
                'background:rgba(255,255,255,.2)', 'border:1px solid rgba(255,255,255,.4)',
                'color:#fff', 'padding:.375rem .875rem', 'border-radius:.5rem',
                'cursor:pointer', 'font-weight:700', 'font-size:.8125rem',
                'white-space:nowrap',
            ].join(';');

            var close = document.createElement('button');
            close.type = 'button';
            close.setAttribute('aria-label', 'Tutup');
            close.textContent = '✕';
            close.style.cssText = 'background:none;border:none;color:#fff;cursor:pointer;font-size:1rem;padding:.25rem;';

            btn.addEventListener('click', function () {
                worker.postMessage({ type: 'SKIP_WAITING' });
            });
            close.addEventListener('click', function () {
                if (updateBanner && updateBanner.parentNode) {
                    updateBanner.parentNode.removeChild(updateBanner);
                }
                updateBanner = null;
            });

            updateBanner.appendChild(msg);
            updateBanner.appendChild(btn);
            updateBanner.appendChild(close);
            document.body.appendChild(updateBanner);
        }

        // ── Install chip (A2HS) ─────────────────────────────────────
        function showInstallChip() {
            if (document.getElementById('mn-pwa-install-chip')) return;
            var chip = document.createElement('div');
            chip.id = 'mn-pwa-install-chip';
            chip.style.cssText = [
                'position:fixed', 'bottom:5rem', 'right:1rem', 'z-index:9997',
                'background:var(--color-primary,#168098)', 'color:#fff',
                'border-radius:9999px', 'padding:.625rem 1.125rem',
                'font-size:.8125rem', 'font-weight:700', 'cursor:pointer',
                'box-shadow:0 4px 16px rgba(0,0,0,.2)', 'display:flex',
                'align-items:center', 'gap:.5rem',
                'transition:transform .15s ease,opacity .15s ease',
            ].join(';');
            chip.setAttribute('role', 'button');
            chip.setAttribute('aria-label', 'Install aplikasi');
            chip.setAttribute('tabindex', '0');
            chip.innerHTML = '<span style="font-size:1.1rem">⬇</span> Pasang Aplikasi';

            function triggerInstall() {
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function () {
                    deferredPrompt = null;
                    if (chip.parentNode) chip.parentNode.removeChild(chip);
                });
            }

            chip.addEventListener('click', triggerInstall);
            chip.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); triggerInstall(); }
            });
            document.body.appendChild(chip);

            // Auto-hide after 8 seconds if not interacted with
            setTimeout(function () {
                if (chip.parentNode) {
                    chip.style.opacity = '0';
                    chip.style.transform = 'translateY(8px)';
                    setTimeout(function () {
                        if (chip.parentNode) chip.parentNode.removeChild(chip);
                    }, 300);
                }
            }, 8000);
        }

        function hideInstallChip() {
            var chip = document.getElementById('mn-pwa-install-chip');
            if (chip && chip.parentNode) chip.parentNode.removeChild(chip);
        }
    }

    /* Icon fonts render ligature text; hide decorative icons from assistive tech. */
    function initDecorativeIcons() {
        var icons = document.querySelectorAll('.material-symbols-outlined, i[class^="ri-"], i[class*=" ri-"]');
        icons.forEach(function (icon) {
            icon.setAttribute('aria-hidden', 'true');
            icon.setAttribute('focusable', 'false');
        });
    }

    /* ---------------------------------------------------------------
     * Category Drawer (bottom sheet — mobile nav item 2)
     * ------------------------------------------------------------- */
    function initCategoryDrawer() {
        var drawer   = document.getElementById('mn-category-drawer');
        var trigger  = document.getElementById('mn-bnav-categories');
        var closeBtn = document.getElementById('mn-cat-drawer-close');
        var backdrop = document.getElementById('mn-cat-drawer-backdrop');
        if (!drawer || !trigger) return;

        var isOpen = false;

        function openDrawer() {
            isOpen = true;
            drawer.removeAttribute('inert');
            drawer.setAttribute('aria-hidden', 'false');
            trigger.setAttribute('aria-expanded', 'true');
            document.body.classList.add('overflow-hidden');
        }

        function closeDrawer() {
            if (!isOpen) return;
            isOpen = false;
            drawer.setAttribute('aria-hidden', 'true');
            trigger.setAttribute('aria-expanded', 'false');
            setTimeout(function () {
                drawer.setAttribute('inert', '');
                document.body.classList.remove('overflow-hidden');
            }, 300);
        }

        trigger.addEventListener('click', function () {
            isOpen ? closeDrawer() : openDrawer();
        });

        if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
        if (backdrop) backdrop.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', function (e) {
            if (isOpen && e.key === 'Escape') closeDrawer();
        });

        // Close drawer when navigating to a category
        drawer.querySelectorAll('.mn-cat-drawer__item, .mn-cat-drawer__all').forEach(function (link) {
            link.addEventListener('click', closeDrawer);
        });
    }

    /* ---------------------------------------------------------------
     * Header height CSS variable — keeps sidebar sticky offset correct
     * when header height changes (sticky header shrinks, etc.)
     * ------------------------------------------------------------- */
    function initHeaderHeightVar() {
        var header = document.querySelector('.site-header');
        if (!header) return;

        function update() {
            document.documentElement.style.setProperty('--header-height', header.offsetHeight + 'px');
        }

        update();

        // ResizeObserver keeps the var accurate if header changes size.
        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(update).observe(header);
        } else {
            window.addEventListener('resize', update, { passive: true });
        }
    }

    function initHistoryBack() {
        document.querySelectorAll('[data-history-back]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (window.history.length > 1) {
                    window.history.back();
                } else {
                    window.location.href = '/';
                }
            });
        });
    }

    ready(function () {
        initDarkMode();
        initGeoFeatures();
        initRegionalLocate();
        initArchive();
        initReadingProgress();
        initSearchOverlay();
        initMobileMenu();
        initScrollUi();
        initConsentUi();
        initPWA();
        initHistoryBack();
        initDecorativeIcons();
        initHeaderHeightVar();
        initCategoryDrawer();
    });
})();
