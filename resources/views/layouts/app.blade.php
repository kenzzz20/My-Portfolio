@php
    $p = config('portfolio');
    // Mga text na nagtatago kapag naka-collapse ang sidebar (desktop)
    $label = 'whitespace-nowrap transition-opacity duration-200 lg:opacity-0 lg:group-hover/sidebar:opacity-100 lg:group-focus-within/sidebar:opacity-100';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="night" class="scroll-smooth overflow-x-clip">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $p['name']) · {{ $p['name'] }}</title>
    <meta name="description"
        content="@yield('description', 'Full-Stack Web Developer & UI Designer — Laravel, Tailwind CSS, Alpine.js, MySQL.')">

    <script>
        (function () {
            try {
                var m = localStorage.getItem('theme') || 'dark';
                var d = m === 'dark' || (m === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.setAttribute('data-theme', d ? 'night' : 'light');
            } catch (e) { document.documentElement.setAttribute('data-theme', 'night'); }
        })();
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Theme wipe animation */
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation: none;
            mix-blend-mode: normal;
        }

        ::view-transition-old(root) {
            z-index: 1;
        }

        ::view-transition-new(root) {
            z-index: 2;
            animation: theme-wipe 600ms cubic-bezier(.65, 0, .35, 1);
        }

        @keyframes theme-wipe {
            from {
                clip-path: circle(0% at var(--wipe-x, 50%) var(--wipe-y, 50%));
            }

            to {
                clip-path: circle(150% at var(--wipe-x, 50%) var(--wipe-y, 50%));
            }
        }

        @media (prefers-reduced-motion: reduce) {
            ::view-transition-new(root) {
                animation: none;
            }
        }

        /* ===== Responsive Sidebar: touch-friendly sa mobile, fluid sa desktop ===== */
        #sidebar {
            --row: clamp(2.35rem, 5dvh, 2.75rem);
            --ico: 1.125rem;
            --fs: 0.875rem;
            --sep: 0.5rem;
            padding-block: 1rem;
        }

        @media (min-width: 1024px) {
            #sidebar {
                --row: clamp(1.75rem, 4.2dvh, 2.4rem);
                --ico: clamp(1rem, 2.1dvh, 1.15rem);
                --fs: clamp(.72rem, 1.55dvh, .875rem);
                --sep: clamp(.25rem, 1dvh, .6rem);
                padding-block: clamp(.75rem, 2.6dvh, 1.5rem);
            }
        }

        #sidebar .nav-item {
            display: flex;
            align-items: center;
            gap: .75rem;
            height: var(--row);
            padding-inline: .75rem;
            border-radius: .5rem;
            font-size: var(--fs);
            line-height: 1;
        }

        /* Uniform icon slot para pantay ang lahat ng icons (kasama email) sa 14" at 24" */
        #sidebar .nav-ico {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.25rem;
            height: 1.25rem;
            flex-shrink: 0;
        }

        #sidebar .nav-ico svg {
            width: var(--ico);
            height: var(--ico);
            flex-shrink: 0;
        }

        #sidebar .sep {
            margin: var(--sep) .75rem;
        }

        #sidebar .sep+.sep {
            display: none;
        }

        #sidebar .logo {
            width: 1.5rem;
            height: 1.5rem;
        }

        #sidebar .theme-btn {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: calc(var(--row) * .9);
            height: calc(var(--row) * .9);
            border-radius: 9999px;
            flex-shrink: 0;
        }

        #sidebar .theme-btn svg {
            width: calc(var(--ico) * .9);
            height: calc(var(--ico) * .9);
        }

        /* Sliding active background indicator */
        #sidebar .theme-indicator {
            position: absolute;
            top: 0.125rem;
            left: 0.125rem;
            width: calc(var(--row) * .9);
            height: calc(var(--row) * .9);
            border-radius: 9999px;
            pointer-events: none;
            transform: translateX(calc(var(--theme-idx, 2) * (100% + 0.125rem)));
        }

        #sidebar .theme-pill.is-sliding .theme-indicator {
            transition: transform 260ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        #sidebar .small-text {
            font-size: clamp(.68rem, 1.4dvh, .75rem);
            line-height: 1.35;
        }

        /* Typing test: itago sa mobile/tablet (< 1024px) */
        @media (max-width: 1023px) {
            #sidebar .desktop-only {
                display: none !important;
            }
        }

        /* Naka-collapse sa desktop: isang avatar at active theme icon lang ang makikita */
        @media (min-width: 1024px) {
            #sidebar:not(:hover):not(:focus-within) .avatars> :not(:first-child),
            #sidebar:not(:hover):not(:focus-within) .theme-pill [data-theme-btn][aria-pressed="false"],
            #sidebar:not(:hover):not(:focus-within) .sound-toggle {
                display: none;
            }

            #sidebar:not(:hover):not(:focus-within) .theme-indicator {
                transform: translateX(0) !important;
                transition: none !important;
            }
        }

        /* Pag sobrang liit ng taas sa desktop: itago ang pangalawahin */
        @media (min-width: 1024px) and (max-height: 640px) {
            #sidebar .opt-tagline {
                display: none !important;
            }
        }

        @media (min-width: 1024px) and (max-height: 540px) {
            #sidebar .opt-email {
                display: none !important;
            }
        }

        @media (min-width: 1024px) and (max-height: 460px) {
            #sidebar .opt-viewers {
                display: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen overflow-x-clip bg-base-100 text-base-content/70 antialiased">

    <div class="drawer lg:drawer-open">
        <input id="nav-drawer" type="checkbox" class="drawer-toggle" />

        {{-- ===== Content ===== --}}
        <div class="drawer-content relative flex min-h-dvh min-w-0 flex-col">
            <div class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[24rem] opacity-60 sm:h-[32rem] [background-image:radial-gradient(circle_at_1px_1px,color-mix(in_oklab,var(--color-base-content)_25%,transparent)_1px,transparent_0)] [background-size:18px_18px] [mask-image:radial-gradient(ellipse_at_top_right,black_10%,transparent_65%)]"
                aria-hidden="true"></div>

            {{-- Mobile & Tablet header --}}
            <header
                class="navbar sticky top-0 z-30 border-b border-base-content/10 bg-base-100/80 px-4 pt-[env(safe-area-inset-top)] backdrop-blur-md sm:px-6 lg:hidden">
                <div class="navbar-start min-w-0 flex-1 gap-2.5 sm:gap-3">
                    <span
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-base-content font-mono text-xs font-medium text-base-100">KM</span>
                    <a href="{{ route('home') }}"
                        class="truncate font-mono text-sm font-medium text-base-content sm:text-base">{{ $p['name'] }}</a>
                </div>
                <div class="navbar-end w-auto shrink-0">
                    <label for="nav-drawer" class="btn btn-ghost btn-square btn-sm sm:btn-md" aria-label="Open menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </label>
                </div>
            </header>

            <main class="mx-auto flex w-full max-w-[1500px] flex-1 flex-col px-4 sm:px-6 md:px-10 lg:px-14 xl:px-20">
                <div class="flex-1">
                    @yield('content')
                </div>

                <footer
                    class="mt-auto flex flex-col gap-3 border-t border-base-content/10 py-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] font-mono text-xs sm:flex-row sm:items-center sm:justify-between sm:py-10 sm:text-sm">
                    <p class="text-center text-base-content/50 sm:text-left">
                        © {{ now()->year }} {{ $p['name'] }}
                        <span class="mx-1.5 text-base-content/25">·</span>
                        <span>inspired by <a href="https://bryllim.com" target="_blank" rel="noreferrer"
                                class="link link-hover hover:text-base-content">bryl lim</a></span>
                    </p>
                    <nav class="flex flex-wrap justify-center gap-x-4 gap-y-2 text-base-content/60 sm:justify-end sm:gap-x-5"
                        aria-label="Social links">
                        @foreach ($p['socials'] as [$l, $u])
                            <a href="{{ $u }}" target="_blank" rel="noreferrer"
                                class="link link-hover hover:text-base-content">{{ $l }} ↗</a>
                        @endforeach
                        <a href="mailto:{{ $p['email'] }}" class="link link-hover hover:text-base-content">email ↗</a>
                    </nav>
                </footer>
            </main>
        </div>

        {{-- ===== Sidebar ===== --}}
        @include('layouts.navigation')
    </div>

    <script>
        const $ = (id) => document.getElementById(id);
        const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
        const isDesktop = () => window.matchMedia('(min-width: 1024px)').matches;

        // ---------- KEYBOARD SOUND ENGINE ----------
        const KeyboardSound = (() => {
            let ctx = null;
            let enabled = false;
            try { enabled = localStorage.getItem('sound') === '1'; } catch (e) { }

            const initCtx = () => {
                if (!ctx) {
                    ctx = new (window.AudioContext || window.webkitAudioContext)();
                }
                if (ctx.state === 'suspended') ctx.resume();
            };

            const play = (pitchMod = 0, isError = false) => {
                if (!enabled) return;
                initCtx();

                const t = ctx.currentTime;

                const osc = ctx.createOscillator();
                const gainOsc = ctx.createGain();
                osc.type = isError ? 'sawtooth' : 'triangle';
                const randomPitch = (Math.random() * 40) - 20;

                osc.frequency.setValueAtTime(isError ? 150 + pitchMod : 900 + randomPitch + pitchMod, t);
                osc.frequency.exponentialRampToValueAtTime(isError ? 80 + pitchMod : 300 + randomPitch, t + 0.02);

                gainOsc.gain.setValueAtTime(isError ? 0.2 : 0.15, t);
                gainOsc.gain.exponentialRampToValueAtTime(0.001, t + 0.04);

                osc.connect(gainOsc);
                gainOsc.connect(ctx.destination);
                osc.start(t);
                osc.stop(t + 0.05);

                if (!isError) {
                    const bufferSize = ctx.sampleRate * 0.03;
                    const buffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
                    const data = buffer.getChannelData(0);
                    for (let i = 0; i < bufferSize; i++) {
                        data[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / bufferSize, 3);
                    }

                    const noise = ctx.createBufferSource();
                    noise.buffer = buffer;

                    const filter = ctx.createBiquadFilter();
                    filter.type = 'lowpass';
                    filter.frequency.setValueAtTime(300 + pitchMod, t);

                    const gainNoise = ctx.createGain();
                    gainNoise.gain.setValueAtTime(0.25, t);
                    gainNoise.gain.exponentialRampToValueAtTime(0.001, t + 0.03);

                    noise.connect(filter);
                    filter.connect(gainNoise);
                    gainNoise.connect(ctx.destination);
                    noise.start(t);
                }
            };

            return {
                get enabled() { return enabled; },
                toggle() {
                    enabled = !enabled;
                    try { localStorage.setItem('sound', enabled ? '1' : '0'); } catch (e) { }
                    if (enabled) { initCtx(); play(0); }
                    return enabled;
                },
                tick(ok) { play(ok ? 0 : -100, !ok); },
                hover() { play(80, false); },
                click() { play(0, false); }
            };
        })();

        // ---------- Theme ----------
        const ThemeStore = (() => {
            let mode = 'dark';
            let slideTimer = null;
            const INDEX = { system: 0, light: 1, dark: 2 };

            const apply = (animate = false) => {
                const d = mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.setAttribute('data-theme', d ? 'night' : 'light');

                const pill = document.querySelector('.theme-pill');
                if (pill) {
                    if (animate) {
                        pill.classList.add('is-sliding');
                        clearTimeout(slideTimer);
                        slideTimer = setTimeout(() => pill.classList.remove('is-sliding'), 280);
                    }
                    pill.style.setProperty('--theme-idx', INDEX[mode] ?? 2);
                }

                document.querySelectorAll('[data-theme-btn]').forEach(b => {
                    const on = b.dataset.themeBtn === mode;
                    b.classList.toggle('text-base-content', on);
                    b.classList.toggle('text-base-content/50', !on);
                    b.setAttribute('aria-pressed', on);
                });
            };
            return {
                init() {
                    try { mode = localStorage.getItem('theme') || 'dark'; } catch (e) { }
                    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => apply(false));
                    apply(false);
                },
                set(next, ev) {
                    const run = () => { mode = next; try { localStorage.setItem('theme', next); } catch (e) { } apply(true); };
                    if (!document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) return run();
                    if (ev) {
                        document.documentElement.style.setProperty('--wipe-x', ev.clientX + 'px');
                        document.documentElement.style.setProperty('--wipe-y', ev.clientY + 'px');
                    }
                    document.startViewTransition(run);
                },
            };
        })();
        ThemeStore.init();
        document.querySelectorAll('[data-theme-btn]').forEach(b => b.addEventListener('click', e => ThemeStore.set(b.dataset.themeBtn, e)));

        // ---------- Close mobile drawer on nav click or resize to desktop ----------
        const drawerToggle = $('nav-drawer');
        const closeDrawer = () => { if (drawerToggle) drawerToggle.checked = false; };
        document.querySelectorAll('aside a').forEach(a => a.addEventListener('click', closeDrawer));
        window.addEventListener('resize', () => { if (isDesktop()) closeDrawer(); });

        // ---------- Global Hover & Click Sounds ----------
        (() => {
            const interactiveSelector = 'a, button, .nav-item, .theme-btn, [role="button"]';
            const elements = document.querySelectorAll(interactiveSelector);

            elements.forEach(el => {
                el.addEventListener('mouseenter', () => KeyboardSound.hover());
                el.addEventListener('mousedown', () => KeyboardSound.click());
            });
        })();

        // ---------- Sound Button ----------
        (() => {
            const btn = $('sound-btn');
            if (!btn) return;

            const sync = () => {
                const on = KeyboardSound.enabled;
                btn.setAttribute('aria-pressed', on);
                btn.querySelector('[data-on]').classList.toggle('hidden', !on);
                btn.querySelector('[data-off]').classList.toggle('hidden', on);
                btn.classList.toggle('text-base-content', on);
            };
            sync();

            btn.addEventListener('click', () => {
                KeyboardSound.toggle();
                sync();
            });
        })();

        // ---------- Overlay helpers (isang overlay lang ang bukas) ----------
        const overlays = {};
        function makeOverlay(name, el, flexClass, onClose) {
            let isOpen = false;
            const o = {
                get isOpen() { return isOpen; },
                open() {
                    Object.values(overlays).forEach(x => x !== o && x.close());
                    isOpen = true; closeDrawer();
                    el.classList.remove('hidden'); el.classList.add(flexClass);
                    requestAnimationFrame(() => requestAnimationFrame(() => el.classList.remove('opacity-0')));
                },
                close() {
                    if (!isOpen) return;
                    isOpen = false; onClose && onClose();
                    el.classList.add('opacity-0');
                    setTimeout(() => { if (!isOpen) { el.classList.remove(flexClass); el.classList.add('hidden'); } }, 300);
                },
            };
            overlays[name] = o;
            el.addEventListener('click', e => { if (e.target === el) o.close(); });
            el.querySelectorAll('[data-close-overlay]').forEach(btn => btn.addEventListener('click', () => o.close()));
            return o;
        }

        // ---------- Global shortcuts: Alt+K, Alt+J, Esc ----------
        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey || e.altKey) && e.code === 'KeyK') {
                e.preventDefault();
                window.__openAsk?.();
                return;
            }
            if ((e.metaKey || e.ctrlKey || e.altKey) && e.code === 'KeyJ') {
                if (!isDesktop()) return;
                e.preventDefault();
                window.__openTyping?.();
                return;
            }
            if (e.key === 'Escape') Object.values(overlays).forEach(o => o.close());
        });
    </script>

    {{-- ===== Partials ===== --}}
    @include('partials.ask')
    @include('partials.typing')

    @stack('scripts')
</body>

</html>