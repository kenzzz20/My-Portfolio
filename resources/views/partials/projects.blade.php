<div
    x-data="{
        activeProject: null,
        activeShot: 0,
        resolveSrc(src) {
            if (!src || src.startsWith('http')) return src;
            const clean = src.replace(/^\/+/, '');
            const homeEl = document.querySelector('aside a[href], header a[href]');
            if (homeEl && homeEl.href) {
                try {
                    const rootUrl = new URL('.', homeEl.href);
                    return new URL(clean, rootUrl).href;
                } catch (e) {}
            }
            return clean;
        },
        openProject(project) {
            this.activeProject = project;
            this.activeShot = 0;
            this.$nextTick(() => {
                if (this.$refs.shotScroller) this.$refs.shotScroller.scrollTop = 0;
            });
        },
        switchShot(index) {
            this.activeShot = index;
            this.$nextTick(() => {
                if (this.$refs.shotScroller) this.$refs.shotScroller.scrollTop = 0;
            });
        },
        closeProject() {
            this.activeProject = null;
        }
    }"
    x-effect="document.body.classList.toggle('overflow-hidden', activeProject !== null)"
    @keydown.escape.window="closeProject()"
>
    {{-- Project Cards Grid --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($items as $p)
            @php
                // Plain relative path para sa modal JSON (walang http://127.0.0.1:8000)
                $shots = collect($p['screenshots'] ?? [['label' => 'Preview', 'src' => $p['image']]])
                    ->map(fn ($s) => [
                        'label' => $s['label'],
                        'src'   => str_starts_with($s['src'], 'http') ? $s['src'] : ltrim($s['src'], '/'),
                    ])
                    ->values()
                    ->all();

                $modalPayload = [
                    'title'       => $p['title'],
                    'desc'        => $p['desc'],
                    'overview'    => $p['overview'] ?? null,
                    'features'    => $p['features'] ?? [],
                    'tags'        => $p['tags'] ?? [],
                    'badge'       => $p['badge'] ?? null,
                    'demo'        => $p['demo'] ?? null,
                    'repo'        => $p['repo'] ?? '#',
                    'screenshots' => $shots,
                ];
            @endphp

            <article class="group card overflow-hidden rounded-xl border border-base-content/10 bg-base-200/40 shadow-none transition duration-300 hover:-translate-y-1 hover:border-base-content/25">
                <figure
                    @click="openProject({{ \Illuminate\Support\Js::from($modalPayload) }})"
                    class="relative aspect-video cursor-pointer overflow-hidden bg-base-200"
                >
                    <img
                        src="{{ str_starts_with($p['image'], 'http') ? $p['image'] : asset(ltrim($p['image'], '/')) }}"
                        alt="{{ $p['title'] }}"
                        loading="lazy"
                        class="h-full w-full object-cover transition duration-500 group-hover:scale-105"
                    >
                    @if (!empty($p['badge']))
                        <div class="badge badge-sm absolute bottom-3 left-3 border-white/15 bg-[#0f172a]/75 text-white backdrop-blur">{{ $p['badge'] }}</div>
                    @endif
                </figure>

                <div class="card-body p-5">
                    <h3
                        @click="openProject({{ \Illuminate\Support\Js::from($modalPayload) }})"
                        class="card-title cursor-pointer font-mono text-base text-base-content hover:underline"
                    >
                        {{ $p['title'] }}
                    </h3>
                    <p class="text-sm text-base-content/65">{{ $p['desc'] }}</p>

                    <div class="mt-1 flex flex-wrap gap-2">
                        @foreach ($p['tags'] as $t)
                            <span class="badge badge-sm badge-outline border-base-content/20 text-base-content/80">{{ $t }}</span>
                        @endforeach
                    </div>

                    <div class="card-actions mt-auto pt-3 font-mono text-sm">
                        <button
                            type="button"
                            @click="openProject({{ \Illuminate\Support\Js::from($modalPayload) }})"
                            class="link link-hover cursor-pointer text-base-content"
                        >
                            View Full Project ↗
                        </button>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Scrollable Project Preview Modal --}}
    <template x-teleport="body">
        <div
            x-show="activeProject !== null"
            x-transition.opacity.duration.200ms
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0f172a]/80 p-3 backdrop-blur-sm sm:p-6"
            @click.self="closeProject()"
        >
            <div
                x-show="activeProject !== null"
                x-transition.scale.95.duration.200ms
                class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-base-content/15 bg-base-100 shadow-2xl"
            >
                {{-- Modal Header --}}
                <div class="flex flex-col gap-3 border-b border-base-content/10 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex items-center justify-between gap-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-mono text-base font-bold text-base-content sm:text-lg" x-text="activeProject?.title"></h3>
                            <template x-if="activeProject?.badge">
                                <span class="badge badge-sm badge-neutral" x-text="activeProject.badge"></span>
                            </template>
                        </div>

                        {{-- Mobile Close Button --}}
                        <button
                            type="button"
                            @click="closeProject()"
                            aria-label="Close modal"
                            class="btn btn-sm btn-ghost btn-square font-mono text-base sm:hidden"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="flex items-center justify-between gap-2 sm:justify-end">
                        {{-- Screenshot Switcher Tabs --}}
                        <template x-if="activeProject && activeProject.screenshots.length > 1">
                            <div class="flex flex-wrap items-center gap-1 rounded-lg border border-base-content/10 bg-base-200/60 p-1">
                                <template x-for="(shot, idx) in activeProject.screenshots" :key="idx">
                                    <button
                                        type="button"
                                        @click="switchShot(idx)"
                                        :class="activeShot === idx
                                            ? 'bg-base-100 text-base-content shadow-xs font-semibold'
                                            : 'text-base-content/60 hover:text-base-content'"
                                        class="cursor-pointer rounded-md px-2.5 py-1 font-mono text-xs transition"
                                        x-text="shot.label"
                                    ></button>
                                </template>
                            </div>
                        </template>

                        {{-- Desktop Close Button --}}
                        <button
                            type="button"
                            @click="closeProject()"
                            aria-label="Close modal"
                            class="btn btn-sm btn-ghost btn-square hidden font-mono text-base sm:inline-flex"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                {{-- Modal Body (Scrollable Page & Details) --}}
                <div class="flex-1 space-y-6 overflow-y-auto p-4 sm:p-6">
                    {{-- Scrollable Full-Page Screenshot Frame --}}
                    <div class="overflow-hidden rounded-xl border border-base-content/15 bg-base-200/50">
                        <div class="flex items-center justify-between border-b border-base-content/10 bg-base-200/80 px-3.5 py-2 font-mono text-xs text-base-content/60">
                            <div class="flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-base-content/20"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-base-content/20"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-base-content/20"></span>
                                <span class="ml-2" x-text="activeProject?.screenshots[activeShot]?.label"></span>
                            </div>
                            <span class="hidden sm:inline">Scroll inside to view full page ↕</span>
                        </div>

                        <div
                            x-ref="shotScroller"
                            class="max-h-[60vh] overflow-y-auto scroll-smooth bg-base-300/30"
                        >
                            <template x-if="activeProject">
                                <img
                                    :src="resolveSrc(activeProject.screenshots[activeShot]?.src)"
                                    :alt="(activeProject.title || '') + ' - ' + (activeProject.screenshots[activeShot]?.label || '')"
                                    class="block h-auto w-full"
                                >
                            </template>
                        </div>
                    </div>

                    {{-- Project Overview & Features --}}
                    <div class="grid gap-6 md:grid-cols-3">
                        <div class="space-y-4 md:col-span-2">
                            <div>
                                <h4 class="mb-1.5 font-mono text-xs uppercase tracking-wider text-base-content/50">Overview</h4>
                                <p class="text-sm leading-relaxed text-base-content/80" x-text="activeProject?.overview || activeProject?.desc"></p>
                            </div>

                            <template x-if="activeProject?.features && activeProject.features.length">
                                <div>
                                    <h4 class="mb-2 font-mono text-xs uppercase tracking-wider text-base-content/50">Key Features</h4>
                                    <ul class="list-inside list-disc space-y-1 text-sm text-base-content/80">
                                        <template x-for="(feat, i) in activeProject.features" :key="i">
                                            <li x-text="feat"></li>
                                        </template>
                                    </ul>
                                </div>
                            </template>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <h4 class="mb-2 font-mono text-xs uppercase tracking-wider text-base-content/50">Tech Stack</h4>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="(tag, i) in activeProject?.tags" :key="i">
                                        <span class="badge badge-sm badge-outline border-base-content/20 text-base-content/80" x-text="tag"></span>
                                    </template>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2 pt-2 font-mono text-xs">
                                <template x-if="activeProject?.demo && activeProject.demo !== '#'">
                                    <a :href="activeProject.demo" target="_blank" rel="noopener" class="btn btn-sm btn-neutral">
                                        Live Demo ↗
                                    </a>
                                </template>
                                <template x-if="activeProject?.repo && activeProject.repo !== '#'">
                                    <a :href="activeProject.repo" target="_blank" rel="noopener" class="btn btn-sm btn-outline">
                                        GitHub ↗
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>