@php
    $isDemo = \App\Services\DemoModeService::isEnabled();
    $showBanner = $isDemo && config('demo.show_banner', true);
    $allowRoleSwitch = config('demo.allow_role_switch', true);
    $demoRoles = \App\Services\DemoModeService::availableRoles();
    $currentRole = auth()->user()?->active_role ?? config('demo.default_role', 'Pimpinan');
@endphp

@if ($showBanner)
    <div
        x-data="{
            collapsed: sessionStorage.getItem('pindang_demo_banner_collapsed') === 'true',
            toggleCollapse() {
                this.collapsed = !this.collapsed;
                sessionStorage.setItem('pindang_demo_banner_collapsed', this.collapsed ? 'true' : 'false');
            }
        }"
        class="mx-4 mt-4 md:mx-6 md:mt-5"
    >
        <div
            x-show="!collapsed"
            x-transition
            class="rounded-2xl border border-amber-200/90 bg-gradient-to-r from-amber-50 via-orange-50/70 to-amber-50 px-4 py-3 shadow-xs dark:border-amber-500/30 dark:bg-none dark:bg-amber-950/30"
        >
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex shrink-0 items-center gap-1.5 rounded-full bg-amber-500 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-white shadow-xs">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        Mode Demo • Read-Only
                    </span>
                    <div class="text-xs leading-relaxed text-amber-950/90 dark:text-amber-100/90">
                        <p class="font-semibold">
                            Akses Publik (Amati &amp; Tiru) — Hanya Lihat
                        </p>
                        <p class="text-amber-800/90 dark:text-amber-200/80">
                            Anda dapat menjelajahi seluruh menu, grafik, tabel, dan modal. Aksi tambah, ubah, hapus, dan kirim dinonaktifkan.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    @if ($allowRoleSwitch)
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-800 dark:text-amber-300">
                            Preview Role:
                        </span>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach ($demoRoles as $role)
                                <form method="POST" action="{{ route('demo.switch-role', $role) }}" data-demo-allow class="inline">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="rounded-lg px-2.5 py-1.5 text-xs font-semibold transition-all cursor-pointer {{ $currentRole === $role
                                            ? 'bg-amber-600 text-white shadow-xs dark:bg-amber-500 dark:text-gray-950'
                                            : 'border border-amber-300/80 bg-white/90 text-amber-900 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-gray-900/70 dark:text-amber-200 dark:hover:bg-amber-900/40' }}"
                                    >
                                        {{ $role }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @endif

                    <button
                        type="button"
                        @click="toggleCollapse()"
                        title="Sembunyikan banner demo"
                        class="ml-1 rounded-lg p-1.5 text-amber-700 hover:bg-amber-200/60 dark:text-amber-300 dark:hover:bg-amber-900/40"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div x-show="collapsed" x-cloak class="flex justify-end">
            <button
                type="button"
                @click="toggleCollapse()"
                class="inline-flex items-center gap-2 rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-900 shadow-xs hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-950/50 dark:text-amber-200"
            >
                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                Mode Demo ({{ $currentRole }}) • Tampilkan
            </button>
        </div>
    </div>
@endif
