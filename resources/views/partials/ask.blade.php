{{-- ===== Alt+K: Ask anything (responsive fullscreen, blurred) ===== --}}
<div id="ask"
    class="fixed inset-0 z-100 hidden items-center bg-base-100/80 px-5 font-mono opacity-0 backdrop-blur-xl transition-opacity duration-300 sm:px-[5vw]"
    role="dialog" aria-modal="true" aria-label="Ask anything">
    <button type="button" data-close-overlay
        class="btn btn-ghost btn-sm btn-circle fixed top-4 right-4 text-base-content/60 hover:text-base-content sm:top-6 sm:right-6"
        aria-label="Close dialog">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    </button>

    <div class="mx-auto w-full max-w-3xl">
        <form id="ask-form" class="space-y-3">
            <h2 class="font-sans text-3xl leading-tight font-medium text-base-content sm:text-5xl md:text-6xl">what do you want to ask?</h2>
            <input id="ask-input" maxlength="200" autocomplete="off" spellcheck="false" enterkeyhint="send"
                aria-label="Your question" placeholder="type your question..."
                class="w-full bg-transparent text-lg text-base-content/80 placeholder:text-base-content/25 caret-base-content outline-none sm:text-2xl">
            <p class="text-xs text-base-content/40 sm:text-sm">
                press enter to send <span class="hidden sm:inline">· esc to close</span>
            </p>
        </form>

        <div id="ask-wait" class="hidden space-y-4">
            <p id="ask-asked"
                class="w-fit max-w-full wrap-break-word rounded-md border border-base-content/15 bg-base-200/60 px-3 py-2 text-sm text-base-content sm:text-base">
            </p>
            <p class="flex items-center gap-2 text-base text-base-content/50 sm:text-lg">
                <svg class="h-4 w-4 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2">
                    <path d="M12 3a9 9 0 1 0 9 9" stroke-linecap="round" />
                </svg>
                <span id="ask-status" class="animate-pulse">thinking...</span>
            </p>
        </div>

        <p id="ask-line"
            class="hidden max-w-3xl font-sans text-2xl leading-snug text-base-content opacity-0 transition-opacity duration-500 sm:text-4xl md:text-5xl">
        </p>
        <p id="ask-end" class="mt-6 hidden text-xs text-base-content/40 sm:mt-8 sm:text-sm">tap anywhere or press esc to close</p>
    </div>
</div>

<script>
    (() => {
        const el = document.getElementById('ask');
        if (!el) return;

        const form = document.getElementById('ask-form');
        const input = document.getElementById('ask-input');
        const wait = document.getElementById('ask-wait');
        const asked = document.getElementById('ask-asked');
        const status = document.getElementById('ask-status');
        const line = document.getElementById('ask-line');
        const end = document.getElementById('ask-end');
        const waitMs = (ms) => new Promise((r) => setTimeout(r, ms));
        let run = 0;

        const INTRO = ['before i answer', 'here is what your browser already shared the moment you opened this site'];
        const OUTRO = ['your browser shares it with every website you open, automatically', 'so be mindful of what you click, and who you trust online', 'as for your question'];
        const CLOSING = "i don't wanna waste token for that, try search it by yourself :)";

        const step = (s) => {
            form.classList.toggle('hidden', s !== 'input');
            wait.classList.toggle('hidden', s !== 'wait');
            line.classList.toggle('hidden', s !== 'story');
            end.classList.add('hidden');
        };

        const o = typeof makeOverlay === 'function'
            ? makeOverlay('ask', el, 'flex', () => { run++; })
            : (() => {
                let isOpen = false;
                return {
                    get isOpen() { return isOpen; },
                    open() { isOpen = true; el.classList.remove('hidden'); el.classList.add('flex'); requestAnimationFrame(() => el.classList.remove('opacity-0')); },
                    close() { if (!isOpen) return; isOpen = false; run++; el.classList.add('opacity-0'); setTimeout(() => { if (!isOpen) { el.classList.remove('flex'); el.classList.add('hidden'); } }, 300); },
                };
            })();

        el.addEventListener('click', (e) => {
            if (e.target.closest('[data-close-overlay]')) return;
            if (form.classList.contains('hidden')) o.close();
        });

        const open = () => {
            o.open();
            run++;
            step('input');
            input.value = '';
            line.classList.add('opacity-0');
            setTimeout(() => input.focus(), 50);
        };

        const osName = () => {
            const ua = navigator.userAgent.toLowerCase();
            const p = (navigator.userAgentData?.platform || navigator.platform || ua).toLowerCase();
            if (ua.includes('android')) return 'android';
            if (/iphone|ipad/.test(ua)) return 'ios';
            if (p.includes('win')) return 'windows';
            if (p.includes('mac')) return 'mac';
            if (p.includes('linux')) return 'linux';
            return 'unknown';
        };

        const browserInfo = () => {
            const ua = navigator.userAgent;
            const m = ua.match(/(Edg|OPR|Firefox|FxiOS|CriOS|Chrome)\/(\d+)/);
            const names = { Edg: 'edge', OPR: 'opera', Firefox: 'firefox', FxiOS: 'firefox', CriOS: 'chrome', Chrome: 'chrome' };
            if (m) return `${names[m[1]]} ${m[2]}`;
            const s = ua.match(/Version\/(\d+).*Safari/);
            return s ? `safari ${s[1]}` : 'an unknown browser';
        };

        const fetchWithTimeout = (url, ms = 3000) => {
            const opts = typeof AbortSignal !== 'undefined' && AbortSignal.timeout
                ? { signal: AbortSignal.timeout(ms) }
                : {};
            return fetch(url, opts).then((r) => r.json());
        };

        const lookupGeo = async () => {
            try { const j = await fetchWithTimeout('https://ipwho.is/'); if (j.success) return { ip: j.ip, city: j.city, region: j.region, country: j.country, isp: j.connection && j.connection.isp, lat: j.latitude, lon: j.longitude }; } catch (e) { }
            try { const j = await fetchWithTimeout('https://ipapi.co/json/'); if (j.ip) return { ip: j.ip, city: j.city, region: j.region, country: j.country_name, isp: j.org, lat: j.latitude, lon: j.longitude }; } catch (e) { }
            return null;
        };

        const collectFacts = async () => {
            const facts = [], g = await lookupGeo();
            if (g) {
                const place = [g.city, g.region, g.country].filter(Boolean).join(', ');
                if (place) facts.push(`you are currently in ${place.toLowerCase()}`);
                if (g.ip) facts.push(`your public ip address is ${g.ip}`);
                if (g.isp) facts.push(`you are connected through ${String(g.isp).toLowerCase()}`);
                if (g.lat != null) facts.push(`your approximate coordinates are around ${Number(g.lat).toFixed(2)}, ${Number(g.lon).toFixed(2)}`);
            }
            const cores = navigator.hardwareConcurrency, mem = navigator.deviceMemory;
            let device = `you are on a ${osName()} device`;
            if (cores && mem) device += ` with ${cores} processor cores and ${mem}gb of memory`;
            else if (cores) device += ` with ${cores} processor cores`;
            facts.push(device);
            facts.push(`you are browsing with ${browserInfo()} set to ${(navigator.language || 'en').toLowerCase()}`);
            const tz = Intl.DateTimeFormat().resolvedOptions().timeZone || 'unknown';
            const time = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }).toLowerCase();
            facts.push(`your timezone is ${tz.toLowerCase()} and it is around ${time} where you are`);
            let from = '';
            try { from = new URL(document.referrer).hostname.replace(/^www\./, ''); } catch (e) { }
            facts.push(from ? `you arrived here from ${from}` : 'you arrived here directly');
            return facts;
        };

        const say = async (text, ms, id) => {
            line.textContent = text;
            line.classList.remove('opacity-0');
            await waitMs(ms);
            if (id !== run) throw 0;
            line.classList.add('opacity-0');
            await waitMs(500);
            if (id !== run) throw 0;
        };

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const q = input.value.trim();
            if (!q) return;
            const id = ++run;
            asked.textContent = q;
            status.textContent = 'thinking...';
            step('wait');
            setTimeout(() => { if (id === run) status.textContent = 'analyzing...'; }, 900);
            try {
                const [facts] = await Promise.all([collectFacts(), waitMs(1800)]);
                if (id !== run) return;
                step('story');
                for (const t of [...INTRO, ...facts, ...OUTRO]) await say(t, 2600, id);
                line.textContent = CLOSING;
                line.classList.remove('opacity-0');
                end.classList.remove('hidden');
            } catch (err) { }
        });

        document.querySelectorAll('[data-open-ask]').forEach(b => b.addEventListener('click', open));
        window.__openAsk = open;
        window.__askOverlay = o;
    })();
</script>