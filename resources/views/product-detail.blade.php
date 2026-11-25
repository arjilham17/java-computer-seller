@php
    $images = array_values(array_filter($product['images'] ?? [$product['image'] ?? '']));
    $isSoldOut = !empty($product['is_sold_out']);
    $variantCount = count($product['variants']);
    $selectedVIdx = max(0, min($variantCount - 1, (int) request()->query('v', 0)));
    $selectedQty = $isSoldOut ? 1 : max(1, min(50, (int) request()->query('qty', 1)));
    $selectedVariant = $product['variants'][$selectedVIdx] ?? $product['variants'][0];
    $firstVariant = $product['variants'][0];
    $initialSave = max(0, (int) ($selectedVariant['original_price'] ?? 0) - (int) ($selectedVariant['promo_price'] ?? 0));
    $initialTotal = (int) ($selectedVariant['promo_price'] ?? 0) * $selectedQty;
    $specs = array_values(array_filter($product['specs'] ?? []));
    $hasSocialLinks = !empty($catalog['instagram_url']) || !empty($catalog['tiktok_url']) || !empty($catalog['facebook_url']);
    $mapLink = $catalog['map_link'] ?? 'https://maps.app.goo.gl/qmSLZJgEqVFwbqXh8';
    $currentUrl = url()->current();

    $rawMetaImg = $images[0] ?? (!empty($catalog['logo']) ? $catalog['logo'] : '/apple-touch-icon.png');
    $metaImageUrl = str_starts_with($rawMetaImg, 'http') ? $rawMetaImg : url($rawMetaImg);
    $metaDescription = "{$product['name']} ({$product['brand']}) mulai Rp " . number_format((int) $firstVariant['promo_price'], 0, ',', '.') . " di {$catalog['store_name']}. " . implode(', ', array_slice($specs, 0, 3)) . '.';

    $initialOrderText = $isSoldOut
        ? implode("\n", [
            "Halo {$catalog['store_name']}, saya ingin menanyakan ketersediaan / restock produk ini:",
            "- Produk: {$product['name']} ({$product['brand']})",
            "- Varian/Spesifikasi: {$selectedVariant['label']}",
            "- Tautan Produk: {$currentUrl}",
            "",
            "Kapan perkiraan unit ini ready kembali?",
        ])
        : implode("\n", [
            "Halo {$catalog['store_name']}, saya ingin memesan:",
            "- Produk: {$product['name']} ({$product['brand']})",
            "- Varian/Spesifikasi: {$selectedVariant['label']}",
            "- Harga Promo: Rp " . number_format((int) $selectedVariant['promo_price'], 0, ',', '.') . " / unit",
            "- Jumlah: {$selectedQty} unit",
            "- Total Estimasi: Rp " . number_format($initialTotal, 0, ',', '.'),
            "- Tautan Produk: {$currentUrl}",
            "",
            "Apakah stok promo ini masih tersedia?",
        ]);

    $consultUpgradeText = "Halo {$catalog['store_name']}, saya tertarik dengan {$product['name']} ({$product['brand']}) di {$currentUrl} dan ingin konsultasi opsi upgrade atau spesifikasi detailnya.";
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>{{ $product['name'] }} ({{ $product['brand'] }}) | {{ $catalog['store_name'] }}</title>
    <meta name="description" content="{{ $metaDescription }}" />
    <meta property="og:type" content="product" />
    <meta property="og:title" content="{{ $product['name'] }} ({{ $product['brand'] }}) | {{ $catalog['store_name'] }}" />
    <meta property="og:description" content="{{ $metaDescription }}" />
    <meta property="og:image" content="{{ $metaImageUrl }}" />
    <meta property="og:url" content="{{ $currentUrl }}" />
    <meta name="twitter:card" content="summary_large_image" />
    <link rel="icon" type="image/x-icon" href="{{ !empty($catalog['logo']) ? $catalog['logo'] : '/favicon.ico' }}" />
    <link rel="icon" type="image/svg+xml" href="{{ !empty($catalog['logo']) ? $catalog['logo'] : '/favicon.svg' }}" />
    <link rel="apple-touch-icon" href="{{ !empty($catalog['logo']) ? $catalog['logo'] : '/apple-touch-icon.png' }}" />
    <link href="https://fonts.googleapis.com" rel="preconnect" />
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect" />
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@600;700&amp;family=Space+Grotesk:wght@600;700&amp;family=Work+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "wood-ochre-dark": "#B87834",
                        "wood-ochre-light": "#E5AC67",
                        "primary": "#825514",
                        "primary-container": "#d49b55",
                        "on-primary": "#ffffff",
                        "tertiary": "#006e2f",
                        "error": "#ba1a1a",
                        "on-error": "#ffffff",
                        "error-container": "#ffdad6",
                        "on-error-container": "#93000a",
                        "surface": "#fcf9f3",
                        "surface-variant": "#e5e2dc",
                        "surface-container-lowest": "#ffffff",
                        "surface-container-low": "#f6f3ed",
                        "surface-container-high": "#ebe8e2",
                        "surface-container-highest": "#e5e2dc",
                        "on-surface": "#1c1c18",
                        "on-surface-variant": "#504539",
                        "strike-muted": "#5C554F",
                        "slate-charcoal": "#1A1A1A",
                        "canvas-cream": "#F3ECE1",
                        "canvas-border": "#111111",
                        "whatsapp-green": "#22C55E",
                        "whatsapp-green-dark": "#16A34A"
                    },
                    spacing: {
                        "space-xl": "2.5rem",
                        "space-lg": "1.5rem",
                        "space-md": "1rem",
                        "space-sm": "0.5rem",
                        "space-xs": "0.25rem",
                        "margin-mobile": "1rem",
                        "margin": "2rem"
                    },
                    fontFamily: {
                        "label-code": ["JetBrains Mono", "monospace"],
                        "label-spec": ["JetBrains Mono", "monospace"],
                        "headline-lg": ["Space Grotesk", "sans-serif"],
                        "headline-md": ["Space Grotesk", "sans-serif"],
                        "headline-sm": ["Space Grotesk", "sans-serif"],
                        "price-hero": ["Space Grotesk", "sans-serif"],
                        "price-catalog": ["Space Grotesk", "sans-serif"],
                        "body-lg": ["Work Sans", "sans-serif"],
                        "body-md": ["Work Sans", "sans-serif"],
                        "body-sm": ["Work Sans", "sans-serif"]
                    },
                    fontSize: {
                        "label-code": ["12px", { "lineHeight": "16px", "letterSpacing": "0.04em", "fontWeight": "600" }],
                        "label-spec": ["11px", { "lineHeight": "14px", "letterSpacing": "0.06em", "fontWeight": "700" }],
                        "headline-lg": ["32px", { "lineHeight": "38px", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "headline-md": ["24px", { "lineHeight": "30px", "letterSpacing": "-0.01em", "fontWeight": "700" }],
                        "headline-sm": ["20px", { "lineHeight": "26px", "fontWeight": "600" }],
                        "price-hero": ["30px", { "lineHeight": "36px", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "price-catalog": ["20px", { "lineHeight": "24px", "letterSpacing": "-0.01em", "fontWeight": "700" }],
                        "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }],
                        "body-md": ["15px", { "lineHeight": "24px", "fontWeight": "400" }],
                        "body-sm": ["13px", { "lineHeight": "20px", "fontWeight": "500" }]
                    }
                }
            }
        };
    </script>
    <style>
        @layer base {
            html, body {
                margin: 0;
                padding: 0;
                scroll-behavior: smooth;
            }
            body {
                background-color: #fcf9f3;
                color: #1c1c18;
            }
            a { text-decoration: none; }
            a[href], button:not(:disabled), select:not(:disabled), input[type="radio"]:not(:disabled), label[for] {
                cursor: pointer;
            }
            button:disabled, select:disabled, input:disabled {
                cursor: not-allowed;
            }
            a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible {
                outline: 3px solid #111111;
                outline-offset: 2px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            html, body { scroll-behavior: auto; }
            *, *::before, *::after { transition-duration: 0.01ms !important; }
        }
    </style>
</head>

<body class="bg-surface font-body-md text-on-surface antialiased selection:bg-primary-container selection:text-slate-charcoal">

    <a href="#detail-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:px-4 focus:py-2.5 focus:bg-wood-ochre-light focus:text-slate-charcoal focus:border-2 focus:border-canvas-border focus:shadow-[3px_3px_0px_#111111] font-headline-sm font-bold uppercase text-body-sm">
        Lewati ke Detail Produk
    </a>

    <!-- HEADER / NAVBAR -->
    <header class="fixed top-0 left-0 right-0 z-50 bg-canvas-cream border-b-[3px] border-canvas-border shadow-[0_4px_0px_#111111]">
        <div class="min-h-[68px] lg:min-h-[80px] py-2 max-w-[1320px] mx-auto px-margin-mobile lg:px-margin flex items-center justify-between gap-2 sm:gap-space-md">
            <div class="flex items-center gap-space-sm sm:gap-space-md min-w-0">
                @if (!empty($catalog['logo']))
                    <img src="{{ $catalog['logo'] }}" alt="Logo {{ $catalog['store_name'] }}" width="40" height="40"
                        class="h-10 w-10 shrink-0 object-contain border-2 border-canvas-border shadow-[2px_2px_0px_#111111] bg-surface-container-lowest p-0.5" />
                @else
                    <span class="inline-flex items-center justify-center leading-none bg-primary text-on-primary font-headline-sm text-body-sm font-bold border-2 border-canvas-border shadow-[2px_2px_0px_#111111] px-2.5 py-2 shrink-0">JC</span>
                @endif
                <div class="flex flex-col min-w-0">
                    <a class="font-headline-md text-[18px] sm:text-headline-md tracking-tight font-bold text-slate-charcoal hover:text-primary transition-colors uppercase truncate"
                        href="/">{{ $catalog['store_name'] }}</a>
                    <span class="hidden md:inline-block font-label-spec text-label-spec text-on-surface-variant font-bold uppercase tracking-wider">Laptop • PC • Printer • Monitor • Aksesoris</span>
                </div>
            </div>

            <nav class="hidden lg:flex items-center gap-space-md" aria-label="Navigasi utama">
                <a class="px-3 py-2 min-h-[44px] inline-flex items-center bg-surface-container-lowest hover:bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-headline-sm text-body-sm font-bold transition-all uppercase"
                    href="/#katalog">
                    <span class="material-symbols-outlined text-[18px] mr-1.5" aria-hidden="true">arrow_back</span>Kembali ke Katalog
                </a>
                <a class="px-3 py-2 min-h-[44px] inline-flex items-center text-on-surface-variant hover:text-on-surface hover:bg-surface-variant font-headline-sm text-body-sm font-semibold transition-all uppercase"
                    href="/#promo">PROMO</a>
                <a class="px-3 py-2 min-h-[44px] inline-flex items-center text-on-surface-variant hover:text-on-surface hover:bg-surface-variant font-headline-sm text-body-sm font-semibold transition-all uppercase"
                    href="/#tentang-kami">TENTANG KAMI</a>
                <a class="px-3 py-2 min-h-[44px] inline-flex items-center text-on-surface-variant hover:text-on-surface hover:bg-surface-variant font-headline-sm text-body-sm font-semibold transition-all uppercase"
                    href="/#kontak">KONTAK</a>
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                @if(!empty($catalog['instagram_url']))
                    <a href="{{ $catalog['instagram_url'] }}" target="_blank" rel="noopener noreferrer" title="Instagram"
                        aria-label="Instagram {{ $catalog['store_name'] }}"
                        class="w-11 h-11 hidden lg:flex items-center justify-center bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] hover:bg-white hover:translate-x-[-1px] hover:translate-y-[-1px] transition-all">
                        <svg aria-hidden="true" class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.161-2.759 6.161-6.163c0-3.403-2.758-6.162-6.161-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                        </svg>
                    </a>
                @endif
                @if(!empty($catalog['tiktok_url']))
                    <a href="{{ $catalog['tiktok_url'] }}" target="_blank" rel="noopener noreferrer" title="TikTok"
                        aria-label="TikTok {{ $catalog['store_name'] }}"
                        class="w-11 h-11 hidden lg:flex items-center justify-center bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] hover:bg-white hover:translate-x-[-1px] hover:translate-y-[-1px] transition-all">
                        <svg aria-hidden="true" class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                            <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.298-.002.595.042.88.13V9.4a6.33 6.33 0 0 0-1-.08A6.34 6.34 0 0 0 3 15.66a6.34 6.34 0 0 0 10.82 4.49 6.27 6.27 0 0 0 1.94-4.52V8.9a8.18 8.18 0 0 0 4.77 1.52V6.97a4.85 4.85 0 0 1-.94-.28z" />
                        </svg>
                    </a>
                @endif
                @if(!empty($catalog['facebook_url']))
                    <a href="{{ $catalog['facebook_url'] }}" target="_blank" rel="noopener noreferrer" title="Facebook"
                        aria-label="Facebook {{ $catalog['store_name'] }}"
                        class="w-11 h-11 hidden lg:flex items-center justify-center bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] hover:bg-white hover:translate-x-[-1px] hover:translate-y-[-1px] transition-all">
                        <svg aria-hidden="true" class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                        </svg>
                    </a>
                @endif
                <button type="button" id="detail-mobile-menu-btn" aria-expanded="false" aria-controls="detail-mobile-drawer"
                    aria-label="Buka menu navigasi"
                    class="lg:hidden inline-flex items-center justify-center gap-1 min-h-[44px] min-w-[44px] px-3 bg-surface-container-lowest text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-headline-sm text-body-sm font-bold uppercase hover:bg-wood-ochre-light">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
                    <span>Menu</span>
                </button>
                <a class="inline-flex items-center justify-center min-h-[44px] px-3 sm:px-4 py-2 bg-whatsapp-green hover:bg-whatsapp-green-dark text-slate-charcoal font-headline-sm text-body-sm font-bold uppercase border-[2.5px] border-canvas-border shadow-[3px_3px_0px_#111111] hover:translate-x-[-1px] hover:translate-y-[-1px] transition-all tracking-wider"
                    href="https://wa.me/{{ $catalog['whatsapp_number'] }}?text={{ urlencode($consultUpgradeText) }}"
                    rel="noopener noreferrer" target="_blank">
                    <span class="material-symbols-outlined text-[20px] sm:mr-1.5" aria-hidden="true">chat</span><span class="hidden sm:inline">Tanya Admin WA</span><span class="sm:hidden ml-1">WA</span>
                </a>
            </div>
        </div>

        <!-- Mobile Navigation Drawer -->
        <div id="detail-mobile-drawer"
            class="hidden lg:hidden bg-canvas-cream border-t-2 border-canvas-border px-margin-mobile py-4" role="region"
            aria-label="Menu navigasi mobile">
            <nav class="flex flex-col gap-2" aria-label="Tautan cepat mobile">
                <a class="detail-mobile-link min-h-[44px] px-3 py-2 bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-headline-sm text-body-sm font-bold uppercase flex items-center justify-between"
                    href="/#katalog">
                    <span>Kembali ke Katalog</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
                </a>
                <a class="detail-mobile-link min-h-[44px] px-3 py-2 bg-surface-container-lowest text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-headline-sm text-body-sm font-bold uppercase flex items-center justify-between"
                    href="/#promo">
                    <span>Promo Flash Deal</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </a>
                <a class="detail-mobile-link min-h-[44px] px-3 py-2 bg-surface-container-lowest text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-headline-sm text-body-sm font-bold uppercase flex items-center justify-between"
                    href="/#tentang-kami">
                    <span>Keunggulan Toko</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </a>
                <a class="detail-mobile-link min-h-[44px] px-3 py-2 bg-surface-container-lowest text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-headline-sm text-body-sm font-bold uppercase flex items-center justify-between"
                    href="/#kontak">
                    <span>Lokasi Workshop &amp; FAQ</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </a>
            </nav>
            @if ($hasSocialLinks)
                <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-canvas-border">
                    @if(!empty($catalog['instagram_url']))
                        <a href="{{ $catalog['instagram_url'] }}" target="_blank" rel="noopener noreferrer"
                            class="min-h-[44px] px-3 py-2 bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border font-label-code text-label-code font-bold uppercase inline-flex items-center">Instagram</a>
                    @endif
                    @if(!empty($catalog['tiktok_url']))
                        <a href="{{ $catalog['tiktok_url'] }}" target="_blank" rel="noopener noreferrer"
                            class="min-h-[44px] px-3 py-2 bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border font-label-code text-label-code font-bold uppercase inline-flex items-center">TikTok</a>
                    @endif
                    @if(!empty($catalog['facebook_url']))
                        <a href="{{ $catalog['facebook_url'] }}" target="_blank" rel="noopener noreferrer"
                            class="min-h-[44px] px-3 py-2 bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border font-label-code text-label-code font-bold uppercase inline-flex items-center">Facebook</a>
                    @endif
                </div>
            @endif
        </div>
    </header>

    <main id="detail-utama" class="w-full pt-[76px] lg:pt-24 pb-16 bg-surface min-h-[calc(100vh-80px)]">
        <div class="max-w-[1320px] mx-auto px-margin-mobile lg:px-margin w-full">

            <!-- BREADCRUMB NAVIGATION -->
            <nav aria-label="Breadcrumb" class="py-3 flex flex-wrap items-center justify-between gap-2 border-b-[2px] border-canvas-border mb-6 lg:mb-8">
                <ol class="flex flex-wrap items-center gap-1.5 font-label-code text-label-code uppercase font-bold text-on-surface-variant m-0 p-0 list-none">
                    <li><a href="/" class="min-h-[44px] inline-flex items-center hover:text-primary hover:underline px-1">Beranda</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="/#katalog" class="min-h-[44px] inline-flex items-center hover:text-primary hover:underline px-1">{{ $product['category'] }}</a></li>
                    <li aria-hidden="true">/</li>
                    <li class="text-slate-charcoal truncate max-w-[200px] sm:max-w-md py-2" aria-current="page">{{ $product['name'] }}</li>
                </ol>
                <button type="button" id="copy-product-url-btn"
                    class="min-h-[44px] px-3 py-1.5 bg-canvas-cream hover:bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-label-code text-label-code font-bold uppercase inline-flex items-center gap-1.5 transition-colors">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">link</span>
                    <span id="copy-product-url-label">Salin Link Produk</span>
                </button>
            </nav>

            <!-- PRODUCT DETAIL 2-COLUMN SHOWCASE -->
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

                <!-- LEFT COLUMN: PHOTO GALLERY -->
                <div class="lg:col-span-6 flex flex-col gap-4">
                    <div class="bg-canvas-cream p-3 sm:p-4 border-[2.5px] border-canvas-border shadow-[5px_5px_0px_#111111]">
                        <div class="relative w-full aspect-[4/3] bg-white border-[2px] border-canvas-border overflow-hidden flex items-center justify-center">
                            @if (!empty($product['badge']))
                                <span class="absolute top-3 left-3 z-20 px-2.5 py-1 bg-primary text-on-primary font-label-code text-label-code font-bold uppercase border border-canvas-border shadow-[2px_2px_0px_#111111]">
                                    {{ $product['badge'] }}
                                </span>
                            @endif
                            @if ($isSoldOut)
                                <span class="absolute top-3 right-3 z-20 px-2.5 py-1 bg-error text-on-error font-label-code text-label-code font-bold uppercase border border-canvas-border shadow-[2px_2px_0px_#111111]">
                                    SOLD OUT
                                </span>
                            @endif

                            @if (count($images) > 0)
                                <img id="detail-main-img"
                                    src="{{ $images[0] }}"
                                    alt="{{ $product['name'] }} (Foto 1)"
                                    width="800"
                                    height="600"
                                    fetchpriority="high"
                                    class="w-full h-full object-contain p-3 sm:p-4 bg-white" />

                                @if (count($images) > 1)
                                    <button type="button" id="gallery-prev-btn"
                                        aria-label="Foto produk sebelumnya"
                                        class="absolute left-2 top-1/2 -translate-y-1/2 z-20 min-h-[44px] min-w-[44px] inline-flex items-center justify-center bg-slate-charcoal/90 hover:bg-primary text-surface border border-canvas-border transition-colors">
                                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">chevron_left</span>
                                    </button>
                                    <button type="button" id="gallery-next-btn"
                                        aria-label="Foto produk berikutnya"
                                        class="absolute right-2 top-1/2 -translate-y-1/2 z-20 min-h-[44px] min-w-[44px] inline-flex items-center justify-center bg-slate-charcoal/90 hover:bg-primary text-surface border border-canvas-border transition-colors">
                                        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">chevron_right</span>
                                    </button>
                                    <span id="gallery-counter-badge"
                                        class="absolute bottom-3 left-3 z-20 px-2.5 py-1 bg-slate-charcoal text-surface font-label-spec text-label-spec font-bold border border-canvas-border">
                                        Foto 1 / {{ count($images) }}
                                    </span>
                                @endif

                                <button type="button" id="open-detail-lightbox"
                                    aria-label="Perbesar foto {{ $product['name'] }}"
                                    class="absolute bottom-3 right-3 z-20 min-h-[44px] px-3 py-1.5 bg-canvas-cream/95 hover:bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-label-spec text-label-spec font-bold uppercase inline-flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">zoom_in</span>
                                    <span>Perbesar</span>
                                </button>
                            @else
                                <div class="w-full h-full bg-surface-container-low flex flex-col items-center justify-center text-center p-6">
                                    <span class="material-symbols-outlined text-5xl text-primary mb-2" aria-hidden="true">devices</span>
                                    <span class="font-label-code text-label-code font-bold uppercase text-slate-charcoal">{{ $product['brand'] }} • {{ $product['category'] }}</span>
                                    <span class="font-label-spec text-label-spec uppercase text-on-surface-variant mt-1">[FOTO MENYUSUL]</span>
                                </div>
                            @endif
                        </div>

                        @if (count($images) > 1)
                            <div class="grid grid-cols-4 sm:grid-cols-5 gap-2.5 mt-3" role="group" aria-label="Pilih sudut foto produk">
                                @foreach ($images as $idx => $imgUrl)
                                    <button type="button"
                                        class="detail-thumb-btn min-h-[56px] aspect-[4/3] bg-white border-2 {{ $idx === 0 ? 'border-primary shadow-[2px_2px_0px_#111111]' : 'border-canvas-border opacity-75 hover:opacity-100' }} p-1 overflow-hidden transition-all"
                                        data-index="{{ $idx }}"
                                        aria-label="Lihat foto ke-{{ $idx + 1 }}"
                                        aria-pressed="{{ $idx === 0 ? 'true' : 'false' }}">
                                        <img src="{{ $imgUrl }}" alt="Thumbnail {{ $product['name'] }} {{ $idx + 1 }}" width="160" height="120" loading="lazy" class="w-full h-full object-contain" />
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- STORE WORKSHOP SUMMARY BOX -->
                    <div class="bg-surface-container-lowest p-4 border-[2px] border-canvas-border shadow-[3px_3px_0px_#111111] flex flex-col gap-2.5">
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-primary mt-0.5" aria-hidden="true">storefront</span>
                            <div>
                                <div class="font-headline-sm text-body-sm font-bold uppercase text-slate-charcoal">Cek Unit di Toko Fisik / Pengiriman Aman</div>
                                <p class="font-body-sm text-body-sm text-on-surface-variant mb-0">{{ $catalog['address'] }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-canvas-border font-label-code text-label-code text-on-surface-variant">
                            <span>Jam Layanan: {{ $catalog['hours'] }}</span>
                            <a href="{{ $mapLink }}" target="_blank" rel="noopener noreferrer" class="min-h-[44px] inline-flex items-center font-bold text-primary hover:underline uppercase px-1">Buka Google Maps</a>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: PRODUCT SPECS, VARIANT CARDS & WHATSAPP ORDER -->
                <div class="lg:col-span-6 flex flex-col gap-5 bg-surface-container-lowest p-5 sm:p-6 border-[2.5px] border-canvas-border shadow-[5px_5px_0px_#111111]">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b-[2px] border-canvas-border">
                        <span class="font-label-code text-label-code font-bold uppercase text-primary tracking-wider">
                            {{ $product['category'] }} • {{ $product['brand'] }}
                        </span>
                        @if ($isSoldOut)
                            <span class="px-2.5 py-1 bg-error-container text-on-error-container border border-error font-label-spec text-label-spec font-bold uppercase">
                                STOK HABIS (SOLD OUT)
                            </span>
                        @else
                            <span class="px-2.5 py-1 bg-canvas-cream text-tertiary border border-canvas-border font-label-spec text-label-spec font-bold uppercase">
                                UNIT READY STOCK
                            </span>
                        @endif
                    </div>

                    <div>
                        <h1 class="font-headline-lg text-[26px] sm:text-headline-lg font-bold uppercase text-slate-charcoal leading-tight mb-2">
                            {{ $product['name'] }}
                        </h1>
                        <p class="font-body-sm text-body-sm text-on-surface-variant mb-0">
                            Merek resmi <strong class="text-slate-charcoal">{{ $product['brand'] }}</strong>. Pilih varian spesifikasi di bawah untuk melihat harga promo aktual dan memesan langsung melalui WhatsApp admin {{ $catalog['store_name'] }}.
                        </p>
                    </div>

                    @if (!empty($specs))
                        <div class="flex flex-col gap-2">
                            <h2 class="font-label-code text-label-code font-bold uppercase text-slate-charcoal mb-0">Spesifikasi &amp; Kelengkapan Utama:</h2>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 m-0 p-0 list-none">
                                @foreach ($specs as $spec)
                                    <li class="px-3 py-2 bg-canvas-cream border-[1.5px] border-canvas-border flex items-center gap-2 font-body-sm text-body-sm font-semibold text-slate-charcoal">
                                        <span class="material-symbols-outlined text-[18px] text-primary shrink-0" aria-hidden="true">check_circle</span>
                                        <span>{{ $spec }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- INTERACTIVE VARIANT RADIO CARDS -->
                    <fieldset class="flex flex-col gap-2.5 m-0 p-0 border-0">
                        <legend class="font-label-code text-label-code font-bold uppercase text-slate-charcoal mb-2">
                            Pilih Varian Spesifikasi ({{ count($product['variants']) }} Pilihan):
                        </legend>
                        @foreach ($product['variants'] as $vIdx => $variant)
                            @php
                                $vPromo = (int) ($variant['promo_price'] ?? 0);
                                $vOrig = (int) ($variant['original_price'] ?? $vPromo);
                                $vSave = max(0, $vOrig - $vPromo);
                            @endphp
                            <label for="detail-variant-{{ $vIdx }}"
                                class="variant-option-card min-h-[56px] p-3.5 border-[2px] border-canvas-border flex flex-col sm:flex-row sm:items-center justify-between gap-2 transition-all {{ $vIdx === $selectedVIdx ? 'bg-wood-ochre-light shadow-[3px_3px_0px_#111111]' : 'bg-surface-container-low hover:bg-canvas-cream' }}">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <input type="radio"
                                        id="detail-variant-{{ $vIdx }}"
                                        name="detail_variant"
                                        value="{{ $vIdx }}"
                                        data-label="{{ $variant['label'] }}"
                                        data-price="{{ $vPromo }}"
                                        data-original="{{ $vOrig }}"
                                        class="detail-variant-radio w-4 h-4 accent-[#825514] shrink-0"
                                        {{ $vIdx === $selectedVIdx ? 'checked' : '' }} />
                                    <span class="font-body-md text-body-md font-bold text-slate-charcoal">{{ $variant['label'] }}</span>
                                </span>
                                <span class="flex items-center gap-2 sm:shrink-0 pl-6 sm:pl-0">
                                    @if ($vSave > 0)
                                        <span class="font-label-code text-label-code text-[#3B332B] line-through">
                                            Rp {{ number_format($vOrig, 0, ',', '.') }}
                                        </span>
                                    @endif
                                    <span class="font-price-catalog text-price-catalog font-bold text-slate-charcoal">
                                        Rp {{ number_format($vPromo, 0, ',', '.') }}
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>

                    <!-- SELECTED PRICE SUMMARY BOX -->
                    <div class="p-4 bg-canvas-cream border-[2.5px] border-canvas-border shadow-[3px_3px_0px_#111111] flex flex-col gap-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span id="detail-selected-label" class="font-label-code text-label-code font-bold uppercase text-on-surface-variant">
                                Varian: {{ $selectedVariant['label'] }}
                            </span>
                            <span id="detail-save-badge"
                                class="px-2 py-0.5 bg-wood-ochre-light text-slate-charcoal border border-canvas-border font-label-spec text-label-spec font-bold uppercase {{ $initialSave > 0 ? '' : 'hidden' }}">
                                @if ($initialSave > 0) Hemat Rp {{ number_format($initialSave, 0, ',', '.') }} @endif
                            </span>
                        </div>
                        <div id="detail-original-price"
                            class="font-label-code text-label-code text-strike-muted line-through font-semibold {{ $initialSave > 0 ? '' : 'hidden' }}">
                            @if ($initialSave > 0) Harga Normal: Rp {{ number_format($selectedVariant['original_price'], 0, ',', '.') }} @endif
                        </div>
                        <div class="flex items-baseline justify-between gap-2 flex-wrap">
                            <span id="detail-promo-price" class="font-price-hero text-price-hero font-bold text-primary">
                                Rp {{ number_format($selectedVariant['promo_price'], 0, ',', '.') }}
                            </span>
                            <span class="font-label-code text-label-code font-bold uppercase text-on-surface-variant">per unit</span>
                        </div>
                        <div id="detail-total-estimate" class="pt-1.5 border-t border-canvas-border font-headline-sm text-body-md font-bold uppercase text-slate-charcoal {{ $selectedQty > 1 ? '' : 'hidden' }}">
                            @if ($selectedQty > 1) Total Estimasi ({{ $selectedQty }} unit): Rp {{ number_format($initialTotal, 0, ',', '.') }} @endif
                        </div>
                    </div>

                    <!-- QUANTITY STEPPER & PRIMARY WHATSAPP CTA -->
                    <div class="flex flex-col gap-3 pt-1">
                        @if ($isSoldOut)
                            <a id="detail-wa-btn"
                                href="https://wa.me/{{ $catalog['whatsapp_number'] }}?text={{ urlencode($initialOrderText) }}"
                                target="_blank" rel="noopener noreferrer"
                                class="w-full min-h-[48px] px-5 py-3 bg-surface-container-high hover:bg-surface-container-highest text-slate-charcoal font-headline-sm text-body-md font-bold uppercase border-[2.5px] border-canvas-border shadow-[4px_4px_0px_#111111] inline-flex items-center justify-center text-center transition-all">
                                <span class="material-symbols-outlined text-[20px] mr-2" aria-hidden="true">history_toggle_off</span>Sold Out (Tanya Jadwal Restock via WA)
                            </a>
                        @else
                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                                <div class="flex items-center border-[2px] border-canvas-border bg-canvas-cream shadow-[2px_2px_0px_#111111] self-start sm:self-auto">
                                    <button type="button" id="qty-dec-btn" aria-label="Kurangi jumlah unit"
                                        class="min-h-[48px] min-w-[44px] px-3 font-headline-sm text-body-lg font-bold text-slate-charcoal hover:bg-wood-ochre-light border-r-2 border-canvas-border">
                                        -
                                    </button>
                                    <label for="detail-qty-input" class="sr-only">Jumlah unit pesanan</label>
                                    <input id="detail-qty-input" type="number" min="1" max="50" value="{{ $selectedQty }}"
                                        class="min-h-[48px] w-16 text-center bg-surface-container-lowest font-label-code text-body-md font-bold text-slate-charcoal focus:outline-none" />
                                    <button type="button" id="qty-inc-btn" aria-label="Tambah jumlah unit"
                                        class="min-h-[48px] min-w-[44px] px-3 font-headline-sm text-body-lg font-bold text-slate-charcoal hover:bg-wood-ochre-light border-l-2 border-canvas-border">
                                        +
                                    </button>
                                </div>

                                <a id="detail-wa-btn"
                                    href="https://wa.me/{{ $catalog['whatsapp_number'] }}?text={{ urlencode($initialOrderText) }}"
                                    target="_blank" rel="noopener noreferrer"
                                    class="flex-1 min-h-[48px] px-6 py-3 bg-whatsapp-green hover:bg-whatsapp-green-dark text-slate-charcoal font-headline-sm text-body-md font-bold uppercase border-[2.5px] border-canvas-border shadow-[4px_4px_0px_#111111] hover:translate-x-[-1px] hover:translate-y-[-1px] hover:shadow-[5px_5px_0px_#111111] active:translate-x-[2px] active:translate-y-[2px] active:shadow-[1px_1px_0px_#111111] inline-flex items-center justify-center text-center transition-all">
                                    <span class="material-symbols-outlined text-[20px] mr-2" aria-hidden="true">chat</span>Pesan Sekarang via WhatsApp
                                </a>
                            </div>
                        @endif

                        <a href="https://wa.me/{{ $catalog['whatsapp_number'] }}?text={{ urlencode($consultUpgradeText) }}"
                            target="_blank" rel="noopener noreferrer"
                            class="w-full min-h-[44px] px-4 py-2.5 bg-surface-container-lowest hover:bg-canvas-cream text-slate-charcoal font-headline-sm text-body-sm font-bold uppercase border-[2px] border-canvas-border inline-flex items-center justify-center text-center transition-colors">
                            <span class="material-symbols-outlined text-[18px] mr-1.5" aria-hidden="true">support_agent</span>Konsultasi Upgrade RAM / SSD untuk Unit Ini
                        </a>
                    </div>
                </div>
            </section>

            <!-- RELATED PRODUCTS SECTION -->
            @if (!empty($relatedProducts))
                <section class="mt-14 pt-10 border-t-[3px] border-canvas-border">
                    <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
                        <div>
                            <span class="font-label-spec text-label-spec text-primary font-bold uppercase tracking-wider">PILIHAN LAIN DI KATALOG</span>
                            <h2 class="font-headline-md text-headline-md font-bold uppercase text-slate-charcoal mb-0">
                                Perangkat Lainnya untuk Dibandingkan
                            </h2>
                        </div>
                        <a href="/#katalog"
                            class="min-h-[44px] px-4 py-2 bg-canvas-cream hover:bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-headline-sm text-body-sm font-bold uppercase inline-flex items-center">
                            Lihat Semua Katalog
                        </a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        @foreach ($relatedProducts as $rel)
                            @php
                                $relImgs = array_values(array_filter($rel['images'] ?? [$rel['image'] ?? '']));
                                $relMin = min(array_map(static fn ($v) => (int) ($v['promo_price'] ?? 0), $rel['variants']));
                            @endphp
                            <article class="relative bg-surface-container-lowest border-[2.5px] border-canvas-border shadow-[4px_4px_0px_#111111] hover:translate-x-[-2px] hover:translate-y-[-2px] hover:shadow-[6px_6px_0px_#111111] transition-all flex flex-col">
                                <div class="aspect-[4/3] bg-white border-b-[2px] border-canvas-border p-3 flex items-center justify-center relative overflow-hidden">
                                    @if (!empty($rel['is_sold_out']))
                                        <span class="absolute top-2 right-2 px-2 py-0.5 bg-error text-on-error font-label-spec text-label-spec font-bold uppercase border border-canvas-border">SOLD OUT</span>
                                    @endif
                                    @if (!empty($relImgs[0]))
                                        <img src="{{ $relImgs[0] }}" alt="{{ $rel['name'] }}" width="480" height="360" loading="lazy" class="w-full h-full object-contain" />
                                    @else
                                        <span class="font-label-spec text-label-spec uppercase text-on-surface-variant">[FOTO MENYUSUL]</span>
                                    @endif
                                </div>
                                <div class="p-4 flex flex-col gap-2 flex-grow">
                                    <span class="font-label-spec text-label-spec font-bold uppercase text-on-surface-variant">{{ $rel['category'] }} • {{ $rel['brand'] }}</span>
                                    <h3 class="font-headline-sm text-body-lg font-bold uppercase text-slate-charcoal mb-0">
                                        <a href="{{ route('product.show', $rel['id']) }}" class="hover:text-primary after:content-[''] after:absolute after:inset-0">
                                            {{ $rel['name'] }}
                                        </a>
                                    </h3>
                                    <div class="mt-auto pt-2 border-t border-canvas-border flex items-baseline justify-between">
                                        <span class="font-label-code text-label-code text-on-surface-variant uppercase">Mulai</span>
                                        <span class="font-price-catalog text-price-catalog font-bold text-primary">Rp {{ number_format($relMin, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

        </div>
    </main>

    <!-- LIGHTBOX MODAL -->
    @if (count($images) > 0)
        <div id="detail-lightbox" class="hidden fixed inset-0 z-[70] bg-black/85 p-4" role="dialog" aria-modal="true" aria-labelledby="detail-lightbox-title">
            <div id="detail-lightbox-backdrop" class="w-full h-full flex items-center justify-center">
                <div class="w-full max-w-3xl bg-canvas-cream border-[3px] border-canvas-border shadow-[6px_6px_0px_#E5AC67] flex flex-col">
                    <div class="flex items-center justify-between gap-3 px-4 py-3 bg-surface-container-lowest border-b-[2px] border-canvas-border">
                        <div class="min-w-0">
                            <h2 id="detail-lightbox-title" class="font-headline-sm text-body-md font-bold uppercase text-slate-charcoal mb-0 truncate">
                                {{ $product['name'] }}
                            </h2>
                            <span id="detail-lightbox-counter" class="font-label-code text-label-code text-on-surface-variant">1 / {{ count($images) }}</span>
                        </div>
                        <button type="button" id="detail-lightbox-close" aria-label="Tutup pratinjau foto"
                            class="min-h-[44px] px-3 py-1.5 bg-surface-container-high hover:bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border font-headline-sm text-body-sm font-bold uppercase">
                            Tutup
                        </button>
                    </div>
                    <div class="bg-white p-3 flex items-center justify-center min-h-[300px] sm:min-h-[420px]">
                        <img id="detail-lightbox-img" src="{{ $images[0] }}" alt="{{ $product['name'] }}" width="960" height="720" class="max-h-[70vh] w-auto max-w-full object-contain" />
                    </div>
                    @if (count($images) > 1)
                        <div class="px-4 py-3 bg-canvas-cream border-t-[2px] border-canvas-border flex items-center justify-between gap-2">
                            <button type="button" id="detail-lightbox-prev"
                                class="min-h-[44px] px-4 py-2 bg-surface-container-lowest hover:bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border font-headline-sm text-body-sm font-bold uppercase">
                                Sebelumnya
                            </button>
                            <button type="button" id="detail-lightbox-next"
                                class="min-h-[44px] px-4 py-2 bg-surface-container-lowest hover:bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border font-headline-sm text-body-sm font-bold uppercase">
                                Berikutnya
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- STICKY MOBILE BOTTOM ORDER BAR -->
    <div id="mobile-sticky-order-bar"
        class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-canvas-cream border-t-[3px] border-canvas-border shadow-[0_-4px_0px_#111111] px-margin-mobile py-2.5">
        <div class="max-w-[1320px] mx-auto flex items-center justify-between gap-3">
            <div class="min-w-0 flex flex-col">
                <span id="sticky-variant-label" class="font-label-spec text-label-spec font-bold uppercase text-on-surface-variant truncate">
                    {{ $selectedVariant['label'] }}
                </span>
                <span id="sticky-promo-price" class="font-price-catalog text-price-catalog font-bold text-primary leading-tight">
                    Rp {{ number_format($selectedQty > 1 ? $initialTotal : (int) $selectedVariant['promo_price'], 0, ',', '.') }}
                </span>
            </div>
            <a id="sticky-wa-btn"
                href="https://wa.me/{{ $catalog['whatsapp_number'] }}?text={{ urlencode($initialOrderText) }}"
                target="_blank" rel="noopener noreferrer"
                class="shrink-0 min-h-[44px] px-4 py-2 {{ $isSoldOut ? 'bg-surface-container-high hover:bg-surface-container-highest' : 'bg-whatsapp-green hover:bg-whatsapp-green-dark' }} text-slate-charcoal font-headline-sm text-body-sm font-bold uppercase border-2 border-canvas-border shadow-[2px_2px_0px_#111111] inline-flex items-center justify-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $isSoldOut ? 'history_toggle_off' : 'chat' }}</span>
                <span>{{ $isSoldOut ? 'Tanya Restock' : 'Pesan WA' }}</span>
            </a>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="w-full bg-canvas-cream border-t-[3px] border-canvas-border pb-24 lg:pb-0">
        <div class="max-w-[1320px] mx-auto px-margin-mobile lg:px-margin py-8 flex flex-col sm:flex-row items-center justify-between gap-4 font-label-code text-label-code text-on-surface-variant">
            <p class="mb-0">© {{ date('Y') }} {{ strtoupper($catalog['store_name']) }}. {{ $catalog['address'] }}</p>
            <div class="flex flex-wrap items-center justify-center gap-3 sm:gap-4">
                <a href="/" class="min-h-[44px] inline-flex items-center font-bold uppercase text-slate-charcoal hover:text-primary px-1">Beranda Katalog</a>
                @if (!empty($catalog['instagram_url']))
                    <a href="{{ $catalog['instagram_url'] }}" target="_blank" rel="noopener noreferrer" class="min-h-[44px] inline-flex items-center font-bold uppercase text-slate-charcoal hover:text-primary px-1">Instagram</a>
                @endif
                @if (!empty($catalog['tiktok_url']))
                    <a href="{{ $catalog['tiktok_url'] }}" target="_blank" rel="noopener noreferrer" class="min-h-[44px] inline-flex items-center font-bold uppercase text-slate-charcoal hover:text-primary px-1">TikTok</a>
                @endif
                @if (!empty($catalog['facebook_url']))
                    <a href="{{ $catalog['facebook_url'] }}" target="_blank" rel="noopener noreferrer" class="min-h-[44px] inline-flex items-center font-bold uppercase text-slate-charcoal hover:text-primary px-1">Facebook</a>
                @endif
                <a href="/admin" class="min-h-[44px] inline-flex items-center font-bold uppercase text-primary hover:underline px-1">Panel Admin</a>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const WA_PHONE = @json($catalog['whatsapp_number']);
            const STORE_NAME = @json($catalog['store_name']);
            const PRODUCT_NAME = @json($product['name']);
            const PRODUCT_BRAND = @json($product['brand']);
            const IS_SOLD_OUT = @json($isSoldOut);
            const IMAGES = @json($images);
            const PAGE_URL = window.location.origin + window.location.pathname;

            function formatRupiah(num) {
                return 'Rp ' + Math.round(Number(num) || 0).toLocaleString('id-ID');
            }

            // Mobile Navigation Drawer
            const mobileMenuBtn = document.getElementById('detail-mobile-menu-btn');
            const mobileDrawer = document.getElementById('detail-mobile-drawer');
            function setDetailMobileMenu(open) {
                if (!mobileMenuBtn || !mobileDrawer) return;
                mobileDrawer.classList.toggle('hidden', !open);
                mobileMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            mobileMenuBtn?.addEventListener('click', () => {
                const isOpen = mobileMenuBtn.getAttribute('aria-expanded') === 'true';
                setDetailMobileMenu(!isOpen);
            });
            document.querySelectorAll('.detail-mobile-link').forEach((link) => {
                link.addEventListener('click', () => setDetailMobileMenu(false));
            });

            // Copy Product URL button
            const copyBtn = document.getElementById('copy-product-url-btn');
            const copyLabel = document.getElementById('copy-product-url-label');
            copyBtn?.addEventListener('click', async () => {
                try {
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        await navigator.clipboard.writeText(PAGE_URL);
                    } else {
                        const tmp = document.createElement('input');
                        tmp.value = PAGE_URL;
                        document.body.appendChild(tmp);
                        tmp.select();
                        document.execCommand('copy');
                        document.body.removeChild(tmp);
                    }
                    if (copyLabel) copyLabel.textContent = 'Link Tersalin!';
                    setTimeout(() => {
                        if (copyLabel) copyLabel.textContent = 'Salin Link Produk';
                    }, 2200);
                } catch (e) {}
            });

            // Interactive Photo Gallery & Lightbox
            let activeImgIdx = 0;
            const mainImg = document.getElementById('detail-main-img');
            const counterBadge = document.getElementById('gallery-counter-badge');
            const thumbBtns = Array.from(document.querySelectorAll('.detail-thumb-btn'));
            const lightbox = document.getElementById('detail-lightbox');
            const lightboxBackdrop = document.getElementById('detail-lightbox-backdrop');
            const lightboxImg = document.getElementById('detail-lightbox-img');
            const lightboxCounter = document.getElementById('detail-lightbox-counter');
            const lightboxClose = document.getElementById('detail-lightbox-close');
            const openLightboxBtn = document.getElementById('open-detail-lightbox');
            let lastFocusedEl = null;

            function setGallerySlide(nextIdx) {
                if (!IMAGES.length) return;
                activeImgIdx = (nextIdx + IMAGES.length) % IMAGES.length;
                if (mainImg) {
                    mainImg.src = IMAGES[activeImgIdx];
                    mainImg.alt = `${PRODUCT_NAME} (Foto ${activeImgIdx + 1})`;
                }
                if (counterBadge) {
                    counterBadge.textContent = `Foto ${activeImgIdx + 1} / ${IMAGES.length}`;
                }
                thumbBtns.forEach((btn, i) => {
                    const active = i === activeImgIdx;
                    btn.classList.toggle('border-primary', active);
                    btn.classList.toggle('shadow-[2px_2px_0px_#111111]', active);
                    btn.classList.toggle('border-canvas-border', !active);
                    btn.classList.toggle('opacity-75', !active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                if (lightboxImg) {
                    lightboxImg.src = IMAGES[activeImgIdx];
                    lightboxImg.alt = `${PRODUCT_NAME} (${activeImgIdx + 1}/${IMAGES.length})`;
                }
                if (lightboxCounter) {
                    lightboxCounter.textContent = `${activeImgIdx + 1} / ${IMAGES.length}`;
                }
            }

            thumbBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const idx = parseInt(btn.getAttribute('data-index') || '0', 10) || 0;
                    setGallerySlide(idx);
                });
            });
            document.getElementById('gallery-prev-btn')?.addEventListener('click', () => setGallerySlide(activeImgIdx - 1));
            document.getElementById('gallery-next-btn')?.addEventListener('click', () => setGallerySlide(activeImgIdx + 1));

            function closeLightbox() {
                if (!lightbox || lightbox.classList.contains('hidden')) return;
                lightbox.classList.add('hidden');
                document.body.style.overflow = '';
                if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') {
                    lastFocusedEl.focus();
                }
            }

            openLightboxBtn?.addEventListener('click', () => {
                if (!lightbox || !IMAGES.length) return;
                lastFocusedEl = openLightboxBtn;
                setGallerySlide(activeImgIdx);
                lightbox.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                lightboxClose?.focus();
            });
            lightboxClose?.addEventListener('click', closeLightbox);
            lightbox?.addEventListener('click', (ev) => {
                if (ev.target === lightbox || ev.target === lightboxBackdrop) closeLightbox();
            });
            document.getElementById('detail-lightbox-prev')?.addEventListener('click', () => setGallerySlide(activeImgIdx - 1));
            document.getElementById('detail-lightbox-next')?.addEventListener('click', () => setGallerySlide(activeImgIdx + 1));

            document.addEventListener('keydown', (ev) => {
                if (ev.key === 'Escape' && mobileDrawer && !mobileDrawer.classList.contains('hidden')) {
                    setDetailMobileMenu(false);
                    mobileMenuBtn?.focus();
                }
                const isOpen = lightbox && !lightbox.classList.contains('hidden');
                if (!isOpen) return;
                if (ev.key === 'Escape') closeLightbox();
                if (ev.key === 'ArrowLeft') { ev.preventDefault(); setGallerySlide(activeImgIdx - 1); }
                if (ev.key === 'ArrowRight') { ev.preventDefault(); setGallerySlide(activeImgIdx + 1); }
            });

            // Interactive Variant Cards, Quantity Stepper & WhatsApp Builder
            const radios = Array.from(document.querySelectorAll('.detail-variant-radio'));
            const cards = Array.from(document.querySelectorAll('.variant-option-card'));
            const qtyInput = document.getElementById('detail-qty-input');
            const selectedLabelEl = document.getElementById('detail-selected-label');
            const saveBadgeEl = document.getElementById('detail-save-badge');
            const origPriceEl = document.getElementById('detail-original-price');
            const promoPriceEl = document.getElementById('detail-promo-price');
            const totalEstEl = document.getElementById('detail-total-estimate');
            const waBtn = document.getElementById('detail-wa-btn');
            const stickyLabelEl = document.getElementById('sticky-variant-label');
            const stickyPriceEl = document.getElementById('sticky-promo-price');
            const stickyWaBtn = document.getElementById('sticky-wa-btn');

            function syncDetailPricing() {
                const checked = radios.find((r) => r.checked) || radios[0];
                if (!checked) return;

                cards.forEach((card, idx) => {
                    const isSelected = radios[idx] === checked;
                    card.classList.toggle('bg-wood-ochre-light', isSelected);
                    card.classList.toggle('shadow-[3px_3px_0px_#111111]', isSelected);
                    card.classList.toggle('bg-surface-container-low', !isSelected);
                });

                const label = checked.getAttribute('data-label') || '';
                const promo = parseInt(checked.getAttribute('data-price') || '0', 10) || 0;
                const orig = parseInt(checked.getAttribute('data-original') || '0', 10) || promo;
                const save = Math.max(0, orig - promo);
                const qty = qtyInput ? Math.min(50, Math.max(1, parseInt(qtyInput.value || '1', 10) || 1)) : 1;
                if (qtyInput && qtyInput.value !== '' && parseInt(qtyInput.value, 10) !== qty) {
                    qtyInput.value = String(qty);
                }
                const total = promo * qty;

                if (selectedLabelEl) selectedLabelEl.textContent = `Varian: ${label}`;
                if (saveBadgeEl) {
                    saveBadgeEl.textContent = `Hemat ${formatRupiah(save)}`;
                    saveBadgeEl.classList.toggle('hidden', save <= 0);
                }
                if (origPriceEl) {
                    origPriceEl.textContent = `Harga Normal: ${formatRupiah(orig)}`;
                    origPriceEl.classList.toggle('hidden', save <= 0);
                }
                if (promoPriceEl) {
                    promoPriceEl.textContent = formatRupiah(promo);
                }
                if (totalEstEl) {
                    if (qty > 1) {
                        totalEstEl.textContent = `Total Estimasi (${qty} unit): ${formatRupiah(total)}`;
                        totalEstEl.classList.remove('hidden');
                    } else {
                        totalEstEl.classList.add('hidden');
                    }
                }
                if (stickyLabelEl) {
                    stickyLabelEl.textContent = qty > 1 ? `${label} (${qty} unit)` : label;
                }
                if (stickyPriceEl) {
                    stickyPriceEl.textContent = formatRupiah(qty > 1 ? total : promo);
                }

                const text = IS_SOLD_OUT
                    ? [
                        `Halo ${STORE_NAME}, saya ingin menanyakan ketersediaan / restock produk ini:`,
                        `- Produk: ${PRODUCT_NAME} (${PRODUCT_BRAND})`,
                        `- Varian/Spesifikasi: ${label}`,
                        `- Tautan Produk: ${PAGE_URL}`,
                        ``,
                        `Kapan perkiraan unit ini ready kembali?`,
                    ].join('\n')
                    : [
                        `Halo ${STORE_NAME}, saya ingin memesan:`,
                        `- Produk: ${PRODUCT_NAME} (${PRODUCT_BRAND})`,
                        `- Varian/Spesifikasi: ${label}`,
                        `- Harga Promo: ${formatRupiah(promo)} / unit`,
                        `- Jumlah: ${qty} unit`,
                        `- Total Estimasi: ${formatRupiah(total)}`,
                        `- Tautan Produk: ${PAGE_URL}`,
                        ``,
                        `Apakah stok promo ini masih tersedia?`,
                    ].join('\n');
                const waHref = `https://wa.me/${WA_PHONE}?text=${encodeURIComponent(text)}`;
                if (waBtn) waBtn.setAttribute('href', waHref);
                if (stickyWaBtn) stickyWaBtn.setAttribute('href', waHref);
            }

            radios.forEach((r) => r.addEventListener('change', syncDetailPricing));
            qtyInput?.addEventListener('input', syncDetailPricing);
            qtyInput?.addEventListener('change', syncDetailPricing);
            document.getElementById('qty-dec-btn')?.addEventListener('click', () => {
                if (!qtyInput) return;
                qtyInput.value = String(Math.max(1, (parseInt(qtyInput.value || '1', 10) || 1) - 1));
                syncDetailPricing();
            });
            document.getElementById('qty-inc-btn')?.addEventListener('click', () => {
                if (!qtyInput) return;
                qtyInput.value = String(Math.min(50, (parseInt(qtyInput.value || '1', 10) || 1) + 1));
                syncDetailPricing();
            });
            syncDetailPricing();
        })();
    </script>
</body>

</html>
