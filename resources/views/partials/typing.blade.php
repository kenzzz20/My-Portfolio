{{-- ===== Alt+J: Typing test (desktop/laptop only) ===== --}}
<div id="typing"
    class="fixed inset-0 z-[100] hidden flex-col items-center justify-center bg-base-100/80 px-6 font-mono text-base-content opacity-0 backdrop-blur-xl transition-opacity duration-300"
    role="dialog" aria-modal="true" aria-label="Typing test">
    <div class="flex w-full max-w-2xl flex-col items-center">

        {{-- Top Stats Pill + Subtle Progress Line --}}
        <div class="mb-8 w-full max-w-md overflow-hidden rounded-xl border border-base-content/10 bg-base-200/40 backdrop-blur-md">
            <dl class="grid grid-cols-3 divide-x divide-base-content/10 py-3 text-center">
                <div>
                    <dd id="t-wpm" class="text-xl font-semibold tabular-nums text-base-content sm:text-2xl">0</dd>
                    <dt class="mt-0.5 text-[10px] tracking-widest text-base-content/45 uppercase">wpm</dt>
                </div>
                <div>
                    <dd id="t-acc" class="text-xl font-semibold tabular-nums text-base-content sm:text-2xl">100%</dd>
                    <dt class="mt-0.5 text-[10px] tracking-widest text-base-content/45 uppercase">accuracy</dt>
                </div>
                <div>
                    <dd id="t-time" class="text-xl font-semibold tabular-nums text-base-content sm:text-2xl">0.0s</dd>
                    <dt class="mt-0.5 text-[10px] tracking-widest text-base-content/45 uppercase">time</dt>
                </div>
            </dl>
            <div class="h-0.5 w-full bg-base-content/5">
                <div id="t-bar" class="h-full w-0 bg-base-content/70 transition-[width] duration-150"></div>
            </div>
        </div>

        {{-- Typing Prompt Area --}}
        <p id="t-text"
            class="w-full select-none whitespace-pre-wrap break-words text-left text-xl leading-9 tracking-wide lg:text-[1.45rem] lg:leading-[2.6rem]"
            aria-live="off"></p>

        {{-- Visual Keycaps (Reactive to Keystrokes) --}}
        <div id="t-keys" class="mt-9 flex select-none flex-col items-center gap-1.5" aria-hidden="true">
            @foreach ([
                ['q','w','e','r','t','y','u','i','o','p'],
                ['a','s','d','f','g','h','j','k','l'],
                ['z','x','c','v','b','n','m'],
            ] as $row)
                <div class="flex gap-1.5">
                    @foreach ($row as $k)
                        <span data-key="{{ $k }}"
                            class="relative flex h-8 w-8 items-center justify-center rounded-md border border-base-content/15 bg-base-200/50 text-xs text-base-content/55 transition-all duration-75">
                            {{ $k }}
                            @if ($k === 'f' || $k === 'j')
                                <span class="absolute bottom-1 h-[1.5px] w-2 rounded-full bg-base-content/30"></span>
                            @endif
                        </span>
                    @endforeach
                </div>
            @endforeach
            <div class="mt-0.5">
                <span data-key=" "
                    class="flex h-8 w-44 items-center justify-center rounded-md border border-base-content/15 bg-base-200/50 text-[10px] tracking-widest text-base-content/45 uppercase transition-all duration-75">
                    space
                </span>
            </div>
        </div>

        {{-- Footer Hint / Restart Confirmation Pill --}}
        <div class="mt-7 flex h-9 items-center justify-center">
            <p id="t-hint" class="text-xs text-base-content/45">
                <span id="t-msg">start typing to begin</span>
                <span class="mx-2 text-base-content/20">·</span>
                <kbd class="kbd kbd-xs border-base-content/15 bg-base-200/60 text-base-content/70">tab</kbd> restart
                <span class="mx-2 text-base-content/20">·</span>
                <kbd class="kbd kbd-xs border-base-content/15 bg-base-200/60 text-base-content/70">esc</kbd> close
            </p>

            <div id="t-confirm"
                class="hidden items-center gap-2 rounded-lg border border-base-content/15 bg-base-200/80 px-3.5 py-1.5 text-xs text-base-content shadow-sm">
                <span class="font-medium">restart test?</span>
                <kbd class="kbd kbd-xs border-base-content/15 bg-base-100 text-base-content/80">↵</kbd>
                <span class="text-base-content/55">to confirm</span>
                <span class="text-base-content/25">·</span>
                <kbd class="kbd kbd-xs border-base-content/15 bg-base-100 text-base-content/80">esc</kbd>
                <span class="text-base-content/55">cancel</span>
            </div>
        </div>
    </div>
</div>

<script>
    (() => {
        const el = document.getElementById('typing');
        if (!el) return;

        const text = document.getElementById('t-text');
        const bar = document.getElementById('t-bar');
        const msg = document.getElementById('t-msg');
        const hint = document.getElementById('t-hint');
        const confirmBox = document.getElementById('t-confirm');
        const out = {
            wpm: document.getElementById('t-wpm'),
            acc: document.getElementById('t-acc'),
            time: document.getElementById('t-time'),
        };

        const keyEls = {};
        el.querySelectorAll('[data-key]').forEach((k) => {
            keyEls[k.dataset.key] = k;
        });

        const desktopCheck = typeof isDesktop === 'function'
            ? isDesktop
            : () => window.matchMedia('(min-width: 1024px)').matches;

        const WORDS = 'time year people way day man thing woman life child world school state family student group country problem hand part place case week company system program question work government number night point home water room mother area money story fact month lot right study book eye job word business issue side kind head house service friend father power hour game line end member law car city community name team minute idea kid body information back parent face others level office door health person art war history party result change morning reason research girl guy moment air teacher force education'.split(' ');
        let target = '', typed = '', keys = 0, hits = 0, t0 = 0, timer = null, done = false, confirmingRestart = false, spans = [];

        const setConfirm = (show) => {
            confirmingRestart = show;
            hint.classList.toggle('hidden', show);
            confirmBox.classList.toggle('hidden', !show);
            confirmBox.classList.toggle('flex', show);
        };

        const OK_CLASSES = ['bg-base-content/20', 'text-base-content', 'border-base-content/50', 'scale-95'];
        const ERR_CLASSES = ['bg-error/25', 'text-error', 'border-error/50', 'scale-95'];

        const flashKey = (ch, ok) => {
            const k = keyEls[ch.toLowerCase()];
            if (!k) return;

            const isSpace = ch === ' ';
            const idleClasses = ['border-base-content/15', 'bg-base-200/50', isSpace ? 'text-base-content/45' : 'text-base-content/55'];
            const activeClasses = ok ? OK_CLASSES : ERR_CLASSES;

            clearTimeout(k._flashTimer);
            k.classList.remove(...idleClasses, ...OK_CLASSES, ...ERR_CLASSES);
            k.classList.add(...activeClasses);

            k._flashTimer = setTimeout(() => {
                k.classList.remove(...activeClasses);
                k.classList.add(...idleClasses);
            }, 130);
        };

        const o = typeof makeOverlay === 'function'
            ? makeOverlay('typing', el, 'flex', () => { clearInterval(timer); setConfirm(false); })
            : (() => {
                let isOpen = false;
                return {
                    get isOpen() { return isOpen; },
                    open() { isOpen = true; el.classList.remove('hidden'); el.classList.add('flex'); requestAnimationFrame(() => el.classList.remove('opacity-0')); },
                    close() { if (!isOpen) return; isOpen = false; clearInterval(timer); setConfirm(false); el.classList.add('opacity-0'); setTimeout(() => { if (!isOpen) { el.classList.remove('flex'); el.classList.add('hidden'); } }, 300); },
                };
            })();

        const secs = () => (t0 ? (performance.now() - t0) / 1000 : 0);

        const paint = () => {
            spans.forEach((s, i) => {
                const t = typed[i];
                let c = 'text-base-content/30';
                if (t !== undefined) c = t === target[i] ? 'text-base-content' : (target[i] === ' ' ? 'bg-error/25 text-error rounded-xs' : 'text-error');
                if (i === typed.length && !done) c += ' border-l-2 border-base-content -ml-[2px]';
                s.className = c;
            });
            const sec = secs();
            out.wpm.textContent = sec > 0.5 ? Math.round(hits / 5 / (sec / 60)) : 0;
            out.acc.textContent = (keys ? Math.round((hits / keys) * 100) : 100) + '%';
            out.time.textContent = sec.toFixed(1) + 's';
            bar.style.width = (target.length ? Math.round((typed.length / target.length) * 100) : 0) + '%';
        };

        const reset = () => {
            clearInterval(timer);
            setConfirm(false);
            target = Array.from({ length: 24 }, () => WORDS[Math.floor(Math.random() * WORDS.length)]).join(' ');
            typed = ''; keys = 0; hits = 0; t0 = 0; done = false;
            text.replaceChildren(...target.split('').map(ch => { const s = document.createElement('span'); s.textContent = ch; return s; }));
            spans = [...text.children];
            msg.textContent = 'start typing to begin';
            msg.classList.remove('text-base-content');
            paint();
        };

        const open = () => {
            if (!desktopCheck()) return;
            reset();
            o.open();
        };

        window.addEventListener('resize', () => {
            if (!desktopCheck() && o.isOpen) o.close();
        });

        const onKey = (e) => {
            if (!o.isOpen) return;

            // Handle restart confirmation state first
            if (confirmingRestart) {
                if (e.key === 'Enter' || e.key === 'Tab') {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    reset();
                    return;
                }
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    setConfirm(false);
                    return;
                }
                setConfirm(false);
            }

            if (e.key === 'Tab') {
                e.preventDefault();
                if (typed.length > 0 && !done) {
                    setConfirm(true);
                } else {
                    reset();
                }
                return;
            }

            if (done || e.ctrlKey || e.metaKey || e.altKey) return;
            if (e.key === 'Backspace') { e.preventDefault(); typed = typed.slice(0, -1); paint(); return; }
            if (e.key.length !== 1) return;
            e.preventDefault();
            if (!t0) { t0 = performance.now(); timer = setInterval(paint, 100); }
            const ok = e.key === target[typed.length];
            keys++; if (ok) hits++;
            typed += e.key;

            flashKey(e.key, ok);
            if (typeof KeyboardSound !== 'undefined') KeyboardSound.tick(ok);

            if (typed.length === target.length) {
                clearInterval(timer);
                done = true;
                msg.textContent = 'done. nice run.';
                msg.classList.add('text-base-content');
            }
            paint();
        };

        // Capture phase para mauna ang Esc cancel sa confirmation bago ang global Esc close
        document.addEventListener('keydown', onKey, true);
        document.querySelectorAll('[data-open-typing]').forEach(b => b.addEventListener('click', open));
        window.__openTyping = open;
        window.__typingOverlay = o;
    })();
</script>