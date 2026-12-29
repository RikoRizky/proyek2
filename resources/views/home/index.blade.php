@php
    /** @var array<string, mixed> $progress */
    $summary = $progress['summary'] ?? [];
    $units = $progress['units'] ?? [];
@endphp

<x-public-layout title="Sistem Dokumen Akreditasi Perguruan Tinggi">

    {{-- Pure CSS untuk Hero & Navbar agar 100% presisi, simetris, dan berada di tengah sempurna --}}
    <style>
        .siladata-hero-section {
            position: relative;
            overflow: hidden;
            background: linear-gradient(180deg, #FBF9F4 0%, #F4EFE6 100%);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            box-sizing: border-box;
        }

        .siladata-hero-container {
            position: relative;
            z-index: 10;
            max-width: 1220px;
            width: 100%;
            margin: 0 auto;
            padding: 86px 32px 0 32px;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            box-sizing: border-box;
        }

        /* 2-Column Hero Grid (Balanced horizontally & vertically, Right anchored flush to bottom bar) */
        .siladata-hero-row {
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            gap: 44px;
            width: 100%;
            margin: auto 0 0 0;
            padding: 16px 0 0 0;
            box-sizing: border-box;
        }

        .siladata-hero-col-left {
            flex: 0 1 560px;
            max-width: 560px;
            padding-bottom: 132px;
            position: relative;
            z-index: 20;
        }

        .siladata-hero-col-right {
            flex: 0 1 550px;
            max-width: 550px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            align-self: flex-end;
            position: relative;
            z-index: 10;
        }

        /* Pill Badge */
        .siladata-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 9999px;
            border: 1.5px solid #B34728;
            background-color: #FFFFFF;
            padding: 6px 18px;
            font-size: 13px;
            font-weight: 800;
            color: #B34728;
            margin-bottom: 20px;
            letter-spacing: -0.01em;
            box-shadow: 0 4px 14px rgba(179, 71, 40, 0.12);
        }

        .siladata-badge-glow {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background-color: #F59E0B;
            box-shadow: 0 0 10px #F59E0B;
            flex-shrink: 0;
        }

        /* Headline */
        .siladata-h1 {
            font-size: clamp(42px, 4.2vw, 58px);
            font-weight: 900;
            line-height: 1.12;
            letter-spacing: -0.03em;
            color: #141E28;
            margin: 0;
        }

        .siladata-h1-accent {
            display: block;
            margin-top: 6px;
            color: #B34728;
        }

        /* Description */
        .siladata-desc {
            margin-top: 22px;
            font-size: 17.5px;
            line-height: 1.65;
            color: #223142;
            font-weight: 450;
            max-width: 560px;
        }

        /* CTA Buttons */
        .siladata-cta-group {
            margin-top: 30px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 16px;
        }

        .siladata-btn-dark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 9999px;
            background-color: #141E28;
            color: #FFFFFF !important;
            font-size: 16px;
            font-weight: 700;
            padding: 14px 36px;
            box-shadow: 0 8px 22px rgba(20, 30, 40, 0.22);
            text-decoration: none;
            transition: transform 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .siladata-btn-dark:hover {
            background-color: #223142;
            transform: translateY(-1px);
            box-shadow: 0 12px 28px rgba(20, 30, 40, 0.28);
        }

        .siladata-btn-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border-radius: 9999px;
            border: 2px solid #B34728;
            background-color: #FFFFFF;
            color: #B34728 !important;
            font-size: 16px;
            font-weight: 700;
            padding: 12px 30px;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(179, 71, 40, 0.10);
            transition: transform 0.15s ease, background-color 0.15s ease;
        }

        .siladata-btn-outline:hover {
            background-color: rgba(179, 71, 40, 0.08);
            transform: translateY(-1px);
        }

        /* Micro Trust Highlights */
        .siladata-trust-row {
            margin-top: 26px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
            padding-top: 14px;
            border-top: 1px solid rgba(184, 174, 156, 0.6);
        }

        .siladata-trust-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13.5px;
            font-weight: 600;
            color: #223142;
        }

        .siladata-trust-icon {
            width: 14px;
            height: 14px;
            color: #16A34A;
            flex-shrink: 0;
        }

        /* ═══════════════════════════════════════════
           STAGE VISUAL CODINGAN HERO (RIGHT COLUMN)
           ═══════════════════════════════════════════ */
        .siladata-stage-box {
            position: relative;
            width: 100%;
            max-width: 490px;
            height: 440px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* SVG Concentric Target Circles - Perfectly Centered */
        .siladata-concentric-circles {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 375px;
            height: 375px;
            z-index: 1;
            pointer-events: none;
            user-select: none;
        }

        /* Person / Woman Image (Pristine Cutout, Anchored Symmetrically) */
        .siladata-woman-img {
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            height: 420px;
            width: auto;
            max-width: none;
            z-index: 10;
            pointer-events: none;
            user-select: none;
            filter: drop-shadow(0 10px 24px rgba(17, 28, 46, 0.12));
        }

        /* Top-Right Dashboard + Upload Mockup Cards (Layered Behind Shoulder) */
        .siladata-stage-top-right {
            position: absolute;
            right: 0px;
            top: 16px;
            z-index: 4;
        }

        .siladata-mini-dashboard {
            position: relative;
            width: 165px;
            background: #FFFFFF;
            border-radius: 10px;
            border: 1px solid rgba(201, 193, 177, 0.6);
            box-shadow: 0 10px 24px -4px rgba(27, 38, 50, 0.08);
            overflow: hidden;
            padding-bottom: 7px;
        }

        .siladata-dash-topbar {
            background: #FAF7F2;
            border-bottom: 1px solid rgba(201, 193, 177, 0.4);
            padding: 5px 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .siladata-dash-title {
            font-size: 8px;
            font-weight: 700;
            color: #141E28;
        }

        .siladata-dash-track {
            width: 38px;
            height: 3.5px;
            background: #F7F4EC;
            border-radius: 9999px;
            overflow: hidden;
        }

        .siladata-dash-fill {
            width: 55%;
            height: 100%;
            background: #B34728;
        }

        .siladata-dash-body {
            position: relative;
            padding: 5px 8px 0 20px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .siladata-dash-sidebar {
            position: absolute;
            left: 0;
            top: 0;
            bottom: -7px;
            width: 14px;
            background: #1B2632;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 5px;
            gap: 4px;
        }

        .siladata-dash-dot {
            width: 4.5px;
            height: 4.5px;
            border-radius: 9999px;
        }

        .siladata-bar-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 4px;
        }

        .siladata-bar-label {
            font-size: 7px;
            color: #2C3B4D;
            font-weight: 500;
            white-space: nowrap;
        }

        .siladata-bar-track {
            flex-grow: 1;
            height: 3.5px;
            background: #EEE9DF;
            border-radius: 9999px;
            overflow: hidden;
        }

        .siladata-bar-fill {
            height: 100%;
            border-radius: 9999px;
        }

        /* Upload Documents Card */
        .siladata-mini-upload {
            position: absolute;
            right: -8px;
            top: 40px;
            width: 132px;
            background: #FFFFFF;
            border-radius: 10px;
            border: 1px solid rgba(201, 193, 177, 0.6);
            box-shadow: 0 12px 28px -4px rgba(27, 38, 50, 0.16);
            padding: 7px 9px;
            z-index: 5;
        }

        .siladata-upload-header {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 5px;
            padding-bottom: 4px;
            border-bottom: 1px solid #FAF7F2;
        }

        .siladata-upload-title {
            font-size: 9px;
            font-weight: 800;
            color: #1B2632;
        }

        .siladata-upload-item {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 3px;
        }

        .siladata-upload-item-text {
            font-size: 7.5px;
            font-weight: 600;
            color: #2C3B4D;
            white-space: nowrap;
        }

        /* Left Floating Card: 4.9/5 Rating Kepuasan */
        .siladata-card-rating {
            position: absolute;
            left: -8px;
            top: 108px;
            z-index: 20;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 14px;
            padding: 8.5px 14px 9.5px 14px;
            border: 1px solid rgba(201, 193, 177, 0.6);
            box-shadow: 0 14px 30px -4px rgba(27, 38, 50, 0.12), 0 4px 10px -2px rgba(27, 38, 50, 0.05);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .siladata-card-rating-title {
            font-size: 12.5px;
            font-weight: 800;
            color: #1B2632;
            margin-bottom: 3.5px;
            white-space: nowrap;
        }

        /* Left Floating Pill: Data Terenkripsi & Aman */
        .siladata-card-lock {
            position: absolute;
            left: 18px;
            bottom: 132px;
            z-index: 20;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 9999px;
            padding: 7px 16px 7px 12px;
            border: 1px solid rgba(201, 193, 177, 0.6);
            box-shadow: 0 12px 26px -4px rgba(27, 38, 50, 0.14);
            display: inline-flex;
            align-items: center;
            gap: 7.5px;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .siladata-card-lock-text {
            font-size: 11.5px;
            font-weight: 700;
            color: #1B2632;
            white-space: nowrap;
        }

        /* Right Floating Card: 1.300+ Kampus */
        .siladata-card-kampus {
            position: absolute;
            right: -6px;
            bottom: 185px;
            z-index: 20;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 14px;
            padding: 8.5px 14px 9.5px 14px;
            border: 1px solid rgba(201, 193, 177, 0.6);
            box-shadow: 0 14px 30px -4px rgba(27, 38, 50, 0.12), 0 4px 10px -2px rgba(27, 38, 50, 0.05);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .siladata-card-kampus-title {
            font-size: 12.5px;
            font-weight: 800;
            color: #1B2632;
            margin-bottom: 4px;
            white-space: nowrap;
        }

        /* Bottom Dark Navy Bar */
        .siladata-bottom-bar {
            position: relative;
            z-index: 25;
            width: 100%;
            height: 24px;
            background-color: #1B2632;
            flex-shrink: 0;
        }

        /* Subtle Gentle Floating Animation */
        @keyframes siladata-float-gentle {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        .siladata-float {
            animation: siladata-float-gentle 4s ease-in-out infinite;
        }

        .siladata-float-delay-1 {
            animation: siladata-float-gentle 4.5s ease-in-out 1s infinite;
        }

        .siladata-float-delay-2 {
            animation: siladata-float-gentle 5s ease-in-out 2s infinite;
        }

        /* Responsive Breakpoints */
        @media (min-width: 1536px) {
            .siladata-hero-container {
                max-width: 1320px;
            }
            .siladata-hero-row {
                gap: 60px;
            }
            .siladata-hero-col-left {
                padding-bottom: 148px;
            }
        }

        @media (min-width: 1280px) {
            .siladata-hero-row {
                padding: 16px 0 0 0;
            }
            .siladata-stage-box {
                max-width: 570px;
                height: 530px;
            }
            .siladata-concentric-circles {
                width: 455px;
                height: 455px;
            }
            .siladata-woman-img {
                height: 515px;
            }
        }

        @media (max-width: 1279px) and (min-width: 1024px) {
            .siladata-hero-row {
                padding: 12px 0 0 0;
                gap: 28px;
            }
            .siladata-hero-col-left {
                flex: 0 1 510px;
                padding-bottom: 88px;
            }
            .siladata-h1 {
                font-size: 44px;
            }
            .siladata-stage-box {
                max-width: 490px;
                height: 465px;
            }
            .siladata-concentric-circles {
                width: 400px;
                height: 400px;
            }
            .siladata-woman-img {
                height: 450px;
            }
        }

        @media (max-width: 1023px) and (min-width: 768px) {
            .siladata-hero-section {
                min-height: 640px;
            }
            .siladata-hero-row {
                gap: 20px;
                padding: 12px 0 0 0;
            }
            .siladata-hero-col-left {
                flex: 0 0 52%;
                padding-bottom: 44px;
            }
            .siladata-h1 {
                font-size: 36px;
            }
            .siladata-desc {
                font-size: 15.5px;
            }
            .siladata-hero-col-right {
                flex: 0 0 48%;
            }
            .siladata-stage-box {
                transform: scale(0.82);
                transform-origin: bottom center;
                height: 430px;
            }
        }

        @media (max-width: 767px) {
            .siladata-hero-section {
                height: auto;
                min-height: auto;
            }
            .siladata-hero-container {
                padding: 86px 16px 0 16px;
            }
            .siladata-hero-row {
                flex-direction: column;
                align-items: center;
                text-align: center;
                gap: 24px;
                padding: 16px 0 0 0;
            }
            .siladata-hero-col-left {
                flex: 0 0 auto;
                width: 100%;
                max-width: 100%;
                padding-bottom: 0;
                display: flex;
                flex-direction: column;
                align-items: center;
            }
            .siladata-h1 {
                font-size: 32px;
            }
            .siladata-desc {
                text-align: center;
                margin-left: auto;
                margin-right: auto;
                font-size: 15px;
            }
            .siladata-cta-group {
                justify-content: center;
            }
            .siladata-trust-row {
                justify-content: center;
            }
            .siladata-hero-col-right {
                flex: 0 0 auto;
                max-width: 100%;
                width: 100%;
                align-self: center;
            }
            .siladata-stage-box {
                transform: scale(0.84);
                transform-origin: bottom center;
                margin: 0 auto;
                height: 390px;
            }
            .siladata-concentric-circles {
                width: 320px;
                height: 320px;
            }
            .siladata-woman-img {
                height: 375px;
            }
        }

        @media (max-width: 479px) {
            .siladata-h1 {
                font-size: 28px;
            }
            .siladata-stage-box {
                transform: scale(0.74);
                transform-origin: bottom center;
                height: 360px;
            }
        }
    </style>

    {{-- ═══════════════════════════════════════════
         HERO SECTION (PERSIS SESUAI DESAIN FOTO)
    ═══════════════════════════════════════════ --}}
    <section class="siladata-hero-section">
        {{-- Background Organic Waves in Soft Sand / Taupe --}}
        <div class="pointer-events-none absolute inset-0 z-0">
            <svg class="h-full w-full object-cover" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" fill="none">
                <!-- Palladian Base #EEE9DF -->
                <rect width="1440" height="900" fill="#EEE9DF" />

                <!-- Top Right Organic Waves Swooshes in Oatmeal #C9C1B1 -->
                <path d="M840 0C930 140 1140 270 1440 340V0H840Z" fill="#C9C1B1" fill-opacity="0.35" />
                <path d="M960 0C1045 105 1220 200 1440 250V0H960Z" fill="#C9C1B1" fill-opacity="0.25" />

                <!-- Bottom Left Organic Waves Swooshes -->
                <path d="M0 520C150 540 310 650 430 900H0V520Z" fill="#C9C1B1" fill-opacity="0.4" />
                <path d="M0 630C130 645 240 725 330 900H0V630Z" fill="#C9C1B1" fill-opacity="0.3" />
                <path d="M0 735C95 745 175 795 235 900H0V735Z" fill="#C9C1B1" fill-opacity="0.2" />
            </svg>
        </div>

        <div class="siladata-hero-container">
            {{-- Hero 2-Column Content --}}
            <div class="siladata-hero-row">
                {{-- Left Column: Typography & CTAs --}}
                <div class="siladata-hero-col-left">

                    {{-- Headline --}}
                    <h1 class="siladata-h1">
                        <span class="siladata-h1-line1">Sistem Dokumen Akreditasi</span>
                        <span class="siladata-h1-accent">Perguruan Tinggi</span>
                    </h1>

                    {{-- Description --}}
                    <p class="siladata-desc">
                        SILADATA membantu perguruan tinggi mengelola, mengunggah, dan memantau berkas akreditasi sesuai standar LAM Infokom, LAMEMBA, LAM-PTKes, dan LAMDIK secara efisien, efektif, dan transparan.
                    </p>

                    {{-- CTA Buttons --}}
                    <div class="siladata-cta-group">
                        @auth
                            <a href="{{ route('dashboard') }}" class="siladata-btn-dark">
                                <span>Masuk ke Dashboard</span>
                                <svg style="width: 17px; height: 17px; margin-left: 4px;" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('harga') }}" class="siladata-btn-dark">
                                <span>Lihat Harga</span>
                                <svg style="width: 17px; height: 17px; margin-left: 4px;" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </a>
                            <button type="button" onclick="openDemoModal()" class="siladata-btn-outline">
                                <span>Coba Demo Gratis</span>
                                <svg style="width: 19px; height: 19px; flex-shrink: 0;" viewBox="0 0 24 24" fill="none">
                                    <rect x="2" y="3" width="20" height="18" rx="4" fill="#A35139" />
                                    <circle cx="6.5" cy="6.5" r="1" fill="#EEE9DF" />
                                    <circle cx="10" cy="6.5" r="1" fill="#EEE9DF" />
                                    <line x1="2" y1="9.5" x2="22" y2="9.5" stroke="#EEE9DF" stroke-width="1.2" stroke-opacity="0.6" />
                                    <polygon points="10,12 16,15.2 10,18.4" fill="#FFFFFF" />
                                </svg>
                            </button>
                        @endauth
                    </div>

                    {{-- Micro Trust Highlights --}}
                    <div class="siladata-trust-row">
                        <div class="siladata-trust-item">
                            <svg class="siladata-trust-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                            <span>LED & LKPS Terstruktur</span>
                        </div>
                        <div class="siladata-trust-item">
                            <svg class="siladata-trust-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                            <span>Validasi Bertingkat</span>
                        </div>
                        <div class="siladata-trust-item">
                            <svg class="siladata-trust-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                            <span>Monitoring Real-time</span>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Pure Coded Elements & Clean Person Cutout --}}
                <div class="siladata-hero-col-right">
                    <div class="siladata-stage-box">

                        {{-- 1. SVG Concentric Target Graphic (Color Palette Matching MP072 - Bold) --}}
                        <div class="siladata-concentric-circles">
                            <svg viewBox="0 0 380 380" class="w-full h-full" fill="none">
                                <!-- Lingkaran Terluar Truffle Trouble #B34728 -->
                                <circle cx="190" cy="190" r="180" stroke="#B34728" stroke-width="12" />
                                <!-- Lingkaran Kedua Oatmeal #B8AE9C -->
                                <circle cx="190" cy="190" r="166" stroke="#B8AE9C" stroke-width="16" />
                                <!-- Lingkaran Ketiga Burning Flame #F59E0B -->
                                <circle cx="190" cy="190" r="142" stroke="#F59E0B" stroke-width="32" />
                                <!-- Disc Abyssal Anchorfish Blue Pusat #141E28 -->
                                <circle cx="190" cy="190" r="114" fill="#141E28" />
                            </svg>
                        </div>

                        {{-- 2. Mock Dashboard & Mini Upload Card --}}
                        <div class="siladata-stage-top-right siladata-float">
                            {{-- Mini Dashboard Card --}}
                            <div class="siladata-mini-dashboard">
                                <div class="siladata-dash-topbar">
                                    <span class="siladata-dash-title">Kelengkapan Berkas 55%</span>
                                    <div class="siladata-dash-track">
                                        <div class="siladata-dash-fill"></div>
                                    </div>
                                </div>
                                <div class="siladata-dash-body">
                                    {{-- Mini Dark Sidebar --}}
                                    <div class="siladata-dash-sidebar">
                                        <div class="siladata-dash-dot" style="background-color: #B34728;"></div>
                                        <div class="siladata-dash-dot" style="background-color: #F59E0B;"></div>
                                        <div class="siladata-dash-dot" style="background-color: #223142;"></div>
                                        <div class="siladata-dash-dot" style="background-color: #B8AE9C;"></div>
                                    </div>

                                    {{-- Progress Bar Kriteria --}}
                                    <div class="siladata-bar-row">
                                        <span class="siladata-bar-label">Kriteria 1</span>
                                        <div class="siladata-bar-track">
                                            <div class="siladata-bar-fill" style="width: 85%; background-color: #B34728;"></div>
                                        </div>
                                    </div>
                                    <div class="siladata-bar-row">
                                        <span class="siladata-bar-label">Kriteria 2</span>
                                        <div class="siladata-bar-track">
                                            <div class="siladata-bar-fill" style="width: 70%; background-color: #F59E0B;"></div>
                                        </div>
                                    </div>
                                    <div class="siladata-bar-row">
                                        <span class="siladata-bar-label">Kriteria 3</span>
                                        <div class="siladata-bar-track">
                                            <div class="siladata-bar-fill" style="width: 90%; background-color: #B34728;"></div>
                                        </div>
                                    </div>
                                    <div class="siladata-bar-row">
                                        <span class="siladata-bar-label">Kriteria 4</span>
                                        <div class="siladata-bar-track">
                                            <div class="siladata-bar-fill" style="width: 45%; background-color: #B8AE9C;"></div>
                                        </div>
                                    </div>
                                    <div class="siladata-bar-row">
                                        <span class="siladata-bar-label">Kriteria 5</span>
                                        <div class="siladata-bar-track">
                                            <div class="siladata-bar-fill" style="width: 30%; background-color: #B8AE9C;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Upload Documents Card --}}
                            <div class="siladata-mini-upload">
                                <div class="siladata-upload-header">
                                    <svg style="width: 13px; height: 13px; color: #334155; flex-shrink: 0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242" />
                                        <path d="M12 12v9" />
                                        <path d="m8 16 4-4 4 4" />
                                    </svg>
                                    <span class="siladata-upload-title">Upload Documents</span>
                                </div>
                                <div class="siladata-upload-item">
                                    <svg style="width: 11px; height: 11px; fill: #16A34A; flex-shrink: 0;" viewBox="0 0 20 20" fill="#16A34A">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                    <span class="siladata-upload-item-text">Upload Document</span>
                                </div>
                                <div class="siladata-upload-item">
                                    <svg style="width: 11px; height: 11px; fill: #16A34A; flex-shrink: 0;" viewBox="0 0 20 20" fill="#16A34A">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                    <span class="siladata-upload-item-text">Upload Checklist</span>
                                </div>
                                <div class="siladata-upload-item">
                                    <svg style="width: 11px; height: 11px; fill: #16A34A; flex-shrink: 0;" viewBox="0 0 20 20" fill="#16A34A">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                    <span class="siladata-upload-item-text">Upload Checklist</span>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Woman / Person Visual Cutout (Aktor Karakter Utama) --}}
                        <img
                            src="{{ asset('images/aktor.png') }}?v={{ file_exists(public_path('images/aktor.png')) ? filemtime(public_path('images/aktor.png')) : time() }}"
                            alt="Sistem Dokumen Akreditasi Perguruan Tinggi SILADATA"
                            class="siladata-woman-img"
                        />

                        {{-- 4. Left Floating Card: 4.9/5 Rating Kepuasan (Codingan HTML & SVG) --}}
                        <div class="siladata-card-rating siladata-float">
                            <div class="siladata-card-rating-title">4.9/5 Rating Kepuasan</div>
                            <div style="display: flex; align-items: center; gap: 3px;">
                                @for($i = 0; $i < 5; $i++)
                                    <svg style="width: 13.5px; height: 13.5px; fill: #F59E0B; flex-shrink: 0;" viewBox="0 0 20 20" fill="#F59E0B">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                                @endfor
                            </div>
                        </div>

                        {{-- 5. Left Floating Pill: Data Terenkripsi & Aman (Codingan HTML & SVG) --}}
                        <div class="siladata-card-lock siladata-float-delay-1">
                            <div style="width: 16px; height: 16px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <svg style="width: 14px; height: 14px; fill: #A35139;" viewBox="0 0 24 24" fill="#A35139">
                                    <path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/>
                                </svg>
                            </div>
                            <span class="siladata-card-lock-text">Data Terenkripsi & Aman</span>
                        </div>

                        {{-- 6. Right Floating Card: 1.300+ Kampus (Codingan HTML & SVG) --}}
                        <div class="siladata-card-kampus siladata-float-delay-2">
                            <div class="siladata-card-kampus-title">1.300+ Kampus</div>
                            <div style="display: flex; align-items: center; margin-top: 4px;">
                                {{-- Logo Badge 1: Burning Flame Amber Seal --}}
                                <div style="width: 20px; height: 20px; border-radius: 9999px; border: 1.5px solid #FFFFFF; background: linear-gradient(135deg, #FFB162, #D26B38); display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.15); z-index: 5;">
                                    <svg style="width: 11px; height: 11px; fill: #FFFFFF;" viewBox="0 0 24 24" fill="#FFFFFF">
                                        <path d="M12 2L15 8L22 9L17 14L18 21L12 18L6 21L7 14L2 9L9 8L12 2Z"/>
                                    </svg>
                                </div>
                                {{-- Logo Badge 2: Blue Fantastic Navy Seal --}}
                                <div style="width: 20px; height: 20px; border-radius: 9999px; border: 1.5px solid #FFFFFF; background: linear-gradient(135deg, #2C3B4D, #1B2632); display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.15); margin-left: -5px; z-index: 4;">
                                    <svg style="width: 11px; height: 11px; fill: #EEE9DF;" viewBox="0 0 24 24" fill="#EEE9DF">
                                        <path d="M12 3L2 8L12 13L22 8L12 3ZM5 13.18V17.18L12 21L19 17.18V13.18L12 17L5 13.18Z"/>
                                    </svg>
                                </div>
                                {{-- Logo Badge 3: Truffle Trouble Terracotta Seal --}}
                                <div style="width: 20px; height: 20px; border-radius: 9999px; border: 1.5px solid #FFFFFF; background: linear-gradient(135deg, #A35139, #733522); display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.15); margin-left: -5px; z-index: 3;">
                                    <svg style="width: 11px; height: 11px; fill: #EEE9DF;" viewBox="0 0 24 24" fill="#EEE9DF">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14h-2v-2h2v2zm0-4h-2V7h2v5z"/>
                                    </svg>
                                </div>
                                {{-- Logo Badge 4: Oatmeal Soft Seal --}}
                                <div style="width: 20px; height: 20px; border-radius: 9999px; border: 1.5px solid #FFFFFF; background: linear-gradient(135deg, #C9C1B1, #A89F8D); display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.15); margin-left: -5px; z-index: 2;">
                                    <svg style="width: 11px; height: 11px; fill: #1B2632;" viewBox="0 0 24 24" fill="#1B2632">
                                        <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                                    </svg>
                                </div>
                                {{-- Logo Badge 5: Abyssal Blue Seal --}}
                                <div style="width: 20px; height: 20px; border-radius: 9999px; border: 1.5px solid #FFFFFF; background: linear-gradient(135deg, #1B2632, #111821); display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 3px rgba(0,0,0,0.15); margin-left: -5px; z-index: 1;">
                                    <svg style="width: 11px; height: 11px; fill: #C9C1B1;" viewBox="0 0 24 24" fill="#C9C1B1">
                                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- Bottom Dark Navy Bar --}}
        <div class="siladata-bottom-bar"></div>
    </section>

    {{-- ═══════════════════════════════════════════
         TENTANG SILADATA
    ═══════════════════════════════════════════ --}}
    <section id="about" class="py-20 sm:py-28 bg-[#F7F4EC]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-16 lg:grid-cols-2 items-center">
                <div>
                    <span class="inline-flex rounded-full border border-[#B8AE9C] bg-white px-4 py-1.5 text-xs sm:text-sm font-bold text-[#B34728] shadow-sm">
                        Tentang SILADATA
                    </span>
                    <h2 class="mt-4 text-3xl font-extrabold text-[#141E28] leading-tight sm:text-4xl">
                        Platform Digital Akreditasi yang <span class="text-[#B34728]">Terintegrasi</span>
                    </h2>
                    <p class="mt-5 text-[#223142] leading-relaxed">
                        <strong class="text-[#141E28]">SILADATA</strong> merupakan platform digital terintegrasi yang dirancang khusus untuk membantu perguruan tinggi dan program studi dalam mengelola, mengunggah, dan memantau berkas akreditasi sesuai kriteria <strong class="text-[#141E28]">LAM Infokom</strong> serta lembaga akreditasi mandiri lainnya (LAMEMBA, LAM-PTKes, LAMDIK, dll).
                    </p>
                    <p class="mt-4 text-[#223142] leading-relaxed">
                        Dengan sistem pengunggahan yang terstruktur, validasi bertingkat, dan pemantauan real-time, SILADATA mempermudah persiapan LED dan LKPS sehingga institusi siap menghadapi asesmen akreditasi secara efektif, efisien, dan transparan.
                    </p>

                    <div class="mt-8 grid gap-4 sm:grid-cols-2">
                        @foreach(['Sesuai Kriteria LAM Infokom', 'Manajemen Dokumen Terpusat', 'Monitoring Progress per Prodi', 'Penyimpanan Cloud Terstruktur'] as $item)
                            <div class="flex items-center gap-3">
                                <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100">
                                    <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <span class="text-sm font-semibold text-[#141E28]">{{ $item }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Stats Grid (Palette Colors: Abyssal, Blue Fantastic, Oatmeal, Truffle Trouble & Burning Flame - Bold) --}}
                <div class="grid grid-cols-2 gap-5">
                    <div class="rounded-3xl bg-gradient-to-br from-[#141E28] via-[#1D2A38] to-[#223142] p-7 text-white shadow-xl shadow-[#141E28]/30"
                         style="background: linear-gradient(135deg, #141E28 0%, #1D2A38 50%, #223142 100%);">
                        <p class="text-4xl font-black text-[#F59E0B]" style="color: #F59E0B;">1.300+</p>
                        <p class="mt-2 text-sm font-medium text-[#F7F4EC]">Kampus bergabung di seluruh Indonesia</p>
                    </div>
                    <div class="rounded-3xl bg-white border border-[#B8AE9C]/70 p-7 shadow-sm">
                        <p class="text-4xl font-black text-[#141E28]">99.9%</p>
                        <p class="mt-2 text-sm font-semibold text-[#223142]">Uptime layanan server yang terjamin</p>
                    </div>
                    <div class="rounded-3xl bg-white border border-[#B8AE9C]/70 p-7 shadow-sm">
                        <p class="text-4xl font-black text-[#141E28]">4</p>
                        <p class="mt-2 text-sm font-semibold text-[#223142]">LAM didukung: Infokom, EMBA, PTKes, DIK</p>
                    </div>
                    <div class="rounded-3xl bg-gradient-to-br from-[#B34728] to-[#F59E0B] p-7 text-white shadow-xl shadow-[#B34728]/30"
                         style="background: linear-gradient(135deg, #B34728 0%, #F59E0B 100%);">
                        <p class="text-4xl font-black text-white">24/7</p>
                        <p class="mt-2 text-sm font-medium text-white/90">Dukungan tim kami selalu siap membantu</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════
         FITUR UTAMA
    ═══════════════════════════════════════════ --}}
    <section class="relative bg-white py-20 sm:py-24 border-y border-[#B8AE9C]/40">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <span class="inline-flex rounded-full border border-[#B8AE9C] bg-[#F7F4EC] px-4 py-1.5 text-xs sm:text-sm font-bold text-[#B34728] shadow-sm">
                    Fitur Unggulan
                </span>
                <h2 class="mt-4 text-3xl font-extrabold text-[#141E28] sm:text-4xl">
                    Semua yang Anda Butuhkan, <span class="text-[#B34728]">Dalam Satu Platform</span>
                </h2>
                <p class="mt-4 mx-auto max-w-2xl text-base text-[#223142] font-medium">
                    Dirancang khusus untuk kebutuhan akreditasi perguruan tinggi Indonesia berdasarkan standar LAM Infokom dan lembaga akreditasi mandiri lainnya.
                </p>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                {{-- Kartu Fitur 1: Abyssal Blue (Dokumen Akreditasi) --}}
                <div class="group relative overflow-hidden rounded-3xl bg-[#FBF9F4] p-7 shadow-sm border border-[#B8AE9C]/60 transition-all hover:-translate-y-1 hover:shadow-xl">
                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#141E28] shadow-lg shadow-[#141E28]/30 text-white"
                         style="background-color: #141E28; color: #FFFFFF;">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-[#141E28]">Dokumen Akreditasi</h3>
                    <p class="mt-2 text-sm text-[#223142] leading-relaxed">Kelola semua berkas LED & LKPS secara terpusat, terstruktur, dan sesuai standar LAM.</p>
                </div>

                {{-- Kartu Fitur 2: Truffle Trouble (Cloud Storage) --}}
                <div class="group relative overflow-hidden rounded-3xl bg-[#FBF9F4] p-7 shadow-sm border border-[#B8AE9C]/60 transition-all hover:-translate-y-1 hover:shadow-xl">
                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#B34728] shadow-lg shadow-[#B34728]/30 text-white"
                         style="background-color: #B34728; color: #FFFFFF;">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-[#141E28]">Cloud Storage</h3>
                    <p class="mt-2 text-sm text-[#223142] leading-relaxed">Simpan dokumen akreditasi di cloud yang aman, dapat diakses kapan saja dan di mana saja.</p>
                </div>

                {{-- Kartu Fitur 3: Blue Fantastic (Monitoring Progress) --}}
                <div class="group relative overflow-hidden rounded-3xl bg-[#FBF9F4] p-7 shadow-sm border border-[#B8AE9C]/60 transition-all hover:-translate-y-1 hover:shadow-xl">
                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#223142] shadow-lg shadow-[#223142]/30 text-white"
                         style="background-color: #223142; color: #FFFFFF;">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-[#141E28]">Monitoring Progress</h3>
                    <p class="mt-2 text-sm text-[#223142] leading-relaxed">Pantau kelengkapan dokumen setiap program studi secara real-time dengan grafik interaktif.</p>
                </div>

                {{-- Kartu Fitur 4: Burning Flame (Keamanan Data) --}}
                <div class="group relative overflow-hidden rounded-3xl bg-[#FBF9F4] p-7 shadow-sm border border-[#B8AE9C]/60 transition-all hover:-translate-y-1 hover:shadow-xl">
                    <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-[#F59E0B] shadow-lg shadow-[#F59E0B]/30 text-[#141E28]"
                         style="background-color: #F59E0B; color: #141E28;">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-[#141E28]">Keamanan Data</h3>
                    <p class="mt-2 text-sm text-[#223142] leading-relaxed">Data dokumen dilindungi dengan enkripsi end-to-end dan akses berbasis peran yang ketat.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════
         CTA SECTION
    ═══════════════════════════════════════════ --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:py-24 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-[#141E28] via-[#223142] to-[#141E28] px-8 py-16 text-center text-white sm:px-12 sm:py-20 shadow-2xl shadow-[#141E28]/35"
             style="background: linear-gradient(135deg, #141E28 0%, #223142 52%, #141E28 100%);">
            {{-- Decorative subtle glow --}}
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -top-20 -right-20 h-64 w-64 rounded-full bg-[#F59E0B]/20 blur-3xl"></div>
                <div class="absolute -bottom-10 -left-10 h-48 w-48 rounded-full bg-[#B34728]/20 blur-2xl"></div>
            </div>

            <div class="relative z-10 mx-auto max-w-3xl">
                <span class="inline-flex rounded-full border border-[#F59E0B]/40 bg-[#F59E0B]/15 px-4 py-1.5 text-xs font-bold uppercase tracking-widest text-[#F59E0B] backdrop-blur-sm"
                      style="border-color: rgba(245, 158, 11, 0.45); background-color: rgba(245, 158, 11, 0.16); color: #F59E0B;">
                    Bergabung Sekarang
                </span>
                <h2 class="mt-6 text-3xl font-black text-white sm:text-4xl lg:text-5xl leading-tight">
                    Siap Bertransformasi Bersama SILADATA?
                </h2>
                <p class="mt-4 text-base text-[#EBE5D8] sm:text-lg max-w-xl mx-auto" style="color: #EBE5D8;">
                    Lebih dari 1.300 kampus sudah bergabung. Saatnya kampus Anda menjadi bagian dari ekosistem digital akreditasi Indonesia.
                </p>
                <div class="mt-10 flex flex-col sm:flex-row justify-center items-center gap-4">
                    <a href="{{ route('discussion') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-full border-2 border-white/80 bg-white/10 px-8 py-3.5 text-sm sm:text-base font-bold text-white backdrop-blur-sm transition-all duration-200 hover:bg-white hover:text-[#141E28] hover:shadow-xl hover:scale-[1.03] active:scale-[0.97] w-full sm:w-auto">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        Jadwalkan Diskusi
                    </a>
                    <a href="{{ route('harga') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-full bg-[#B34728] hover:bg-[#96371B] px-8 py-3.5 text-sm sm:text-base font-bold text-white shadow-xl shadow-[#B34728]/35 transition-all duration-200 hover:scale-[1.03] active:scale-[0.97] w-full sm:w-auto"
                       style="background-color: #B34728; color: #FFFFFF;">
                        Lihat Paket & Harga
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Modal Pilihan Peran Demo Interaktif --}}
    @guest
    <div id="demoRoleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#141E28]/65 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="demoModalTitle">
        <div class="relative w-full max-w-xl overflow-hidden rounded-3xl border border-[#B8AE9C]/50 bg-[#FBF9F4] p-6 sm:p-8 shadow-2xl">
            <button type="button" onclick="closeDemoModal()" aria-label="Tutup" class="absolute right-4 top-4 rounded-full p-2 text-[#223142]/70 transition hover:bg-[#EBE5D8] hover:text-[#141E28]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#A35139]/12 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#A35139]">
                Demo Interaktif 1-Klik
            </span>
            <h3 id="demoModalTitle" class="mt-3 text-2xl font-extrabold text-[#141E28]">
                Pilih Peran untuk Mencoba SILADATA
            </h3>
            <p class="mt-1.5 text-sm text-[#223142]/80">
                Langsung masuk ke ruang kerja simulasi tanpa registrasi. Anda dapat berpindah peran kapan saja di dalam demo.
            </p>

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <form method="POST" action="{{ route('demo.enter') }}">
                    @csrf
                    <input type="hidden" name="role" value="prodi">
                    <button type="submit" class="group flex h-full w-full flex-col justify-between rounded-2xl border-2 border-[#B8AE9C]/55 bg-white p-5 text-left transition hover:border-[#A35139] hover:shadow-lg">
                        <div>
                            <div class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#A35139]/12 text-[#A35139]">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 016 3.75h3.879a1.5 1.5 0 011.06.44l2.122 2.12a1.5 1.5 0 001.06.44H18A2.25 2.25 0 0120.25 9v.776" />
                                </svg>
                            </div>
                            <h4 class="mt-3 text-base font-bold text-[#141E28] group-hover:text-[#A35139]">
                                Program Studi (Prodi)
                            </h4>
                            <p class="mt-1 text-xs leading-relaxed text-[#223142]/75">
                                Coba isi tabel LKPS ala Excel, import file Excel, unggah dokumen LED, serta preview & export PDF.
                            </p>
                        </div>
                        <span class="mt-4 inline-flex items-center gap-1 text-xs font-bold text-[#A35139]">
                            Masuk sebagai Prodi →
                        </span>
                    </button>
                </form>

                <form method="POST" action="{{ route('demo.enter') }}">
                    @csrf
                    <input type="hidden" name="role" value="perti">
                    <button type="submit" class="group flex h-full w-full flex-col justify-between rounded-2xl border-2 border-[#B8AE9C]/55 bg-white p-5 text-left transition hover:border-[#141E28] hover:shadow-lg">
                        <div>
                            <div class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#141E28]/10 text-[#141E28]">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                            </div>
                            <h4 class="mt-3 text-base font-bold text-[#141E28]">
                                Perguruan Tinggi (Validator)
                            </h4>
                            <p class="mt-1 text-xs leading-relaxed text-[#223142]/75">
                                Pantau dashboard kelengkapan prodi, periksa tabel LKPS & berkas LED, lalu coba Setujui / Minta Revisi.
                            </p>
                        </div>
                        <span class="mt-4 inline-flex items-center gap-1 text-xs font-bold text-[#141E28]">
                            Masuk sebagai Perti →
                        </span>
                    </button>
                </form>
            </div>

            <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-[#B8AE9C]/40 pt-4 text-xs text-[#223142]/75">
                <span>Data simulasi aman & terisolasi dari akun asli.</span>
                <a href="{{ route('discussion') }}" class="font-semibold text-[#A35139] hover:underline">
                    Butuh demo dipandu tim? Jadwalkan Diskusi →
                </a>
            </div>
        </div>
    </div>

    <script>
        function openDemoModal() {
            const modal = document.getElementById('demoRoleModal');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function closeDemoModal() {
            const modal = document.getElementById('demoRoleModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        document.getElementById('demoRoleModal')?.addEventListener('click', function (e) {
            if (e.target === this) closeDemoModal();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDemoModal();
        });
    </script>
    @endguest

</x-public-layout>