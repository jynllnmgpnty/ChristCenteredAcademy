<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-visual">
    <meta name="description" content="@yield('meta_description', 'Christ Centered Academy of Lipa City Inc. — Quality Christian education for Kindergarten to Grade 6. Nurturing young minds with faith, excellence, and love.')">
    <meta name="keywords" content="Christ Centered Academy, Lipa City, Christian school, elementary school, kindergarten, grade school, Batangas, Philippines, CCALCI, DepEd recognized">
    <meta name="author" content="Christ Centered Academy of Lipa City Inc.">
    <meta name="robots" content="@yield('meta_robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')">
    <meta name="googlebot" content="@yield('meta_googlebot', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')">
    <meta name="google-site-verification" content="google48eeff449f90cdfd">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1a1f4e">

    <!-- Canonical URL & Agent Discovery Links -->
    <link rel="canonical" href="@yield('canonical_url', url()->current())">
    <link rel="alternate" type="text/markdown" href="{{ url()->current() }}?format=markdown" title="Markdown Representation">
    <link rel="llms-txt" type="text/markdown" href="{{ url('/llms.txt') }}" title="LLMs Summary">
    <link rel="mcp-server-card" type="application/json" href="{{ url('/.well-known/mcp/server-card.json') }}" title="MCP Server Card">

    <title>@yield('title', 'Christ Centered Academy of Lipa City Inc.')</title>

    <!-- Open Graph / Facebook -->
    <meta property="og:site_name" content="Christ Centered Academy of Lipa City Inc.">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', 'Christ Centered Academy of Lipa City Inc.')">
    <meta property="og:description" content="@yield('meta_description', 'Christ Centered Academy of Lipa City Inc. — Quality Christian education for Kindergarten to Grade 6. Nurturing young minds with faith, excellence, and love.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', asset('images/logo1.png'))">
    <meta property="og:image:alt" content="Christ Centered Academy of Lipa City Inc.">
    <meta property="og:locale" content="en_PH">

    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Christ Centered Academy of Lipa City Inc.')">
    <meta name="twitter:description" content="@yield('meta_description', 'Christ Centered Academy of Lipa City Inc. — Quality Christian education for Kindergarten to Grade 6. Nurturing young minds with faith, excellence, and love.')">
    <meta name="twitter:image" content="@yield('og_image', asset('images/logo1.png'))">

    <!-- Local & Geographic SEO -->
    <meta name="geo.region" content="PH-BTG">
    <meta name="geo.placename" content="Lipa City, Batangas">
    <meta name="geo.position" content="13.9634;121.1633">
    <meta name="ICBM" content="13.9634, 121.1633">

    <!-- Structured Data (Schema.org JSON-LD) -->
    @php
        $sameAsProfiles = [
            'https://www.facebook.com/ChristCenteredAcademyLipa',
            'https://www.google.com/maps/search/?api=1&query=X5HC%2B28F%2C+Purok+1+Brgy%2C+Lipa+City%2C+4217+Batangas',
            'https://www.openstreetmap.org/?mlat=13.977559&mlon=121.170747#map=17/13.977559/121.170747',
        ];
        $postalAddressNode = [
            '@type' => 'PostalAddress',
            'streetAddress' => 'X5HC+28F, Purok 1, Brgy. Inosluban',
            'addressLocality' => 'Lipa City',
            'addressRegion' => 'Batangas',
            'postalCode' => '4217',
            'addressCountry' => 'PH',
        ];
        $geoCoordinatesNode = [
            '@type' => 'GeoCoordinates',
            'latitude' => 13.977559,
            'longitude' => 121.170747,
        ];
        $openingHoursNode = [
            [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'opens' => '07:00',
                'closes' => '17:00',
            ],
        ];
        $contactPointNode = [
            [
                '@type' => 'ContactPoint',
                'telephone' => '+63-43-404-9927',
                'email' => 'ccalipainc@gmail.com',
                'contactType' => 'admissions and registrar',
                'areaServed' => 'PH',
                'availableLanguage' => ['English', 'Filipino'],
            ],
        ];
    @endphp
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => url('/') . '#organization',
                'name' => 'Christ Centered Academy of Lipa City Inc.',
                'legalName' => 'Christ Centered Academy of Lipa City Inc.',
                'alternateName' => ['CCA Lipa', 'CCALCI', 'Christ Centered Academy'],
                'url' => url('/'),
                'logo' => [
                    '@type' => 'ImageObject',
                    '@id' => url('/') . '#logo',
                    'url' => asset('images/logo1.png'),
                    'contentUrl' => asset('images/logo1.png'),
                    'caption' => 'Christ Centered Academy of Lipa City Inc.',
                ],
                'image' => asset('images/logo1.png'),
                'description' => 'Christ Centered Academy of Lipa City Inc. (CCALCI) is a DepEd-recognized Christian elementary and preschool institution in Lipa City, Batangas offering Kindergarten through Grade 6.',
                'telephone' => '+63-43-404-9927',
                'email' => 'ccalipainc@gmail.com',
                'address' => $postalAddressNode,
                'contactPoint' => $contactPointNode,
                'sameAs' => $sameAsProfiles,
            ],
            [
                '@type' => 'LocalBusiness',
                '@id' => url('/') . '#localbusiness',
                'name' => 'Christ Centered Academy of Lipa City Inc.',
                'alternateName' => ['CCA Lipa', 'CCALCI'],
                'url' => url('/'),
                'image' => asset('images/logo1.png'),
                'logo' => asset('images/logo1.png'),
                'description' => 'DepEd-recognized private Christian school in Brgy. Inosluban, Lipa City, Batangas providing Kindergarten and Elementary (Grades 1–6) education.',
                'telephone' => '+63-43-404-9927',
                'email' => 'ccalipainc@gmail.com',
                'priceRange' => '₱₱',
                'address' => $postalAddressNode,
                'geo' => $geoCoordinatesNode,
                'openingHoursSpecification' => $openingHoursNode,
                'parentOrganization' => ['@id' => url('/') . '#organization'],
                'sameAs' => $sameAsProfiles,
            ],
            [
                '@type' => 'School',
                '@id' => url('/') . '#school',
                'name' => 'Christ Centered Academy of Lipa City Inc.',
                'alternateName' => ['CCA Lipa', 'CCALCI', 'Christ Centered Academy'],
                'url' => url('/'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('images/logo1.png'),
                ],
                'image' => asset('images/logo1.png'),
                'description' => 'Christ Centered Academy of Lipa City Inc. provides high-quality Christian education from Kindergarten to Grade 6 in Lipa City, Batangas.',
                'address' => $postalAddressNode,
                'geo' => $geoCoordinatesNode,
                'telephone' => '+63-43-404-9927',
                'email' => 'ccalipainc@gmail.com',
                'openingHoursSpecification' => $openingHoursNode,
                'contactPoint' => $contactPointNode,
                'parentOrganization' => ['@id' => url('/') . '#organization'],
                'sameAs' => $sameAsProfiles,
            ],
            [
                '@type' => 'WebSite',
                '@id' => url('/') . '#website',
                'url' => url('/'),
                'name' => 'Christ Centered Academy of Lipa City Inc.',
                'description' => 'Official Website and Portal System of Christ Centered Academy of Lipa City Inc.',
                'publisher' => [
                    '@id' => url('/') . '#organization',
                ],
                'inLanguage' => 'en-PH',
            ],
            [
                '@type' => 'WebPage',
                '@id' => url()->current() . '#webpage',
                'url' => url()->current(),
                'name' => 'Christ Centered Academy of Lipa City Inc.',
                'isPartOf' => ['@id' => url('/') . '#website'],
                'about' => ['@id' => url('/') . '#school'],
                'inLanguage' => 'en-PH',
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => url()->current() . '#breadcrumb',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Home',
                        'item' => url('/'),
                    ],
                ],
            ],
            [
                '@type' => 'Service',
                '@id' => url('/') . '#service-education',
                'name' => 'K–6 Christian Elementary & Preschool Education',
                'serviceType' => 'Private Christian Basic Education (Kindergarten to Grade 6)',
                'provider' => ['@id' => url('/') . '#organization'],
                'areaServed' => [
                    '@type' => 'Place',
                    'name' => 'Lipa City, Batangas, Philippines',
                ],
                'description' => 'Holistic DepEd-recognized Christian education for Kindergarten, Primary (Grades 1–3), and Intermediate (Grades 4–6) learners.',
            ],
            [
                '@type' => 'Course',
                '@id' => url('/programs') . '#course-k6',
                'name' => 'Kindergarten to Grade 6 DepEd Curriculum with Christian Living & Robotics',
                'description' => 'Comprehensive K–6 elementary academic program integrating DepEd curriculum standards, Biblical character formation (Luke 2:52), and Robotics/ICT enrichment.',
                'provider' => ['@id' => url('/') . '#school'],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => url('/') . '#faq',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'What grade levels are offered at Christ Centered Academy of Lipa City Inc.?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Christ Centered Academy of Lipa City Inc. offers Kindergarten, Primary Elementary (Grades 1 to 3), and Intermediate Elementary (Grades 4 to 6).',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Where is Christ Centered Academy of Lipa City Inc. located?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Our campus is located at X5HC+28F, Purok 1, Brgy. Inosluban, Lipa City, 4217 Batangas, Philippines. Office hours are Monday to Friday from 7:00 AM to 5:00 PM.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'What payment schemes and discounts are available for enrollment?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'We offer both a Full Payment scheme and a 10-Month Installment plan, along with Sibling Discounts, Early Bird Registration Discounts, and Academic Honor Discounts.',
                        ],
                    ],
                ],
            ],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>
    <!-- WebMCP Browser Agent Tool Registration -->
    <script>
        (function registerCcaWebMcpTools() {
            var tools = [
                {
                    name: 'get_school_info',
                    description: 'Retrieve official profile, address, contact numbers, office hours, academic programs (Kindergarten to Grade 6), and admissions information for Christ Centered Academy of Lipa City Inc.',
                    inputSchema: {
                        type: 'object',
                        properties: {
                            section: {
                                type: 'string',
                                enum: ['all', 'overview', 'contact', 'programs', 'admissions', 'faq'],
                                description: 'Section of school information to retrieve.'
                            }
                        }
                    },
                    execute: async function (input) {
                        var section = (input && input.section) ? input.section : 'all';
                        return {
                            name: 'Christ Centered Academy of Lipa City Inc. (CCALCI)',
                            section: section,
                            tagline: 'We do what we love, we love what we do (Luke 2:52)',
                            gradeLevels: ['Kindergarten', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'],
                            address: 'X5HC+28F, Purok 1, Brgy. Inosluban, Lipa City, 4217 Batangas, Philippines',
                            telephone: '(043) 404-9927',
                            email: 'ccalipainc@gmail.com',
                            officeHours: 'Monday - Friday, 7:00 AM - 5:00 PM',
                            llmsUrl: window.location.origin + '/llms.txt',
                            mcpServerCard: window.location.origin + '/.well-known/mcp/server-card.json'
                        };
                    }
                },
                {
                    name: 'ask_cca_assistant',
                    description: 'Ask the Christ Centered Academy AI Assistant a question about admissions, tuition fees, academic programs, school calendar events, or student handbook policies.',
                    inputSchema: {
                        type: 'object',
                        properties: {
                            query: {
                                type: 'string',
                                description: 'Natural-language question for the CCA Academic Assistant.'
                            }
                        },
                        required: ['query']
                    },
                    execute: async function (input) {
                        var queryText = (input && (input.query || input.message)) ? String(input.query || input.message) : '';
                        if (!queryText) {
                            return { error: 'A non-empty query is required.' };
                        }
                        var csrf = document.querySelector('meta[name="csrf-token"]');
                        var res = await fetch('/api/chatbot/query', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf ? csrf.getAttribute('content') : ''
                            },
                            body: JSON.stringify({ message: queryText })
                        });
                        return await res.json();
                    }
                },
                {
                    name: 'navigate_public_page',
                    description: 'Navigate to or retrieve the URL for a public page on christcenteredlipa.com (home, about, programs, admissions, announcements, calendar, handbook, contact).',
                    inputSchema: {
                        type: 'object',
                        properties: {
                            page: {
                                type: 'string',
                                enum: ['home', 'about', 'programs', 'admissions', 'announcements', 'calendar', 'handbook', 'contact', 'terms', 'privacy'],
                                description: 'Target public page.'
                            },
                            navigate: {
                                type: 'boolean',
                                description: 'If true, navigates the current browser tab to the selected page.'
                            }
                        },
                        required: ['page']
                    },
                    execute: async function (input) {
                        var pageMap = {
                            home: '/',
                            about: '/about',
                            programs: '/programs',
                            admissions: '/admissions',
                            announcements: '/announcements',
                            calendar: '/calendar',
                            handbook: '/handbook',
                            contact: '/contact',
                            terms: '/terms',
                            privacy: '/privacy'
                        };
                        var slug = (input && input.page && pageMap[input.page]) ? input.page : 'home';
                        var targetUrl = window.location.origin + pageMap[slug];
                        if (input && input.navigate) {
                            window.location.href = targetUrl;
                        }
                        return { page: slug, url: targetUrl, markdownUrl: targetUrl + '?format=markdown' };
                    }
                }
            ];

            function applyRegistration() {
                if (typeof navigator !== 'undefined' && navigator.modelContext) {
                    if (typeof navigator.modelContext.registerTool === 'function') {
                        tools.forEach(function (tool) {
                            try {
                                navigator.modelContext.registerTool(tool);
                            } catch (e) {}
                        });
                    } else if (typeof navigator.modelContext.provideContext === 'function') {
                        try {
                            navigator.modelContext.provideContext({ tools: tools });
                        } catch (e) {}
                    }
                }
            }

            applyRegistration();
            if (typeof document !== 'undefined') {
                document.addEventListener('DOMContentLoaded', applyRegistration);
            }
        })();
    </script>
    @stack('schema')
    @stack('styles')

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo1.png') }}">

    <!-- Preload Critical Above-The-Fold Brand Assets (LCP) -->
    <link rel="preload" as="image" href="{{ asset('images/logo1.png') }}" type="image/png" fetchpriority="high">

    <!-- Google Fonts Preconnect & Optimized Font Loading -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Open+Sans:ital,wght@0,400;0,500;0,600;1,400&display=swap">

    <!-- Admin & CMS Preview Authentication Context -->
    @php
        $isAdminAuth = auth()->check() && (auth()->user()->role === 'admin' || !empty(auth()->user()->admin_role));
    @endphp
    <meta name="cca-is-admin" content="{{ $isAdminAuth ? '1' : '0' }}">
    <script>
        window.__CCA_AUTH__ = {
            isAdmin: {{ $isAdminAuth ? 'true' : 'false' }},
            role: "{{ auth()->check() ? auth()->user()->role : 'guest' }}",
            isIframe: (window.self !== window.top)
        };
    </script>

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Global Print Styles -->
    <style>
        @media print {
            .navbar, footer, .footer, .cca-public-bnav, .cca-public-scrim, .cca-public-sheet,
            .cca-mobile-bottom-nav, .portal-bnav, .portal-scrim, .portal-sheet, .bottom-nav,
            .chatbot-toggle, .chatbot-window, .cca-explore-launcher, .cca-side-dock,
            #global-loader, .global-loader, .no-print {
                display: none !important;
                visibility: hidden !important;
            }
            body {
                padding-bottom: 0 !important;
                background: #ffffff !important;
                color: #000000 !important;
            }
        }

        /* ─── Universal Accessible Focus-Visible Ring System (WCAG 2.1 AA) ─── */
        :focus-visible {
            outline: 2px solid var(--blue, #17358f) !important;
            outline-offset: 2px !important;
            box-shadow: 0 0 0 4px rgba(23, 53, 143, 0.18) !important;
        }
        input:focus-visible, select:focus-visible, textarea:focus-visible {
            border-color: var(--blue, #17358f) !important;
        }

        /* ─── Accessible Inline Submit Spinner & Loading State ─── */
        .cca-spinner-inline {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: currentColor;
            border-radius: 50%;
            animation: cca-spin 0.65s linear infinite;
            margin-right: 6px;
            vertical-align: middle;
        }
        @keyframes cca-spin {
            to { transform: rotate(360deg); }
        }
        button.btn-loading, input[type="submit"].btn-loading {
            cursor: not-allowed !important;
            opacity: 0.85 !important;
            pointer-events: none !important;
        }

        /* ─── Invalid Field Highlighting (Auto-surfaced on Validation Failure) ─── */
        .is-invalid, input.is-invalid, select.is-invalid, textarea.is-invalid {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15) !important;
            animation: cca-shake 0.35s ease-in-out;
        }
        @keyframes cca-shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-4px); }
            40%, 80% { transform: translateX(4px); }
        }
    </style>
</head>
<body
    data-flash-success="{{ session('success') }}"
    data-flash-error="{{ session('error') ?? ($errors->any() ? $errors->first() : null) }}"
    data-flash-warning="{{ session('warning') }}"
    data-flash-info="{{ session('info') }}"
    data-errors-count="{{ $errors->count() }}"
    data-errors-fields="{{ $errors->any() ? json_encode($errors->keys()) : '' }}"
>
    <!-- Global Loader -->
    <div id="global-loader" class="global-loader active">
        <div class="global-loader-spinner"></div>
    </div>

    <!-- Navbar -->
    @include('partials.navbar')

    <!-- Main Content -->
    <main>
        @yield('content')
    </main>

    <!-- Footer -->
    @include('partials.footer')

    <!-- Mobile Bottom Navigation -->
    @include('partials.mobile-bottom-nav')

    <!-- Chatbot -->
    @include('partials.chatbot')

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>lucide.createIcons();</script>

    <!-- Global Loader Script -->
    <script>
        window.addEventListener('load', () => {
            const loader = document.getElementById('global-loader');
            if (loader) {
                setTimeout(() => {
                    loader.classList.remove('active');
                }, 200);
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            const loader = document.getElementById('global-loader');
            if (loader) {
                let loaderTimeout = null;

                const showLoader = () => {
                    loader.classList.add('active');
                    // Safety auto-dismiss after 5 seconds for downloads, exports, or slow connections
                    if (loaderTimeout) clearTimeout(loaderTimeout);
                    loaderTimeout = setTimeout(() => {
                        loader.classList.remove('active');
                    }, 5000);
                };

                document.querySelectorAll('form').forEach(form => {
                    form.addEventListener('submit', () => {
                        if (form.getAttribute('target') !== '_blank' && form.checkValidity()) {
                            showLoader();
                        }
                    });
                });

                window.addEventListener('beforeunload', () => {
                    showLoader();
                });

                // Dismiss loader on click to prevent interface locking
                loader.addEventListener('click', () => {
                    loader.classList.remove('active');
                    if (loaderTimeout) clearTimeout(loaderTimeout);
                });
            }
        });
    </script>

    @if(request()->has('cms_preview'))
    <!-- ── CMS Interactive Live Preview Bridge ── -->
    <style>
        .chatbot-wrapper, #global-loader, .public-bottom-nav {
            display: none !important;
        }
        html {
            scroll-behavior: smooth !important;
        }
        .cms-target-highlight {
            outline: 3px solid #ffde1b !important;
            outline-offset: 4px !important;
            box-shadow: 0 0 26px rgba(255, 222, 27, 0.8), 0 0 10px rgba(7, 9, 90, 0.4) !important;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
            animation: cmsGlowPulse 1.8s ease-in-out infinite !important;
            border-radius: 8px;
            position: relative;
            z-index: 999;
        }
        @keyframes cmsGlowPulse {
            0% { outline-color: #ffde1b; }
            50% { outline-color: #cf0707; }
            100% { outline-color: #ffde1b; }
        }
        [data-cms-key] {
            cursor: pointer;
            transition: outline 0.15s ease;
        }
        [data-cms-key]:hover {
            outline: 1.5px dashed rgba(20, 58, 145, 0.5) !important;
            outline-offset: 2px;
        }
    </style>
    <script>
        (function() {
            // Helper to clean existing highlights
            function clearHighlights() {
                document.querySelectorAll('.cms-target-highlight').forEach(el => el.classList.remove('cms-target-highlight'));
            }

            // Message handler from parent CMS editor
            window.addEventListener('message', function(e) {
                if (!e.data || !e.data.type) return;

                if (e.data.type === 'CMS_HIGHLIGHT_AND_SCROLL') {
                    const key = e.data.key;
                    clearHighlights();

                    const el = document.querySelector(`[data-cms-key="${key}"]`);
                    if (el) {
                        const targetCard = el.closest('.program-card, .program-card-modern, .cocurricular-card, .facility-card, .honor-card, .wc-pillar-card, .dimension-card, .core-value-card, .philosophy-pillar-card, .different-card, .step-card, .enroll-step-card, .payment-plan-card, .grant-discount-card, .discount-card, .department-card, .visiting-step-card, .hub-card, .hub-card-modern, .comm-pillar-box, .hero-content-home, .hero-content-page, .about-hero-section') || el;
                        targetCard.classList.add('cms-target-highlight');
                        targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } else {
                        // Section-level fallback
                        const prefixes = [
                            { p: 'home.hero', s: '.cca-home, #hero, .hero-content-home' },
                            { p: 'home.hub', s: '#student-hub, .hub-list' },
                            { p: 'home.prog', s: '#academics, .program-grid-modern' },
                            { p: 'home.announcements', s: '#announcements, .announcements-section' },
                            { p: 'home.reviews', s: '#reviews, .parent-reviews-section' },
                            { p: 'about.hero', s: '.hero-content-page, .about-hero-section' },
                            { p: 'about.who', s: '#who-we-are' },
                            { p: 'about.dim', s: '.dimensions-quad-grid, #who-we-are' },
                            { p: 'about.val', s: '#core-values' },
                            { p: 'about.diff', s: '#what-makes-cca-different' },
                            { p: 'about.pillar', s: '#educational-philosophy' },
                            { p: 'about.obj', s: '#goals-objectives' },
                            { p: 'programs.hero', s: '#hero, .hero-content-page' },
                            { p: 'programs.card', s: '#programs, .programs-tri-grid' },
                            { p: 'programs.cocurricular', s: '#cocurricular, .cocurricular-grid' },
                            { p: 'programs.facility', s: '#facilities, .facilities-grid' },
                            { p: 'programs.honor', s: '#honors, .honors-quad-grid' },
                            { p: 'admissions.hero', s: '#hero, .hero-content-page' },
                            { p: 'admissions.welcome', s: '#welcome-commitment' },
                            { p: 'admissions.pillar', s: '#welcome-commitment, .commitment-tri-grid' },
                            { p: 'admissions.step', s: '#steps, .steps-5-grid' },
                            { p: 'admissions.plan', s: '#payment-plans, .payment-plans-grid' },
                            { p: 'admissions.discount', s: '#discounts, .discounts-quad-grid' },
                            { p: 'contact.hero', s: '#hero, .hero-content-page' },
                            { p: 'contact.dept', s: '#contact-form-section, .department-card' },
                            { p: 'contact.visit', s: '#visiting-guide, .visiting-guide-grid' },
                            { p: 'announcements.hero', s: '#hero, .hero-content-page' },
                            { p: 'announcements.cta', s: '#announcements-cta' },
                        ];
                        for (let item of prefixes) {
                            if (key.startsWith(item.p)) {
                                const sec = document.querySelector(item.s);
                                if (sec) {
                                    sec.classList.add('cms-target-highlight');
                                    sec.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                    break;
                                }
                            }
                        }
                    }
                }

                if (e.data.type === 'CMS_UPDATE_CONTENT') {
                    const { key, value } = e.data;
                    const el = document.querySelector(`[data-cms-key="${key}"]`);
                    if (el) {
                        if (el.tagName === 'IMG') {
                            el.src = value;
                        } else {
                            if (value.includes('\n')) {
                                el.innerHTML = value.replace(/\n/g, '<br>');
                            } else {
                                el.textContent = value;
                            }
                        }
                    }
                }
            });

            // Bi-directional click to focus editor
            document.addEventListener('click', function(e) {
                const cmsTarget = e.target.closest('[data-cms-key]');
                if (cmsTarget) {
                    e.preventDefault();
                    e.stopPropagation();
                    const key = cmsTarget.getAttribute('data-cms-key');
                    window.parent.postMessage({ type: 'CMS_FOCUS_FIELD', key: key }, '*');
                    clearHighlights();
                    cmsTarget.classList.add('cms-target-highlight');
                } else {
                    const anchor = e.target.closest('a');
                    if (anchor && anchor.getAttribute('href') && !anchor.getAttribute('href').startsWith('#')) {
                        e.preventDefault();
                    }
                }
            }, true);
        })();
    </script>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════
         CCA ANTI-INSPECT / RIGHT-CLICK GUARD
         Scope : Public website visitors only.
         Bypass: Logged-in administrators and CMS preview frames are excluded.
         ═══════════════════════════════════════════════════════════════════ --}}
    @if(!$isAdminAuth && !request()->has('cms_preview'))
    <script>
        /* CCA Public Protection Layer — early boot (unauthenticated guests only) */
        (function () {
            try {
                if (window.self !== window.top) return;
            } catch (e) {
                return;
            }
            document.addEventListener('contextmenu', function (e) { e.preventDefault(); return false; });
            document.addEventListener('selectstart', function (e) {
                var t = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
                if (t === 'input' || t === 'textarea' || (e.target && e.target.isContentEditable)) return true;
                e.preventDefault(); return false;
            });
            document.addEventListener('keydown', function (e) {
                var ctrl = e.ctrlKey || e.metaKey, shift = e.shiftKey;
                var key  = (e.key || '').toUpperCase(), code = e.keyCode || e.which;
                if (code === 123) { e.preventDefault(); return false; }
                if (ctrl && shift && (key === 'I' || key === 'J' || key === 'C')) { e.preventDefault(); return false; }
                if (ctrl && (key === 'U' || key === 'S' || key === 'P')) { e.preventDefault(); return false; }
            });
        }());
    </script>
    @endif
    @if(Auth::check())
        @include('partials.inactivity-modal')
    @endif
    @stack('scripts')
</body>
</html>
