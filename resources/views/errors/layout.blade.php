<!doctype html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Terjadi Kendala') — Liga Dam Batu</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('theme_v2');
                if (saved === 'dark') {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; min-height: 100%; }
        :root {
            --bg-base: #f1f5f9;
            --bg-radial-1: rgba(79, 70, 229, 0.10);
            --bg-radial-2: rgba(225, 29, 72, 0.08);
            --dot-color: rgba(100, 116, 139, 0.14);
            --card-bg: #ffffff;
            --card-border: rgba(226, 232, 240, 0.95);
            --card-shadow: 0 24px 60px -15px rgba(15, 23, 42, 0.14);
            --text-primary: #0f172a;
            --text-secondary: #475569;
            --text-muted: #64748b;
            --surface-soft: #f8fafc;
            --surface-border: #e2e8f0;
            --accent-from: #4f46e5;
            --accent-to: #7c3aed;
            --badge-bg: #eef2ff;
            --badge-text: #4338ca;
            --badge-border: #c7d2fe;
            --btn-primary-bg: #4f46e5;
            --btn-primary-hover: #4338ca;
            --btn-primary-shadow: rgba(79, 70, 229, 0.25);
            --btn-secondary-bg: #ffffff;
            --btn-secondary-hover: #f8fafc;
            --btn-secondary-text: #334155;
            --btn-secondary-border: #cbd5e1;
        }
        html.dark {
            --bg-base: #020617;
            --bg-radial-1: rgba(99, 102, 241, 0.16);
            --bg-radial-2: rgba(225, 29, 72, 0.14);
            --dot-color: rgba(148, 163, 184, 0.10);
            --card-bg: #0f172a;
            --card-border: rgba(51, 65, 85, 0.85);
            --card-shadow: 0 24px 60px -15px rgba(0, 0, 0, 0.65);
            --text-primary: #f8fafc;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --surface-soft: #1e293b;
            --surface-border: #334155;
            --badge-bg: rgba(79, 70, 229, 0.22);
            --badge-text: #a5b4fc;
            --badge-border: rgba(99, 102, 241, 0.45);
            --btn-secondary-bg: #1e293b;
            --btn-secondary-hover: #334155;
            --btn-secondary-text: #e2e8f0;
            --btn-secondary-border: #475569;
        }

        body[data-accent="amber"] {
            --accent-from: #d97706;
            --accent-to: #f59e0b;
            --badge-bg: #fffbeb;
            --badge-text: #b45309;
            --badge-border: #fde68a;
            --btn-primary-bg: #d97706;
            --btn-primary-hover: #b45309;
            --btn-primary-shadow: rgba(217, 119, 6, 0.25);
        }
        html.dark body[data-accent="amber"] {
            --badge-bg: rgba(217, 119, 6, 0.2);
            --badge-text: #fcd34d;
            --badge-border: rgba(245, 158, 11, 0.45);
        }

        body[data-accent="rose"] {
            --accent-from: #e11d48;
            --accent-to: #be123c;
            --badge-bg: #fff1f2;
            --badge-text: #be123c;
            --badge-border: #fecdd3;
            --btn-primary-bg: #e11d48;
            --btn-primary-hover: #be123c;
            --btn-primary-shadow: rgba(225, 29, 72, 0.25);
        }
        html.dark body[data-accent="rose"] {
            --badge-bg: rgba(225, 29, 72, 0.2);
            --badge-text: #fda4af;
            --badge-border: rgba(244, 63, 94, 0.45);
        }

        body[data-accent="crimson"] {
            --accent-from: #990d1b;
            --accent-to: #facc15;
            --bg-radial-1: rgba(153, 13, 27, 0.16);
            --bg-radial-2: rgba(250, 204, 21, 0.12);
            --badge-bg: #fff1f2;
            --badge-text: #990d1b;
            --badge-border: #fda4af;
            --btn-primary-bg: #990d1b;
            --btn-primary-hover: #7a0b15;
            --btn-primary-shadow: rgba(153, 13, 27, 0.30);
        }
        html.dark body[data-accent="crimson"] {
            --bg-radial-1: rgba(185, 28, 28, 0.24);
            --bg-radial-2: rgba(250, 204, 21, 0.14);
            --badge-bg: rgba(153, 13, 27, 0.32);
            --badge-text: #fde047;
            --badge-border: rgba(250, 204, 21, 0.45);
        }

        body {
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-base);
            color: var(--text-primary);
            background-image:
                radial-gradient(circle at 15% 15%, var(--bg-radial-1), transparent 42%),
                radial-gradient(circle at 85% 85%, var(--bg-radial-2), transparent 42%),
                radial-gradient(var(--dot-color) 1.25px, transparent 1.25px);
            background-size: 100% 100%, 100% 100%, 24px 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            -webkit-font-smoothing: antialiased;
        }

        .err-shell {
            width: 100%;
            max-width: 580px;
        }

        .err-card {
            position: relative;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 28px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .err-top-bar {
            height: 6px;
            width: 100%;
            background: linear-gradient(90deg, var(--accent-from), var(--accent-to));
        }

        .err-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 20px 26px 0;
        }

        .err-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-primary);
            font-weight: 800;
            font-size: 14px;
            letter-spacing: -0.01em;
        }

        .err-brand-logo {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            object-fit: contain;
            background: var(--surface-soft);
            border: 1px solid var(--surface-border);
            padding: 3px;
            flex-shrink: 0;
        }

        .err-brand-fallback {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .theme-btn {
            appearance: none;
            border: 1px solid var(--surface-border);
            background: var(--surface-soft);
            color: var(--text-secondary);
            width: 36px;
            height: 36px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: transform 0.15s ease, background-color 0.15s ease;
        }
        .theme-btn:hover { transform: translateY(-1px); }

        .err-body {
            padding: 24px 28px 28px;
            text-align: center;
        }

        .err-illustration {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 4px auto 16px;
        }

        .err-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 13px;
            border-radius: 999px;
            background: var(--badge-bg);
            color: var(--badge-text);
            border: 1px solid var(--badge-border);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        .err-code {
            margin: 10px 0 4px;
            font-size: 56px;
            line-height: 1;
            font-weight: 900;
            letter-spacing: -0.04em;
            background: linear-gradient(135deg, var(--accent-from), var(--accent-to));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            font-variant-numeric: tabular-nums;
        }

        .err-heading {
            margin: 6px 0 10px;
            font-size: 22px;
            line-height: 1.25;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.02em;
        }

        .err-message {
            margin: 0 auto;
            max-width: 460px;
            font-size: 14px;
            line-height: 1.6;
            color: var(--text-secondary);
        }

        .err-tips {
            margin: 20px auto 0;
            padding: 13px 16px;
            border-radius: 16px;
            background: var(--surface-soft);
            border: 1px solid var(--surface-border);
            font-size: 12.5px;
            line-height: 1.55;
            color: var(--text-muted);
            text-align: left;
        }
        .err-tips strong { color: var(--text-primary); }

        .err-pills {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 18px;
        }
        .err-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 12px;
            background: var(--surface-soft);
            border: 1px solid var(--surface-border);
            color: var(--text-secondary);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: border-color 0.15s ease, color 0.15s ease;
        }
        a.err-pill:hover {
            border-color: var(--accent-from);
            color: var(--text-primary);
        }

        .err-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 24px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 18px;
            border-radius: 14px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: transform 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }
        .btn:active { transform: translateY(1px); }

        .btn-primary {
            background: var(--btn-primary-bg);
            color: #ffffff;
            box-shadow: 0 8px 20px -6px var(--btn-primary-shadow);
        }
        .btn-primary:hover { background: var(--btn-primary-hover); }

        .btn-secondary {
            background: var(--btn-secondary-bg);
            color: var(--btn-secondary-text);
            border-color: var(--btn-secondary-border);
        }
        .btn-secondary:hover { background: var(--btn-secondary-hover); }

        .err-footer {
            padding: 14px 24px;
            border-top: 1px solid var(--surface-border);
            background: var(--surface-soft);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-size: 11.5px;
            color: var(--text-muted);
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: currentColor;
            animation: pulseDot 1.6s ease-in-out infinite;
        }
        @keyframes pulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.75); }
        }
        @keyframes spinSlow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .spin-slow {
            transform-origin: center;
            animation: spinSlow 10s linear infinite;
        }

        @media (max-width: 480px) {
            .err-body { padding: 20px 20px 24px; }
            .err-header { padding: 18px 20px 0; }
            .err-code { font-size: 46px; }
            .err-heading { font-size: 19px; }
            .btn { width: 100%; }
            .err-footer { justify-content: center; text-align: center; }
        }
    </style>
    @yield('head_extra')
</head>
<body data-accent="@yield('accent', 'indigo')">
    <main class="err-shell" role="main">
        <div class="err-card">
            <div class="err-top-bar"></div>

            <div class="err-header">
                <a href="/" class="err-brand">
                    @if (is_file(public_path('assets/images/poster/logo-liga-dambatu.png')))
                        <img src="/assets/images/poster/logo-liga-dambatu.png" alt="Logo Liga Dam Batu" class="err-brand-logo"
                            onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <span class="err-brand-fallback" style="display:none;" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <rect x="4" y="2" width="16" height="20" rx="3"/>
                                <line x1="4" y1="12" x2="20" y2="12"/>
                                <circle cx="9" cy="7" r="1.4" fill="currentColor" stroke="none"/>
                                <circle cx="15" cy="17" r="1.4" fill="currentColor" stroke="none"/>
                            </svg>
                        </span>
                    @else
                        <span class="err-brand-fallback" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <rect x="4" y="2" width="16" height="20" rx="3"/>
                                <line x1="4" y1="12" x2="20" y2="12"/>
                                <circle cx="9" cy="7" r="1.4" fill="currentColor" stroke="none"/>
                                <circle cx="15" cy="17" r="1.4" fill="currentColor" stroke="none"/>
                            </svg>
                        </span>
                    @endif
                    <span>LIGA DAM BATU</span>
                </a>

                <button type="button" class="theme-btn" id="errThemeToggle" title="Ubah Tema Terang/Gelap" aria-label="Ubah Tema">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                </button>
            </div>

            <div class="err-body">
                @hasSection('illustration')
                    <div class="err-illustration" aria-hidden="true">
                        @yield('illustration')
                    </div>
                @endif

                <div class="err-badge">
                    @yield('badge', 'INFORMASI SISTEM')
                </div>

                @hasSection('code')
                    <div class="err-code">@yield('code')</div>
                @endif

                <h1 class="err-heading">@yield('heading', 'Terjadi Kendala')</h1>
                <p class="err-message">@yield('message')</p>

                @yield('extra')

                <div class="err-actions">
                    @hasSection('actions')
                        @yield('actions')
                    @else
                        <a href="/" class="btn btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            <span>Kembali ke Beranda</span>
                        </a>
                        <button type="button" class="btn btn-secondary" onclick="window.location.reload()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
                            <span>Muat Ulang</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="err-footer">
                <span>Liga Dam Batu &middot; Portal Resmi Turnamen</span>
                <span>@yield('footer_right', 'Status HTTP')</span>
            </div>
        </div>
    </main>

    <script>
        (function () {
            var btn = document.getElementById('errThemeToggle');
            if (!btn) return;
            btn.addEventListener('click', function () {
                var isDark = document.documentElement.classList.toggle('dark');
                try {
                    localStorage.setItem('theme_v2', isDark ? 'dark' : 'light');
                    localStorage.setItem('theme', isDark ? 'dark' : 'light');
                } catch (e) {}
            });
        })();
    </script>
    @yield('scripts')
</body>
</html>
