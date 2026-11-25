@php
    $defaultCatalog = config('catalog');
    $catalogPath = storage_path('app/catalog.json');
    $catalog = $defaultCatalog;
    if (is_file($catalogPath)) {
        $decoded = json_decode((string) file_get_contents($catalogPath), true);
        if (is_array($decoded) && !empty($decoded['store_name'])) {
            $catalog = array_merge($defaultCatalog, $decoded);
        }
    }

    $storeName = $catalog['store_name'] ?? 'Java Computer Seller';
    $waNumber = $catalog['whatsapp_number'] ?? '6281234567890';
    $address = $catalog['address'] ?? '';
    $waAskText = "Halo {$storeName}, saya membuka tautan produk yang sudah tidak ditemukan. Boleh minta info katalog stok ready terbaru?";

    $readyProducts = array_slice(
        array_values(array_filter(
            $catalog['products'] ?? [],
            static fn (array $p): bool => empty($p['is_sold_out']) && !empty($p['variants'])
        )),
        0,
        3
    );
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Halaman Tidak Ditemukan (404) | {{ $storeName }}</title>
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
                        "wood-ochre-light": "#E5AC67",
                        "primary": "#825514",
                        "primary-container": "#d49b55",
                        "on-primary": "#ffffff",
                        "surface": "#fcf9f3",
                        "surface-container-lowest": "#ffffff",
                        "surface-container-low": "#f6f3ed",
                        "on-surface": "#1c1c18",
                        "on-surface-variant": "#504539",
                        "slate-charcoal": "#1A1A1A",
                        "canvas-cream": "#F3ECE1",
                        "canvas-border": "#111111",
                        "whatsapp-green": "#22C55E",
                        "whatsapp-green-dark": "#16A34A"
                    },
                    fontFamily: {
                        "label-code": ["JetBrains Mono", "monospace"],
                        "label-spec": ["JetBrains Mono", "monospace"],
                        "headline-lg": ["Space Grotesk", "sans-serif"],
                        "headline-md": ["Space Grotesk", "sans-serif"],
                        "headline-sm": ["Space Grotesk", "sans-serif"],
                        "price-catalog": ["Space Grotesk", "sans-serif"],
                        "body-md": ["Work Sans", "sans-serif"],
                        "body-sm": ["Work Sans", "sans-serif"]
                    }
                }
            }
        };
    </script>
    <style>
        html, body { margin: 0; padding: 0; background-color: #fcf9f3; color: #1c1c18; }
        a { text-decoration: none; }
        a[href], button:not(:disabled) { cursor: pointer; }
        a:focus-visible, button:focus-visible { outline: 3px solid #111111; outline-offset: 2px; }
    </style>
</head>

<body class="bg-surface font-body-md text-on-surface antialiased min-h-screen flex flex-col">

    <header class="w-full bg-canvas-cream border-b-[3px] border-canvas-border shadow-[0_4px_0px_#111111]">
        <div class="min-h-[68px] lg:min-h-[80px] py-2 max-w-[1320px] mx-auto px-4 lg:px-8 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                @if (!empty($catalog['logo']))
                    <img src="{{ $catalog['logo'] }}" alt="Logo {{ $storeName }}" width="40" height="40"
                        class="h-10 w-10 shrink-0 object-contain border-2 border-canvas-border shadow-[2px_2px_0px_#111111] bg-surface-container-lowest p-0.5" />
                @else
                    <span class="inline-flex items-center justify-center bg-primary text-on-primary font-headline-sm text-sm font-bold border-2 border-canvas-border shadow-[2px_2px_0px_#111111] px-2.5 py-1.5 shrink-0">JC</span>
                @endif
                <a href="/" class="font-headline-md text-lg sm:text-2xl font-bold uppercase text-slate-charcoal hover:text-primary truncate">
                    {{ $storeName }}
                </a>
            </div>
            <a href="/#katalog"
                class="min-h-[44px] px-3.5 py-2 bg-surface-container-lowest hover:bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-headline-sm text-xs sm:text-sm font-bold uppercase inline-flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">inventory_2</span>
                <span>Katalog</span>
            </a>
        </div>
    </header>

    <main class="flex-grow max-w-[1320px] mx-auto px-4 lg:px-8 py-12 lg:py-16 w-full">
        <div class="max-w-2xl mx-auto bg-surface-container-lowest p-6 sm:p-8 border-[3px] border-canvas-border shadow-[6px_6px_0px_#111111] flex flex-col gap-4">
            <div class="inline-flex items-center gap-2 self-start px-3 py-1 bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border font-label-code text-xs font-bold uppercase">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search_off</span>
                <span>KODE 404 • UNIT ATAU HALAMAN TIDAK DITEMUKAN</span>
            </div>

            <h1 class="font-headline-lg text-2xl sm:text-4xl font-bold uppercase text-slate-charcoal leading-tight m-0">
                Halaman atau Produk Tidak Ditemukan
            </h1>

            <p class="font-body-md text-sm sm:text-base text-on-surface-variant m-0 leading-relaxed">
                Tautan yang Anda buka mungkin sudah diperbarui, salah ketik, atau unit promosinya sudah terjual habis di workshop {{ $storeName }}. Silakan cek daftar perangkat ready stock terbaru atau tanyakan langsung ke teknisi kami via WhatsApp.
            </p>

            <div class="flex flex-col sm:flex-row flex-wrap gap-3 pt-2">
                <a href="/#katalog"
                    class="flex-1 min-h-[48px] px-5 py-3 bg-primary-container hover:bg-wood-ochre-light text-slate-charcoal font-headline-sm text-sm font-bold uppercase border-[2.5px] border-canvas-border shadow-[4px_4px_0px_#111111] inline-flex items-center justify-center text-center transition-all">
                    <span class="material-symbols-outlined text-[20px] mr-2" aria-hidden="true">arrow_back</span>Lihat Katalog Ready Stock
                </a>
                <a href="https://wa.me/{{ $waNumber }}?text={{ urlencode($waAskText) }}"
                    target="_blank" rel="noopener noreferrer"
                    class="flex-1 min-h-[48px] px-5 py-3 bg-whatsapp-green hover:bg-whatsapp-green-dark text-slate-charcoal font-headline-sm text-sm font-bold uppercase border-[2.5px] border-canvas-border shadow-[4px_4px_0px_#111111] inline-flex items-center justify-center text-center transition-all">
                    <span class="material-symbols-outlined text-[20px] mr-2" aria-hidden="true">chat</span>Tanya Stok ke Admin WhatsApp
                </a>
            </div>
        </div>

        @if (!empty($readyProducts))
            <section class="mt-12 pt-10 border-t-[3px] border-canvas-border">
                <div class="flex flex-wrap items-end justify-between gap-2 mb-6">
                    <div>
                        <span class="font-label-spec text-xs font-bold uppercase text-primary tracking-wider">STOK SIAP PAKAI</span>
                        <h2 class="font-headline-md text-xl sm:text-2xl font-bold uppercase text-slate-charcoal m-0">
                            Pilihan Unit Ready Stock Saat Ini
                        </h2>
                    </div>
                    <a href="/#katalog" class="min-h-[44px] px-4 py-2 bg-canvas-cream hover:bg-wood-ochre-light text-slate-charcoal border-2 border-canvas-border shadow-[2px_2px_0px_#111111] font-headline-sm text-xs font-bold uppercase inline-flex items-center">
                        Buka Semua Katalog
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($readyProducts as $rp)
                        @php
                            $rpImgs = array_values(array_filter($rp['images'] ?? [$rp['image'] ?? '']));
                            $rpMin = min(array_map(static fn ($v) => (int) ($v['promo_price'] ?? 0), $rp['variants']));
                        @endphp
                        <article class="relative bg-surface-container-lowest border-[2.5px] border-canvas-border shadow-[4px_4px_0px_#111111] hover:translate-x-[-2px] hover:translate-y-[-2px] hover:shadow-[6px_6px_0px_#111111] transition-all flex flex-col">
                            <div class="aspect-[4/3] bg-white border-b-[2px] border-canvas-border p-3 flex items-center justify-center overflow-hidden">
                                @if (!empty($rpImgs[0]))
                                    <img src="{{ $rpImgs[0] }}" alt="{{ $rp['name'] }}" width="480" height="360" loading="lazy" class="w-full h-full object-contain" />
                                @else
                                    <span class="font-label-spec text-xs uppercase text-on-surface-variant">[FOTO MENYUSUL]</span>
                                @endif
                            </div>
                            <div class="p-4 flex flex-col gap-2 flex-grow">
                                <span class="font-label-spec text-xs font-bold uppercase text-on-surface-variant">{{ $rp['category'] }} • {{ $rp['brand'] }}</span>
                                <h3 class="font-headline-sm text-base font-bold uppercase text-slate-charcoal m-0">
                                    <a href="{{ route('product.show', $rp['id']) }}" class="hover:text-primary after:content-[''] after:absolute after:inset-0">
                                        {{ $rp['name'] }}
                                    </a>
                                </h3>
                                <div class="mt-auto pt-2 border-t border-canvas-border flex items-baseline justify-between">
                                    <span class="font-label-code text-xs text-on-surface-variant uppercase">Mulai</span>
                                    <span class="font-price-catalog text-lg font-bold text-primary">Rp {{ number_format($rpMin, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <footer class="w-full bg-canvas-cream border-t-[3px] border-canvas-border">
        <div class="max-w-[1320px] mx-auto px-4 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 font-label-code text-xs text-on-surface-variant">
            <p class="m-0">© {{ date('Y') }} {{ strtoupper($storeName) }}{{ $address !== '' ? '. ' . $address : '' }}</p>
            <a href="/" class="min-h-[44px] inline-flex items-center font-bold uppercase text-slate-charcoal hover:text-primary">Kembali ke Beranda</a>
        </div>
    </footer>

</body>

</html>
