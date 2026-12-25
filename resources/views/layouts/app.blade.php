@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $currentDoctor = currentDoctor();
    $brandColor = $currentDoctor?->brand_color ?: '#003366';
    $brandColorSafe = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $brandColor) ? $brandColor : '#003366';
    $doctorMonogram = $currentDoctor ? $currentDoctor->monogram($locale) : ($isRtl ? 'ع' : 'AB');
    $doctorPhotoUrl = $currentDoctor?->photoUrl();
    $isDefaultTenant = $currentDoctor === null || $currentDoctor->isDefaultTenant();
    $contactEmail = $currentDoctor?->email ?: ($isDefaultTenant ? config('services.medical_desk.email') : null);
    $contactWhatsappUrl = $currentDoctor?->whatsapp_url ?: ($isDefaultTenant ? config('services.medical_desk.whatsapp_url') : null);
    $contactPhone = $currentDoctor?->phone ?: ($isDefaultTenant ? config('services.medical_desk.telephone') : null);
    $baseUrl = rtrim(url('/'), '/');

    $homeAnchorPrefix = match ($locale) {
        'en' => '/en',
        'ar' => '/ar',
        default => '',
    };

    $isLandingPage = request()->routeIs('home.*');
    $isPricingPage = request()->routeIs('pricing', 'plans');
    $isArticlesIndex = request()->routeIs('articles.index.*');
    $isArticleShow = request()->routeIs('articles.show.*');
    $isGuidesIndex = request()->routeIs('guides.index.*');
    $isGuideShow = request()->routeIs('guides.show.*');
    $isPublicSeoPage = $isLandingPage || $isArticlesIndex || $isArticleShow || $isGuidesIndex || $isGuideShow;
    $showSchemaJsonLd = $isPublicSeoPage || $isPricingPage;

    if ($isGuideShow && isset($guide)) {
        $guideLang = $guide->schemaLanguage($locale);
        $altUrls = [
            'fr' => "{$baseUrl}/fr/guides/".$guide->slug_fr,
            'ar' => "{$baseUrl}/ar/guides/".$guide->slug_ar,
        ];
        $navLangHrefs = [
            'fr' => '/fr/guides/'.$guide->slug_fr,
            'en' => '/en/guides/'.$guide->slug_fr,
            'ar' => '/ar/guides/'.$guide->slug_ar,
        ];
        $canonicalUrl = $altUrls[$guideLang];
        $seoTitle = $guide->localizedTitle($guideLang).' | '.__('brand_name');
        $seoDesc = $guide->localizedMetaDescription($guideLang);
    } elseif ($isGuidesIndex) {
        $guideLang = $locale === 'ar' ? 'ar' : 'fr';
        $altUrls = [
            'fr' => "{$baseUrl}/fr/guides",
            'ar' => "{$baseUrl}/ar/guides",
        ];
        $navLangHrefs = [
            'fr' => '/fr/guides',
            'en' => '/en/guides',
            'ar' => '/ar/guides',
        ];
        $canonicalUrl = $altUrls[$guideLang];
        $seoTitle = __('guides_title').' | '.__('brand_name');
        $seoDesc = __('guides_subtitle');
    } elseif ($isArticleShow && isset($post)) {
        $altUrls = [
            'fr' => "{$baseUrl}/fr/articles/".$post->slug_fr,
            'en' => "{$baseUrl}/en/articles/".$post->slug_en,
            'ar' => "{$baseUrl}/ar/articles/".$post->slug_ar,
        ];
        $navLangHrefs = [
            'fr' => '/fr/articles/'.$post->slug_fr,
            'en' => '/en/articles/'.$post->slug_en,
            'ar' => '/ar/articles/'.$post->slug_ar,
        ];
        $canonicalUrl = $altUrls[$locale];
        $seoTitle = $post->localizedTitle($locale).' | '.__('brand_name');
        $seoDesc = $post->localizedExcerpt($locale);
    } elseif ($isArticlesIndex) {
        $altUrls = [
            'fr' => "{$baseUrl}/fr/articles",
            'en' => "{$baseUrl}/en/articles",
            'ar' => "{$baseUrl}/ar/articles",
        ];
        $navLangHrefs = [
            'fr' => '/fr/articles',
            'en' => '/en/articles',
            'ar' => '/ar/articles',
        ];
        $canonicalUrl = $altUrls[$locale];
        $seoTitle = __('articles_title').' | '.__('brand_name');
        $seoDesc = __('articles_subtitle');
    } else {
        $altUrls = [
            'fr' => "{$baseUrl}/",
            'en' => "{$baseUrl}/en",
            'ar' => "{$baseUrl}/ar",
        ];
        $navLangHrefs = [
            'fr' => '/fr',
            'en' => '/en',
            'ar' => '/ar',
        ];
        $canonicalUrl = $altUrls[$locale];
        if ($isDefaultTenant) {
            $seoTitle = __('seo_title');
            $seoDesc = __('seo_description');
        } else {
            $tenantHero = \App\Models\SiteContent::getSection('hero', $locale, $currentDoctor);
            $seoTitle = $currentDoctor->localizedName($locale).' | '.$currentDoctor->localizedSpecialty($locale);
            $seoDesc = \Illuminate\Support\Str::limit(strip_tags((string) ($tenantHero['subtitle'] ?? '')), 155);
        }
    }

    $layoutDoctorProfile = \App\Models\SiteContent::getSection('doctor_profile', $locale, $currentDoctor);
    $layoutFaqs = \App\Models\SiteContent::getSection('faqs', $locale, $currentDoctor);

    $ogLocale = match ($locale) {
        'en' => 'en_US',
        'ar' => 'ar_DZ',
        default => 'fr_FR',
    };

    $altOgLocales = array_diff(['fr_FR', 'en_US', 'ar_DZ'], [$ogLocale]);
@endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="scroll-smooth" style="--brand: {{ $brandColorSafe }};">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}" />

    <!-- Primary SEO Meta Tags (<60 char title, <155 char description) -->
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}" />
    <meta name="robots" content="{{ $isPublicSeoPage ? 'index, follow, max-image-preview:large, max-snippet:-1' : 'noindex, follow' }}" />
    @if ($isPublicSeoPage)
        <link rel="canonical" href="{{ $canonicalUrl }}" />
        <link rel="alternate" hreflang="fr" href="{{ $altUrls['fr'] }}" />
        @if (isset($altUrls['en']))
            <link rel="alternate" hreflang="en" href="{{ $altUrls['en'] }}" />
        @endif
        <link rel="alternate" hreflang="ar" href="{{ $altUrls['ar'] }}" />
        <link rel="alternate" hreflang="x-default" href="{{ $altUrls['fr'] }}" />
    @endif

    <!-- Open Graph -->
    <meta property="og:type" content="{{ ($isArticleShow || $isGuideShow) ? 'article' : 'website' }}" />
    <meta property="og:locale" content="{{ $ogLocale }}" />
    @foreach ($altOgLocales as $altLocale)
        <meta property="og:locale:alternate" content="{{ $altLocale }}" />
    @endforeach
    <meta property="og:title" content="{{ $seoTitle }}" />
    <meta property="og:description" content="{{ $seoDesc }}" />
    <meta property="og:url" content="{{ $canonicalUrl }}" />
    <meta property="og:site_name" content="{{ $layoutDoctorProfile['name'] ?? __('brand_name') }}" />
    @if ($doctorPhotoUrl)
        <meta property="og:image" content="{{ $doctorPhotoUrl }}" />
    @endif

    <!-- Google Fonts: Inter (LTR) & Tajawal (RTL Arabic) -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet" />

    <!-- Flicker-Free Dark/Light Mode Initialization -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('dr_theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if ($showSchemaJsonLd)
        <!-- JSON-LD Physician, MedicalClinic, FAQPage & MedicalWebPage Schema -->
        <x-schema-jsonld
            :locale="$locale"
            :canonical-url="$canonicalUrl"
            :description="$seoDesc"
            :is-landing-page="$isLandingPage"
            :is-pricing-page="$isPricingPage"
            :is-guide-page="$isGuideShow"
            :guide="$guide ?? null"
            :faqs="$layoutFaqs['items'] ?? []"
            :doctor-profile="$layoutDoctorProfile"
        />
    @endif
</head>
<body class="min-h-screen flex flex-col bg-white text-slate-900 dark:bg-navy-950 dark:text-slate-100 antialiased">

    <!-- STICKY CLINICAL HEADER -->
    <header x-data="{ mobileMenu: false }" class="sticky top-0 z-50 h-20 w-full border-b border-slate-200/80 dark:border-slate-800 bg-white/90 dark:bg-slate-950/90 backdrop-blur-md">
        <nav aria-label="Primary Navigation" class="max-w-7xl mx-auto px-4 sm:px-6 flex h-full items-center justify-between gap-4">
            <!-- Brand Block -->
            <a href="{{ route("home.{$locale}") }}" class="flex items-center gap-2.5 min-w-0 shrink group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-clinical-blue to-clinical-sky text-white flex items-center justify-center shrink-0 shadow-sm">
                    <span class="{{ ($locale === 'ar' && $doctorMonogram === 'ع') ? 'monogram-seal text-3xl pt-0.5' : 'text-base font-extrabold tracking-tight' }} leading-none" aria-hidden="true">{{ $doctorMonogram }}</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="font-bold text-sm sm:text-base text-slate-900 dark:text-white leading-tight whitespace-nowrap truncate max-w-[160px] sm:max-w-[210px] xl:max-w-[220px]">{{ $layoutDoctorProfile['name'] ?? __('brand_name') }}</span>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 leading-tight whitespace-nowrap truncate max-w-[160px] sm:max-w-[210px] xl:max-w-[220px]">{{ $layoutDoctorProfile['subtitle'] ?? __('brand_subtitle') }}</span>
                </div>
            </a>

            <!-- Center Navigation (Desktop xl+) -->
            <div class="hidden xl:flex items-center gap-5 shrink-0">
                <a href="{{ $homeAnchorPrefix }}/#specialties" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white transition-colors whitespace-nowrap">{{ __('nav_specialties') }}</a>
                <a href="{{ $homeAnchorPrefix }}/#process" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white transition-colors whitespace-nowrap">{{ __('nav_process') }}</a>
                <a href="{{ route('guides.index.' . $locale) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white transition-colors whitespace-nowrap">{{ __('nav_guides') }}</a>
                <a href="{{ route('articles.index.' . $locale) }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white transition-colors whitespace-nowrap">{{ __('nav_articles') }}</a>
                <a href="{{ $homeAnchorPrefix }}/#faq" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white transition-colors whitespace-nowrap">{{ __('nav_faq') }}</a>
            </div>

            <!-- Right Controls: Globe Switcher, Dark Mode, Divider & Auth Actions -->
            <div class="flex items-center gap-2 shrink-0">
                <!-- Globe Icon Language Dropdown -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button
                        type="button"
                        @click="open = !open"
                        aria-label="Language"
                        :aria-expanded="open.toString()"
                        class="h-9 px-2.5 rounded-lg border border-slate-200 dark:border-slate-800 bg-white/80 dark:bg-slate-900/80 hover:bg-slate-100 dark:hover:bg-slate-800 inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
                    >
                        <svg class="h-4 w-4 text-slate-500 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.6 9h16.8M3.6 15h16.8M12 3a14.5 14.5 0 010 18M12 3a14.5 14.5 0 000 18" />
                        </svg>
                        <span>{{ strtoupper($locale) }}</span>
                    </button>

                    <div
                        x-show="open"
                        x-transition
                        style="display: none;"
                        class="absolute ltr:right-0 rtl:left-0 mt-2 w-36 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg py-1.5 z-50"
                    >
                        @php
                            $allLangLabels = ['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'];
                            $allowedLangs = ($currentDoctor && is_array($currentDoctor->locales_allowed) && ! empty($currentDoctor->locales_allowed))
                                ? array_values(array_intersect(array_keys($allLangLabels), $currentDoctor->locales_allowed))
                                : array_keys($allLangLabels);
                        @endphp
                        @foreach ($allowedLangs as $code)
                            @php
                                $nativeName = $allLangLabels[$code];
                                $langHref = $isPublicSeoPage ? $navLangHrefs[$code] : route('locale.switch', $code);
                            @endphp
                            <a
                                href="{{ $langHref }}"
                                class="flex items-center justify-between px-3 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors {{ $locale === $code ? 'font-semibold text-slate-900 dark:text-white' : '' }}"
                            >
                                <span>{{ $nativeName }}</span>
                                @if ($locale === $code)
                                    <span class="w-1.5 h-1.5 rounded-full bg-clinical-sky shrink-0" aria-hidden="true"></span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Theme Toggle -->
                <button id="theme-toggle" type="button" aria-label="{{ __('theme_toggle_label') }}" class="h-9 w-9 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-800 bg-white/80 dark:bg-slate-900/80 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/></svg>
                    <svg class="w-4 h-4 block dark:hidden text-slate-600" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg>
                </button>

                <!-- Subtle Vertical Divider -->
                <span class="hidden sm:block h-5 w-px bg-slate-200 dark:bg-slate-800" aria-hidden="true"></span>

                @guest
                    <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center px-2.5 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white transition-colors whitespace-nowrap">
                        {{ __('auth_login') }}
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-clinical-blue hover:bg-clinical-primary text-white text-sm font-semibold transition-colors shadow-sm whitespace-nowrap">
                        {{ __('auth_register') }}
                    </a>
                @endguest

                @auth
                    <a href="{{ Auth::user()->portalRoute() }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-clinical-blue hover:bg-clinical-primary text-white text-sm font-semibold transition-colors shadow-sm whitespace-nowrap">
                        @if (Auth::user()->isMedicalStaff())
                            {{ __('nav_doctor_space') }}
                        @elseif (Auth::user()->isAssistant())
                            {{ __('nav_assistant_space') }}
                        @else
                            {{ __('nav_portal') }}
                        @endif
                    </a>

                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button
                            type="button"
                            @click="open = !open"
                            class="h-9 inline-flex items-center gap-1.5 px-2.5 rounded-lg border border-slate-200 dark:border-slate-800 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-900 cursor-pointer"
                            :aria-expanded="open.toString()"
                        >
                            <span class="hidden md:inline max-w-[110px] truncate">{{ Auth::user()->name }}</span>
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div
                            x-show="open"
                            x-transition
                            style="display: none;"
                            class="absolute ltr:right-0 rtl:left-0 mt-2 w-56 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-lg py-1.5 z-50 text-sm"
                        >
                            <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                                {{ __('nav_my_cases') }}
                            </a>
                            <a href="{{ route('pricing') }}" class="block px-4 py-2 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                                {{ __('nav_subscription') }}
                            </a>
                            @if (Auth::user()->isMedicalStaff())
                                <a href="{{ route('doctor.cases.index') }}" class="block px-4 py-2 font-semibold text-clinical-primary dark:text-sky-400 hover:bg-slate-50 dark:hover:bg-slate-800">
                                    {{ __('nav_doctor_space') }}
                                </a>
                            @endif
                            @if (Auth::user()->isClinicalStaff())
                                <a href="{{ route('assistant.cases.index') }}" class="block px-4 py-2 font-medium text-clinical-teal hover:bg-slate-50 dark:hover:bg-slate-800">
                                    {{ __('nav_assistant_space') }}
                                </a>
                            @endif
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                                {{ __('nav_profile') }}
                            </a>
                            <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-start px-4 py-2 text-red-600 dark:text-red-400 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">
                                    {{ __('nav_logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endauth

                <!-- Responsive Menu Button (< xl / Zoomed Viewports) -->
                <button
                    type="button"
                    @click="mobileMenu = !mobileMenu"
                    :aria-expanded="mobileMenu.toString()"
                    aria-label="Menu"
                    class="xl:hidden h-9 w-9 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-800 bg-white/80 dark:bg-slate-900/80 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                >
                    <svg x-show="!mobileMenu" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="mobileMenu" style="display: none;" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </nav>

        <!-- Responsive Dropdown Navigation (< xl / Zoomed Viewports) -->
        <div
            x-show="mobileMenu"
            @click.outside="mobileMenu = false"
            x-transition
            style="display: none;"
            class="xl:hidden border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-lg"
        >
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-col gap-1 text-base font-medium">
                <a href="{{ $homeAnchorPrefix }}/#specialties" @click="mobileMenu = false" class="px-3 py-2.5 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-900">{{ __('nav_specialties') }}</a>
                <a href="{{ $homeAnchorPrefix }}/#process" @click="mobileMenu = false" class="px-3 py-2.5 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-900">{{ __('nav_process') }}</a>
                <a href="{{ route('guides.index.' . $locale) }}" class="px-3 py-2.5 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-900">{{ __('nav_guides') }}</a>
                <a href="{{ route('articles.index.' . $locale) }}" class="px-3 py-2.5 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-900">{{ __('nav_articles') }}</a>
                <a href="{{ $homeAnchorPrefix }}/#open-file" @click="mobileMenu = false" class="px-3 py-2.5 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-900">{{ __('nav_open_file') }}</a>
                <a href="{{ $homeAnchorPrefix }}/#faq" @click="mobileMenu = false" class="px-3 py-2.5 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-900">{{ __('nav_faq') }}</a>
                @guest
                    <a href="{{ route('login') }}" class="sm:hidden mt-2 pt-2 border-t border-slate-100 dark:border-slate-800 px-3 py-2.5 rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-900">{{ __('auth_login') }}</a>
                @endguest
            </div>
        </div>
    </header>

    <main class="flex-1">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- FOOTER -->
    <footer class="bg-navy-950 text-slate-300 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-6 py-16">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10">
                <div class="md:col-span-5 space-y-4">
                    <span class="block font-bold text-xl text-white">{{ $layoutDoctorProfile['name'] ?? __('brand_name') }}</span>
                    <p class="text-base text-slate-400 leading-relaxed">{{ __('footer_summary') }}</p>
                    <p class="flex flex-wrap gap-4">
                        <a href="{{ route('guides.index.' . $locale) }}" class="text-sm font-semibold text-sky-400 hover:underline">{{ __('nav_guides') }}</a>
                        <a href="{{ route('articles.index.' . $locale) }}" class="text-sm font-semibold text-sky-400 hover:underline">{{ __('nav_articles') }}</a>
                    </p>
                </div>
                <div class="md:col-span-4 space-y-2 text-base text-slate-400">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-white">{{ __('footer_creds') }}</h3>
                    <p>{{ $layoutDoctorProfile['cred_md_title'] ?? __('cred_md_title') }} — {{ $layoutDoctorProfile['cred_md_detail'] ?? __('cred_md_detail') }}</p>
                    <p>{{ $layoutDoctorProfile['cred_dems_title'] ?? __('cred_dems_title') }} — {{ $layoutDoctorProfile['cred_dems_detail'] ?? __('cred_dems_detail') }}</p>
                </div>
                <div class="md:col-span-3 space-y-2 text-base">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-white">{{ __('footer_contact') }}</h3>
                    @if ($contactEmail)
                        <p><a href="mailto:{{ $contactEmail }}" class="text-sky-400 hover:underline break-all">{{ $contactEmail }}</a></p>
                    @endif
                    @if ($contactWhatsappUrl)
                        <p><a href="{{ $contactWhatsappUrl }}" target="_blank" rel="noopener noreferrer" dir="ltr" class="text-emerald-400 hover:underline">WhatsApp{{ $contactPhone ? ' ('.$contactPhone.')' : '' }}</a></p>
                    @endif
                </div>
            </div>
            <div class="mt-12 pt-8 border-t border-slate-800 flex flex-col sm:flex-row justify-between gap-4 text-sm text-slate-400">
                <p>&copy; {{ date('Y') }} {{ $isDefaultTenant ? __('footer_copy') : ($layoutDoctorProfile['name'] ?? __('brand_name')) }}</p>
                <div class="flex flex-wrap items-center gap-4">
                    <p>{{ __('footer_scope') }}</p>
                    <a href="{{ route('staff.login') }}" class="text-slate-400 hover:text-white underline-offset-4 hover:underline">{{ __('staff_login_link') }}</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        document.getElementById('theme-toggle')?.addEventListener('click', function () {
            var isDark = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('dr_theme', isDark ? 'dark' : 'light'); } catch (e) {}
        });
    </script>
</body>
</html>
