<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    
    @php
        $pageTitle = isset($title) ? $title . ' - SILADATA | Sistem Layanan Dokumen Akreditasi LAM Infokom' : 'SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi & LAM Infokom';
        $pageDesc = $description ?? 'SILADATA (Sistem Layanan Dokumen Akreditasi) adalah platform sistem layanan dokumen akreditasi perguruan tinggi sesuai standar Lembaga Akreditasi Mandiri (LAM Infokom, LAMEMBA, LAM-PTKes, LAMDIK). Memudahkan pengunggahan data, manajemen berkas prodi, dan pemantauan mutu akreditasi.';
        $pageKeywords = $keywords ?? 'SILADATA, Sistem Layanan Dokumen Akreditasi, Sistem Layanan Dokumen Akreditasi berdasarkan LAM Infokom, LAM Infokom, akreditasi perguruan tinggi, akreditasi LAM, dokumen akreditasi prodi, upload data akreditasi, monitoring akreditasi, siladata.my.id, mutu pendidikan tinggi Indonesia';
        $pageUrl = $canonical ?? url()->current();
        $pageImage = $metaImage ?? asset('images/siladata-logo-official.jpg');
        $officialLogoPng = asset('images/siladata-logo-official.png');
    @endphp

    <title>{{ $pageTitle }}</title>
    <link rel="canonical" href="{{ $pageUrl }}">

    @include('partials.favicons')

    <!-- Meta SEO & Keywords -->
    <meta name="description" content="{{ $pageDesc }}">
    <meta name="keywords" content="{{ $pageKeywords }}">
    <meta name="author" content="SILADATA">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="SILADATA">
    <meta property="og:locale" content="id_ID">
    <meta property="og:url" content="{{ $pageUrl }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDesc }}">
    <meta property="og:image" content="{{ $pageImage }}">
    <meta property="og:image:secure_url" content="{{ $pageImage }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1024">
    <meta property="og:image:height" content="1024">
    <meta property="og:image:alt" content="Logo Resmi SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi">

    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDesc }}">
    <meta name="twitter:image" content="{{ $pageImage }}">
    <meta name="twitter:image:alt" content="Logo Resmi SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi">

    <!-- Structured Data / Schema.org (JSON-LD) for Search Engines -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "ImageObject",
          "@id": "{{ url('/') }}/#primarylogo",
          "url": "{{ $officialLogoPng }}",
          "contentUrl": "{{ $officialLogoPng }}",
          "width": 1024,
          "height": 1024,
          "caption": "Logo Resmi SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi"
        },
        {
          "@type": "WebSite",
          "@id": "{{ url('/') }}/#website",
          "url": "{{ url('/') }}",
          "name": "SILADATA",
          "alternateName": [
            "Sistem Layanan Dokumen Akreditasi",
            "Sistem Layanan Dokumen Akreditasi berdasarkan LAM Infokom",
            "SILADATA LAM Infokom"
          ],
          "publisher": {
            "@id": "{{ url('/') }}/#organization"
          },
          "description": "SILADATA adalah Sistem Layanan Dokumen Akreditasi Perguruan Tinggi yang dirancang untuk mengelola dan memantau dokumen akreditasi sesuai standar LAM Infokom dan Lembaga Akreditasi Mandiri lainnya.",
          "inLanguage": "id-ID"
        },
        {
          "@type": "WebPage",
          "@id": "{{ $pageUrl }}/#webpage",
          "url": "{{ $pageUrl }}",
          "name": "{{ $pageTitle }}",
          "isPartOf": {
            "@id": "{{ url('/') }}/#website"
          },
          "about": {
            "@id": "{{ url('/') }}/#organization"
          },
          "primaryImageOfPage": {
            "@id": "{{ url('/') }}/#primarylogo"
          },
          "image": {
            "@id": "{{ url('/') }}/#primarylogo"
          },
          "description": "{{ $pageDesc }}",
          "inLanguage": "id-ID"
        },
        {
          "@type": "Organization",
          "@id": "{{ url('/') }}/#organization",
          "name": "SILADATA - Sistem Layanan Dokumen Akreditasi",
          "url": "{{ url('/') }}",
          "logo": {
            "@id": "{{ url('/') }}/#primarylogo"
          },
          "image": {
            "@id": "{{ url('/') }}/#primarylogo"
          },
          "contactPoint": {
            "@type": "ContactPoint",
            "telephone": "+62881023300457",
            "contactType": "customer service",
            "areaServed": "ID",
            "availableLanguage": "Indonesian"
          }
        },
        {
          "@type": "SoftwareApplication",
          "name": "SILADATA (Sistem Layanan Dokumen Akreditasi)",
          "operatingSystem": "Web Browser",
          "applicationCategory": "EducationalApplication",
          "image": "{{ $officialLogoPng }}",
          "offers": {
            "@type": "Offer",
            "price": "499000",
            "priceCurrency": "IDR"
          },
          "description": "Sistem Layanan Dokumen Akreditasi Perguruan Tinggi terintegrasi untuk pengunggahan, validasi, dan monitoring kelengkapan dokumen akreditasi prodi sesuai LAM Infokom."
        }
      ]
    }
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

    {{-- Shared SILADATA Floating Pill Navbar Styles (Presisi & 100% Identik Baik Sebelum Maupun Sesudah Scroll) --}}
    <style>
        [x-cloak] { display: none !important; }

        .siladata-sticky-wrapper {
            position: fixed;
            top: 24px;
            left: 0;
            right: 0;
            z-index: 1000;
            max-width: 1180px;
            width: 100%;
            margin: 0 auto;
            padding: 0 28px;
            box-sizing: border-box;
            pointer-events: none;
        }

        .siladata-sticky-wrapper .siladata-floating-nav,
        .siladata-sticky-wrapper a,
        .siladata-sticky-wrapper button {
            pointer-events: auto !important;
        }

        .siladata-other-header {
            position: sticky;
            top: 24px;
            z-index: 1000;
            max-width: 1180px;
            width: 100%;
            margin: 0 auto 24px auto;
            padding: 0 28px;
            box-sizing: border-box;
        }

        .siladata-floating-nav {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            background-color: #FFFFFF !important;
            border: 1px solid rgba(201, 193, 177, 0.75);
            border-radius: 9999px;
            padding: 12px 30px;
            box-shadow: 0 10px 30px rgba(27, 38, 50, 0.08);
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
            box-sizing: border-box;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            position: relative;
        }

        .siladata-nav-left {
            display: flex;
            align-items: center;
        }

        .siladata-nav-brand-wrap {
            display: inline-flex;
            align-items: center;
            gap: 16px;
            text-decoration: none !important;
            line-height: 1;
            cursor: pointer !important;
            pointer-events: auto !important;
        }

        .siladata-nav-brand-main {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            line-height: 1;
        }

        .siladata-nav-logo {
            height: 36px;
            width: 36px;
            object-fit: contain;
            display: block;
            flex-shrink: 0;
            transition: transform 0.2s ease;
            pointer-events: none !important;
        }

        .siladata-nav-brand-wrap:hover .siladata-nav-logo {
            transform: scale(1.06);
        }

        .siladata-nav-brand {
            font-size: 23px;
            font-weight: 900;
            letter-spacing: -0.03em;
            color: #141E28 !important;
            text-decoration: none;
            line-height: 1;
        }

        .siladata-nav-divider {
            width: 1px;
            height: 18px;
            background-color: #B8AE9C;
            display: none;
        }

        .siladata-nav-subtitle {
            display: none;
            font-size: 13.5px;
            font-weight: 500;
            color: #223142;
            letter-spacing: -0.01em;
            line-height: 1;
            white-space: nowrap;
        }

        .siladata-nav-right {
            display: flex;
            align-items: center;
            gap: 26px;
        }

        .siladata-nav-link {
            font-size: 14.5px;
            font-weight: 600;
            color: #141E28 !important;
            text-decoration: none;
            transition: color 0.15s ease;
            white-space: nowrap;
            cursor: pointer !important;
            pointer-events: auto !important;
        }

        .siladata-nav-link:hover {
            color: #B34728 !important;
        }

        .siladata-nav-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: #141E28;
            color: #FFFFFF !important;
            font-size: 14px;
            font-weight: 700;
            padding: 9.5px 28px;
            border-radius: 9999px;
            text-decoration: none;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(20, 30, 40, 0.22);
            transition: transform 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
            cursor: pointer !important;
            pointer-events: auto !important;
        }

        .siladata-nav-btn:hover {
            background-color: #B34728;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(179, 71, 40, 0.28);
        }

        /* Safe top offset for public pages without a full-bleed hero banner */
        .siladata-public-page-offset {
            padding-top: 104px !important;
            padding-bottom: 56px !important;
        }

        @media (min-width: 640px) {
            .siladata-floating-nav {
                padding: 13px 34px;
            }
            .siladata-nav-brand {
                font-size: 24px;
            }
            .siladata-public-page-offset {
                padding-top: 128px !important;
                padding-bottom: 72px !important;
            }
        }

        @media (min-width: 820px) {
            .siladata-nav-divider {
                display: block;
            }
            .siladata-nav-subtitle {
                display: inline-block;
            }
        }

        @media (min-width: 1024px) {
            .siladata-public-page-offset {
                padding-top: 136px !important;
                padding-bottom: 80px !important;
            }
        }

        @media (max-width: 767px) {
            .siladata-sticky-wrapper,
            .siladata-other-header {
                top: 14px;
                padding: 0 14px;
            }
            .siladata-floating-nav {
                padding: 10px 18px;
            }
            .siladata-nav-logo {
                height: 28px;
                width: 28px;
            }
            .siladata-nav-brand {
                font-size: 19px;
            }
            .siladata-nav-right {
                gap: 14px;
            }
            .siladata-nav-link {
                font-size: 13.5px;
            }
            .siladata-nav-btn {
                padding: 7.5px 18px;
                font-size: 13px;
            }
        }

        @media (max-width: 390px) {
            .siladata-floating-nav {
                padding: 9px 14px;
            }
            .siladata-nav-brand-main {
                gap: 7px;
            }
            .siladata-nav-logo {
                height: 24px;
                width: 24px;
            }
            .siladata-nav-brand {
                font-size: 16.5px;
            }
            .siladata-nav-right {
                gap: 10px;
            }
            .siladata-nav-link {
                font-size: 12.5px;
            }
            .siladata-nav-btn {
                padding: 6.5px 14px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body class="font-sans text-[#141E28] antialiased" style="background-color: #F7F4EC; margin: 0; padding: 0;">
    {{-- Floating Pill Navbar (Satu-satunya Navbar: Selalu Ada dan Melayang Mengikuti Scroll) --}}
    <header class="siladata-sticky-wrapper">
        <x-siladata-navbar />
    </header>

    <div class="relative min-h-screen flex flex-col" style="background-color: #F7F4EC;">
        <main class="relative flex-grow">
            {{ $slot }}
        </main>

        {{-- Footer Gelap (Abyssal Anchorfish Blue Palette #141E28) --}}
        <footer class="bg-[#141E28] text-slate-300" style="background-color: #141E28;">
            <div class="mx-auto max-w-7xl px-6 py-16">
                <div class="grid gap-12 md:grid-cols-12">
                    {{-- Logo & Deskripsi --}}
                    <div class="md:col-span-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-3">
                                <img src="{{ asset('images/siladata-logo-official.jpg') }}"
                                     alt="Logo Resmi SILADATA - Sistem Layanan Dokumen Akreditasi Perguruan Tinggi"
                                     width="1024"
                                     height="1024"
                                     class="h-11 w-11 shrink-0 rounded-xl object-cover shadow-lg ring-1 ring-white/10" />
                                <div>
                                    <span class="block text-3xl font-black tracking-wider text-white leading-none">SILADATA</span>
                                    <p class="mt-1 text-xs font-bold text-[#F59E0B] tracking-wider uppercase">Sistem Layanan Dokumen Akreditasi</p>
                                </div>
                            </div>
                            <p class="mt-4 max-w-sm text-sm leading-relaxed text-[#D5CCBC]">
                                Platform digital yang membantu perguruan tinggi dalam mengelola, menyimpan, dan mempersiapkan dokumen akreditasi sesuai standar LAM Infokom, LAMEMBA, LAM-PTKes, dan LAMDIK secara efisien dan transparan.
                            </p>
                        </div>

                        {{-- Hubungi Kami --}}
                        <div class="mt-8">
                            <p class="text-xs font-semibold uppercase tracking-wider text-white mb-3">Hubungi Kami</p>
                            <a href="mailto:siladata.official@gmail.com"
                               class="inline-flex items-center gap-3 text-slate-300 hover:text-white transition group">
                                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#F59E0B]/15 text-[#F59E0B] group-hover:bg-[#F59E0B]/25 transition">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-sm font-medium">siladata.official@gmail.com</p>
                                    <p class="text-xs text-[#D5CCBC]">SILADATA Official</p>
                                </div>
                            </a>
                        </div>
                    </div>

                    {{-- Navigasi Grid --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-8 md:col-span-7">
                        {{-- Navigasi --}}
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-white mb-4">Navigasi</h3>
                            <ul class="space-y-2.5 text-sm">
                                <li><a href="{{ route('home') }}" class="text-[#D5CCBC] hover:text-[#F59E0B] transition">Beranda</a></li>
                                <li><a href="{{ route('harga') }}" class="text-[#D5CCBC] hover:text-[#F59E0B] transition">Harga Paket</a></li>
                                <li><a href="{{ route('discussion') }}" class="text-[#D5CCBC] hover:text-[#F59E0B] transition">Diskusi</a></li>
                                <li><a href="{{ route('login') }}" class="text-[#D5CCBC] hover:text-[#F59E0B] transition">Masuk</a></li>
                            </ul>
                        </div>

                        {{-- Fitur Platform --}}
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-white mb-4">Fitur Platform</h3>
                            <ul class="space-y-2.5 text-sm">
                                <li><span class="text-[#D5CCBC]">Dashboard Akreditasi</span></li>
                                <li><span class="text-[#D5CCBC]">Monitoring Progress</span></li>
                                <li><span class="text-[#D5CCBC]">Upload Dokumen</span></li>
                                <li><span class="text-[#D5CCBC]">Cetak Laporan PDF</span></li>
                            </ul>
                        </div>

                        {{-- Legal --}}
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-white mb-4">Legal</h3>
                            <ul class="space-y-2.5 text-sm">
                                <li><a href="#" class="text-[#D5CCBC] hover:text-white transition">Kebijakan Privasi</a></li>
                                <li><a href="#" class="text-[#D5CCBC] hover:text-white transition">Syarat & Ketentuan</a></li>
                                <li><a href="#" class="text-[#D5CCBC] hover:text-white transition">Keamanan Data</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- Bottom Footer --}}
                <div class="mt-12 border-t border-[#223142] pt-8">
                    <div class="flex flex-col items-center justify-between gap-3 text-center md:flex-row">
                        <p class="text-sm text-[#D5CCBC]">
                            © {{ date('Y') }} SILADATA. Hak Cipta D4TI ULBI.
                        </p>
                        <p class="text-xs text-[#D5CCBC]/70">
                            Sistem Layanan Dokumen Akreditasi · LAM Infokom
                        </p>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</body>
</html>

