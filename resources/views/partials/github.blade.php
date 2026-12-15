@php
    $ghUser = $github ?? config('portfolio.github', 'kenzzz20');
@endphp

<div class="mb-3 flex flex-wrap items-center justify-between gap-2 font-mono text-xs sm:text-sm">
    <p class="text-base-content/55">
        <span id="gh-total" class="font-medium text-base-content">loading</span>
        <span>contributions in <span id="gh-year">{{ now()->year }}</span></span>
    </p>

    <a href="https://github.com/{{ $ghUser }}" target="_blank" rel="noreferrer"
        class="link link-hover text-base-content/70 hover:text-base-content">
        {{ '@' . strtoupper($ghUser) }} ↗
    </a>
</div>

<div class="rounded-xl border border-base-content/10 bg-base-200/35 p-4 sm:p-5">
    {{-- Scrollable Wrapper (Month Row + Day Labels + 53x7 Matrix) --}}
    <div class="overflow-x-auto pb-1">
        <div class="min-w-[660px]">
            {{-- Month Labels Row --}}
            <div class="mb-1.5 flex items-center gap-2 font-mono text-[10px] text-base-content/45 lowercase">
                <span class="w-6 shrink-0" aria-hidden="true"></span>
                <div id="gh-months" class="grid flex-1 grid-cols-[repeat(53,minmax(0,1fr))] gap-[3px] sm:gap-1"></div>
            </div>

            {{-- Day Labels + 53x7 Rounded-Square Matrix --}}
            <div class="flex items-stretch gap-2">
                <div class="grid w-6 shrink-0 grid-rows-7 gap-[3px] font-mono text-[9px] leading-none text-base-content/40 sm:gap-1"
                    aria-hidden="true">
                    <span></span>
                    <span class="flex items-center">mon</span>
                    <span></span>
                    <span class="flex items-center">wed</span>
                    <span></span>
                    <span class="flex items-center">fri</span>
                    <span></span>
                </div>

                <div id="gh-grid"
                    class="grid flex-1 grid-flow-col grid-rows-7 gap-[3px] sm:gap-1"
                    aria-label="GitHub contribution matrix">
                    @for ($i = 0; $i < 371; $i++)
                        <span class="aspect-square w-full rounded-[2px] bg-base-content/[0.04]"></span>
                    @endfor
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom Interactive Readout + Intensity Legend --}}
    <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 font-mono text-[11px] text-base-content/45">
        <span id="gh-hover">hover a cell to inspect</span>

        <div class="flex items-center gap-1.5">
            <span>less</span>
            <span class="h-2.5 w-2.5 rounded-[2px] bg-base-content/[0.05]"></span>
            <span class="h-2.5 w-2.5 rounded-[2px] bg-base-content/25"></span>
            <span class="h-2.5 w-2.5 rounded-[2px] bg-base-content/45"></span>
            <span class="h-2.5 w-2.5 rounded-[2px] bg-base-content/75"></span>
            <span class="h-2.5 w-2.5 rounded-[2px] bg-base-content"></span>
            <span>more</span>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        const grid = document.getElementById('gh-grid');
        const monthsEl = document.getElementById('gh-months');
        const totalEl = document.getElementById('gh-total');
        const yearEl = document.getElementById('gh-year');
        const hoverEl = document.getElementById('gh-hover');
        if (!grid || !monthsEl) return;

        const USERNAME = @json($ghUser);
        const YEAR = new Date().getFullYear();
        const CACHE_KEY = `gh_contrib_${USERNAME}_${YEAR}_v1`;
        const CACHE_TTL = 1000 * 60 * 60; // 1 hour

        if (yearEl) yearEl.textContent = YEAR;

        const LEVELS = [
            'bg-base-content/[0.05]',
            'bg-base-content/25',
            'bg-base-content/45',
            'bg-base-content/75',
            'bg-base-content',
        ];

        const formatDate = (iso) => {
            const d = new Date(iso + 'T00:00:00');
            return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }).toLowerCase();
        };

        const renderMonths = (days, leadPad) => {
            const totalSlots = leadPad + days.length;
            const weeks = Math.ceil(totalSlots / 7);
            monthsEl.style.gridTemplateColumns = `repeat(${weeks}, minmax(0, 1fr))`;

            const monthFrag = document.createDocumentFragment();
            let lastMonth = -1;

            for (let w = 0; w < weeks; w++) {
                const slot = document.createElement('span');
                slot.className = 'overflow-visible whitespace-nowrap';

                const weekDays = [];
                for (let r = 0; r < 7; r++) {
                    const idx = w * 7 + r - leadPad;
                    if (idx >= 0 && idx < days.length) weekDays.push(days[idx]);
                }

                const firstNew = weekDays.find((d) => {
                    const m = new Date(d.date + 'T00:00:00').getMonth();
                    return m !== lastMonth;
                });

                if (firstNew) {
                    const dt = new Date(firstNew.date + 'T00:00:00');
                    slot.textContent = dt.toLocaleDateString('en-US', { month: 'short' }).toLowerCase();
                    lastMonth = dt.getMonth();
                }

                monthFrag.appendChild(slot);
            }

            monthsEl.replaceChildren(monthFrag);
        };

        const render = (days) => {
            const sum = days.reduce((acc, d) => acc + (d.count || 0), 0);
            totalEl.textContent = sum.toLocaleString();

            // I-align ang Jan 1 sa tamang day-of-week row (0 = Sun ... 6 = Sat)
            const firstDow = days.length ? new Date(days[0].date + 'T00:00:00').getDay() : 0;
            renderMonths(days, firstDow);

            const frag = document.createDocumentFragment();

            // Empty cells bago mag-Jan 1 para sakto sa mon/wed/fri rows
            for (let p = 0; p < firstDow; p++) {
                const pad = document.createElement('span');
                pad.className = 'aspect-square w-full';
                frag.appendChild(pad);
            }

            days.forEach((d) => {
                const lvl = Math.min(4, Math.max(0, d.level ?? 0));
                const cell = document.createElement('span');
                cell.className = `aspect-square w-full rounded-[2px] transition-transform duration-100 hover:scale-125 hover:ring-1 hover:ring-base-content/60 ${LEVELS[lvl]}`;
                const label = `${d.count} ${d.count === 1 ? 'contribution' : 'contributions'} on ${formatDate(d.date)}`;
                cell.setAttribute('title', label);
                cell.addEventListener('mouseenter', () => {
                    hoverEl.textContent = label;
                    hoverEl.classList.replace('text-base-content/45', 'text-base-content');
                });
                cell.addEventListener('mouseleave', () => {
                    hoverEl.textContent = 'hover a cell to inspect';
                    hoverEl.classList.replace('text-base-content', 'text-base-content/45');
                });
                frag.appendChild(cell);
            });

            grid.replaceChildren(frag);
        };

        const load = async () => {
            try {
                const cached = JSON.parse(localStorage.getItem(CACHE_KEY) || 'null');
                if (cached && Date.now() - cached.ts < CACHE_TTL && Array.isArray(cached.days)) {
                    render(cached.days);
                    return;
                }
            } catch (e) {}

            try {
                const res = await fetch(`https://github-contributions-api.jogruber.de/v4/${encodeURIComponent(USERNAME)}?y=${YEAR}`);
                if (!res.ok) throw new Error('fetch failed');
                const data = await res.json();
                if (Array.isArray(data.contributions)) {
                    render(data.contributions);
                    try {
                        localStorage.setItem(CACHE_KEY, JSON.stringify({ ts: Date.now(), days: data.contributions }));
                    } catch (e) {}
                }
            } catch (e) {
                totalEl.textContent = '—';
                hoverEl.textContent = 'unable to load live stats';
            }
        };

        load();
    })();
</script>
@endpush