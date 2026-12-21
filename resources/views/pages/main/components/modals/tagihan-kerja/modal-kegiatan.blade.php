<x-ui.smart-modal id="modal-kegiatan" class="max-w-2xl"
    @open-smart-modal.window="
        if ($event.detail.modalId !== 'modal-kegiatan') return;

        mode = $event.detail.mode ?? 'create';
        itemKey = $event.detail.key ?? null;

        let baseData = $event.detail.data || {};
        formData = {
            id_bidang: '{{ $bidang->id_bidang }}',
            nama_bidang: '{{ $bidang->nama_bidang }}',
            id_penanggung_jawab: '',
            nama_penanggung_jawab: '',
            tahun_kegiatan: '',
            rk_jpt: '',
            iki_jpt: '',
            nama_rk_kegiatan: '',
            ...baseData
        };

        // Sinkronkan state modal saat dibuka
    ">

    <form
        id="addKegiatanForm"
        :action="mode === 'edit'
            ? `/kegiatan/${itemKey}`
            : '{{ route('kegiatan.store', $bidang->slug) }}'"
        method="POST" class="grid grid-cols-1 gap-y-5">
        @csrf
        <template x-if="mode === 'edit'">
            @method('PUT')
        </template>
        <div class="relative flex h-[90vh] w-full max-w-[800px] flex-col overflow-hidden
                rounded-3xl bg-white dark:bg-gray-900 dark:border dark:border-gray-800">
            <!-- HEADER -->
            <div class="shrink-0 border-b border-gray-200 px-6 py-3 dark:border-gray-700">
                <h4 class="text-2xl font-semibold text-gray-800 dark:text-white"
                    x-text="mode === 'create' ? 'Tambah Kegiatan/RK Ketua' : 'Edit Kegiatan/RK Ketua'"></h4>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                    x-text="mode === 'create' ? 'Masukkan kegiatan yang baru' : 'Edit kegiatan yang sudah ada'"></p>
            </div>

            <!-- BODY (SCROLL DI SINI) -->
            <div class="flex-1 overflow-y-auto px-6 py-5 custom-scrollbar dark:bg-gray-900">
                {{-- ====== VALIDATION BANNER ====== --}}
                <div id="validationBannerKegiatan"
                    class="hidden rounded-xl border border-red-300 dark:border-red-500/40 bg-red-50 dark:bg-red-500/10 px-4 py-3">
                    <p class="text-sm font-medium text-red-700 dark:text-red-400 mb-1">
                        ⚠ Ada beberapa field yang belum diisi atau tidak valid:
                    </p>
                    <ul id="validationListKegiatan" class="list-disc pl-5 space-y-1"></ul>
                </div>
                {{-- ====== END VALIDATION BANNER ====== --}}

                <!-- Bidang Autocomplete Search Dropdown -->
                <div x-data="{
                    open: false,
                    highlightedIndex: -1,
                    search: '',

                    options: [
                        @foreach ($allBidangs as $b)
                            {
                                id: '{{ $b->id_bidang }}',
                                text: '{{ addslashes($b->nama_bidang) }}'
                            },
                        @endforeach
                    ],

                    get filteredOptions() {
                        if (!this.search) return this.options;
                        return this.options.filter(o =>
                            o.text.toLowerCase().includes(this.search.toLowerCase())
                        );
                    },

                    get selectText() {
                        if (!formData.id_bidang) return '-- Pilih Bidang --';
                        let opt = this.options.find(o => o.id == formData.id_bidang);
                        return opt ? opt.text : '-- Pilih Bidang --';
                    },

                    selectBidang(opt) {
                        formData.id_bidang = opt.id;
                        this.open = false;
                        this.search = '';
                        this.highlightedIndex = -1;
                    },

                    highlightNext() {
                        if (this.highlightedIndex < this.filteredOptions.length - 1) this.highlightedIndex++;
                    },

                    highlightPrev() {
                        if (this.highlightedIndex > 0) this.highlightedIndex--;
                    },

                    selectHighlighted() {
                        if (this.highlightedIndex >= 0) {
                            this.selectBidang(this.filteredOptions[this.highlightedIndex]);
                        }
                    }
                }">

                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Bidang <span class="text-red-500">*</span>
                    </label>

                    <input type="hidden" id="id_bidang" name="id_bidang" x-model="formData.id_bidang">

                    <div class="relative mb-4" @keydown.arrow-down.prevent="if(!open) open = true; else highlightNext()"
                        @keydown.arrow-up.prevent="highlightPrev()"
                        @keydown.enter.prevent="if(open) selectHighlighted(); else open = true"
                        @keydown.escape="open = false">

                        <button type="button"
                            @click="
                                open = !open;
                                if(open){
                                    search = '';
                                    highlightedIndex = -1;
                                }
                            "
                            @click.outside="open = false"
                            class="flex h-11 w-full items-center justify-between rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-800">

                            <span x-text="selectText" class="truncate"
                                :class="!formData.id_bidang ? 'text-gray-400' : 'text-gray-800 dark:text-gray-200'">
                            </span>

                            <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24">
                                <path stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                            </svg>
                        </button>

                        <div x-show="open" x-transition
                            class="absolute z-50 mt-1 w-full rounded-lg border bg-white shadow-lg dark:bg-gray-800 border-gray-200 dark:border-gray-700">

                            <div class="p-2 border-b border-gray-100 dark:border-gray-700">
                                <input type="text" x-model="search" placeholder="Cari bidang..."
                                    class="w-full px-3 py-2 text-sm rounded-md border focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:border-gray-600"
                                    @input="highlightedIndex = -1">
                            </div>

                            <div class="max-h-48 overflow-y-auto">
                                <template x-for="(opt, index) in filteredOptions" :key="opt.id">
                                    <button type="button" @click="selectBidang(opt)"
                                        class="w-full px-4 py-3 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-0"
                                        :class="highlightedIndex === index ? 'bg-gray-50 dark:bg-gray-700 text-blue-600' : 'text-gray-800 dark:text-gray-200'">
                                        <span x-text="opt.text"></span>
                                    </button>
                                </template>

                                <div x-show="filteredOptions.length === 0"
                                    class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 text-center">
                                    Tidak ditemukan
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Nama Ketua Tim --}}
                <div x-data="ketuaDropdown()"
                    @open-smart-modal.window="
                        if ($event.detail.modalId !== 'modal-kegiatan') return;
                        initFromModal($event.detail);
                    " class="mb-4">

                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Nama Ketua Tim <span class="text-red-500">*</span>
                    </label>

                    <!-- Hidden ID Pegawai (WAJIB buat submit) -->
                    <input type="hidden" id="id_penanggung_jawab" name="id_penanggung_jawab" x-model="selectedId">

                    <!-- Searchable Dropdown (Admin/Pimpinan bisa create & edit; Ketua Tim tetap terkunci) -->
                    <div class="relative"
                        @click.outside="open = false"
                        @keydown.arrow-down.prevent="if (canEdit) { if (!open) openDropdown(); else highlightNext(); }"
                        @keydown.arrow-up.prevent="if (canEdit && open) highlightPrev()"
                        @keydown.enter.prevent="if (canEdit) { if (open) selectHighlighted(); else openDropdown(); }"
                        @keydown.escape="open = false">

                        <button type="button"
                            id="ketua_select_btn"
                            :disabled="!canEdit"
                            @click="if (canEdit) { open ? (open = false) : openDropdown(); }"
                            class="flex h-11 w-full items-center justify-between rounded-lg border px-4 py-2.5 text-sm transition-colors"
                            :class="!canEdit
                                ? 'bg-gray-50 border-gray-300 text-gray-800 cursor-not-allowed dark:bg-gray-700/70 dark:border-gray-600 dark:text-gray-300'
                                : 'bg-white border-gray-300 text-gray-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200'">

                            <span x-text="selectText" class="truncate"
                                :class="!selectedId ? 'text-gray-400' : 'text-gray-800 dark:text-gray-200'">
                            </span>

                            <svg x-show="canEdit" class="h-5 w-5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                            </svg>
                        </button>

                        <!-- Dropdown Panel -->
                        <div x-show="open && canEdit"
                            x-transition
                            class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800">

                            <div class="p-2 border-b border-gray-100 dark:border-gray-700">
                                <input
                                    type="text"
                                    x-ref="ketuaSearchInput"
                                    x-model="search"
                                    @input="highlightedIndex = -1"
                                    @click.stop
                                    placeholder="Cari nama ketua tim..."
                                    class="w-full px-3 py-2 text-sm rounded-md border border-gray-300 bg-white text-gray-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-hidden dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                            </div>

                            <div class="max-h-52 overflow-y-auto" x-ref="ketuaListContainer">
                                <template x-if="filteredPegawais.length === 0">
                                    <div class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 text-center italic">
                                        Nama Ketua Tim tidak ditemukan
                                    </div>
                                </template>

                                <template x-for="(pegawai, index) in filteredPegawais" :key="pegawai.id_pegawai">
                                    <button type="button"
                                        @click="selectPegawai(pegawai)"
                                        class="flex w-full items-center justify-between px-4 py-3 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-b-0"
                                        :class="[
                                            highlightedIndex === index ? 'bg-gray-50 dark:bg-gray-700 text-blue-600 dark:text-blue-400' : 'text-gray-800 dark:text-gray-200',
                                            String(pegawai.id_pegawai) === String(selectedId) ? 'font-semibold bg-blue-50/50 dark:bg-blue-900/20' : ''
                                        ]">
                                        <span x-text="pegawai.nama_pegawai"></span>
                                        <svg x-show="String(pegawai.id_pegawai) === String(selectedId)" class="h-4 w-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tahun Kegiatan --}}
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Tahun Kegiatan <span class="text-red-500">*</span>
                    </label>
                    <input type="text" x-model="formData.tahun_kegiatan" name="tahun_kegiatan" id="tahun_kegiatan" placeholder="Contoh : 2026"
                        class="h-11 w-full mb-4 appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:placeholder:text-gray-500" />
                </div>

                {{-- Rencana JPT --}}
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Rencana JPT <span class="text-red-500">*</span>
                    </label>
                    <select id="rk_jpt" name="rk_jpt" x-model="formData.rk_jpt"
                        @change="
                            formData.iki_jpt = '';
                            loadIkiByRk(formData.rk_jpt, {})
                        "
                        class="h-11 w-full mb-4 appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <option value="" class="dark:text-gray-400">-- Pilih RK JPT --</option>
                        @foreach ($rkJpts as $rk)
                            <option value="{{ $rk->id }}" class="dark:text-gray-300">
                                {{ $rk->nama_rencana_jpt }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Indikator JPT --}}
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Indikator JPT <span class="text-red-500">*</span>
                    </label>
                    <input type="hidden" name="iki_jpt" id="iki_jpt_hidden">
                    <select id="iki_jpt"
                        @change="document.getElementById('iki_jpt_hidden').value = $event.target.value"
                        class="h-11 w-full mb-4 appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <option value="">-- Harap pilih RK JPT dulu --</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Nama Kegiatan <span class="text-red-500">*</span>
                    </label>
                    <input type="text" x-model="formData.nama_rk_kegiatan" name="nama_rk_kegiatan" id="nama_rk_kegiatan"
                        placeholder="Contoh : SNLIK2026"
                        class="h-11 w-full mb-4 appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:placeholder:text-gray-500" />
                </div>
            </div>

            <!-- FOOTER -->
            <div class="shrink-0 border-t border-gray-200 px-6 py-3 dark:border-gray-700">
                <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                    <button @click="open = false" type="button"
                        class="flex w-full justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 sm:w-auto dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">
                        Batal
                    </button>

                    <button x-show="mode === 'create'" id="saveKegiatanButton" type="button"
                        class="flex w-full justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 sm:w-auto">
                        Simpan Kegiatan
                    </button>

                    <button x-show="mode !== 'create'" id="updateKegiatanButton" type="button"
                        class="flex w-full justify-center rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 sm:w-auto dark:bg-brand-600 dark:hover:bg-brand-700">
                        Ubah Data Kegiatan
                    </button>
                </div>
            </div>
        </div>
    </form>
</x-ui.smart-modal>

<script>
    function ketuaDropdown() {
        @php
            $user = auth()->user();
            $filteredKetua = $ketuaTims;
            $canEditKetua = false;

            if ($user && method_exists($user, 'isActiveRole')) {
                if ($user->isActiveRole('Admin') || $user->isActiveRole('Pimpinan')) {
                    $filteredKetua = $ketuaTims;
                    $canEditKetua = true;
                } elseif ($user->isActiveRole('Ketua Tim')) {
                    $filteredKetua = $ketuaTims->filter(fn($p) => $p->id_pegawai == $user->id_pegawai);
                    $canEditKetua = false;
                }
            }
        @endphp

        return {
            open: false,
            search: '',
            selectedId: '',
            fallbackName: '',
            mode: 'create',
            highlightedIndex: -1,
            canEdit: @js($canEditKetua),

            ketuaTims: @js(
                $filteredKetua->unique('id_pegawai')->map(fn($p) => [
                    'id_pegawai'   => $p->id_pegawai,
                    'nama_pegawai' => $p->nama_pegawai
                ])->values()
            ),

            initFromModal(detail) {
                this.mode = detail.mode ?? 'create';
                this.open = false;
                this.search = '';
                this.highlightedIndex = -1;

                if (this.mode === 'edit') {
                    this.selectedId = String(detail.data?.id_penanggung_jawab ?? '');
                    this.fallbackName = detail.data?.nama_penanggung_jawab ?? '';
                } else if (!this.canEdit && this.ketuaTims.length >= 1) {
                    this.selectedId = String(this.ketuaTims[0].id_pegawai);
                    this.fallbackName = this.ketuaTims[0].nama_pegawai;
                } else {
                    this.selectedId = '';
                    this.fallbackName = '';
                }
            },

            openDropdown() {
                this.open = true;
                this.search = '';
                this.highlightedIndex = -1;
                this.$nextTick(() => {
                    this.$refs.ketuaSearchInput?.focus();
                });
            },

            get selectText() {
                if (!this.selectedId) return '-- Pilih Ketua Tim --';
                const opt = this.ketuaTims.find(p => String(p.id_pegawai) === String(this.selectedId));
                return opt ? opt.nama_pegawai : (this.fallbackName || '-- Pilih Ketua Tim --');
            },

            get filteredPegawais() {
                if (!this.search) return this.ketuaTims;

                const q = this.search.toLowerCase();
                return this.ketuaTims.filter(p =>
                    p.nama_pegawai.toLowerCase().includes(q)
                );
            },

            selectPegawai(p) {
                this.selectedId = String(p.id_pegawai);
                this.fallbackName = p.nama_pegawai;
                this.search = '';
                this.open = false;
                this.highlightedIndex = -1;
            },

            highlightNext() {
                if (this.highlightedIndex < this.filteredPegawais.length - 1) {
                    this.highlightedIndex++;
                    this.$nextTick(() => {
                        const container = this.$refs.ketuaListContainer;
                        const activeItem = container?.querySelectorAll('button')[this.highlightedIndex];
                        activeItem?.scrollIntoView({ block: 'nearest' });
                    });
                }
            },

            highlightPrev() {
                if (this.highlightedIndex > 0) {
                    this.highlightedIndex--;
                    this.$nextTick(() => {
                        const container = this.$refs.ketuaListContainer;
                        const activeItem = container?.querySelectorAll('button')[this.highlightedIndex];
                        activeItem?.scrollIntoView({ block: 'nearest' });
                    });
                }
            },

            selectHighlighted() {
                if (this.highlightedIndex >= 0 && this.filteredPegawais[this.highlightedIndex]) {
                    this.selectPegawai(this.filteredPegawais[this.highlightedIndex]);
                }
            }
        }
    }

    // VALIDASI FRONTEND
    function clearValidationKegiatan() {
        const modal = document.getElementById('modal-kegiatan');
        if (!modal) return;

        modal.querySelectorAll('.input-invalid').forEach(el => {
            el.classList.remove(
                'input-invalid',
                'border-red-500', 'dark:border-red-500',
                'bg-red-50', 'dark:bg-red-500/10'
            );
        });

        modal.querySelectorAll('.field-error-msg').forEach(el => {
            el.classList.add('hidden');
        });

        modal.querySelectorAll('.section-invalid').forEach(el => {
            el.classList.remove('section-invalid', 'border-red-400', 'dark:border-red-500/60');
        });

        const banner = document.getElementById('validationBannerKegiatan');
        if (banner) banner.classList.add('hidden');
    }

    function markInvalidKegiatan(el) {
        if (!el) return;
        el.classList.add(
            'input-invalid',
            'border-red-500', 'dark:border-red-500',
            'bg-red-50', 'dark:bg-red-500/10'
        );
    }

    function showFieldErrorKegiatan(el) {
        if (!el) return;
        el.classList.remove('hidden');
    }

    function validateFormKegiatan() {
        clearValidationKegiatan();
        const errors = [];

        function addError(message, focusEl, inputEl, errorMsgEl) {
            errors.push({ message, focusEl });
            if (inputEl) markInvalidKegiatan(inputEl);
            if (errorMsgEl) showFieldErrorKegiatan(errorMsgEl);
        }

        // --- 0. Bidang ---
        const bidangSelect = document.getElementById('id_bidang');
        const bidangFocusEl = bidangSelect
            ? bidangSelect.nextElementSibling?.querySelector('button') || bidangSelect
            : null;
        if (!bidangSelect?.value) {
            addError('Bidang wajib dipilih', bidangFocusEl, bidangFocusEl, null);
        }

        // --- 0.5. Nama Ketua Tim ---
        const ketuaIdInput = document.getElementById('id_penanggung_jawab');
        const ketuaSelectBtn = document.getElementById('ketua_select_btn');
        if (!ketuaIdInput?.value) {
            addError('Nama Ketua Tim wajib dipilih', ketuaSelectBtn || ketuaIdInput, ketuaSelectBtn, null);
        }

        // --- 1. Tahun ---
        const tahunKegiatan = document.getElementById('tahun_kegiatan');
        if (!tahunKegiatan?.value?.trim()) {
            addError('Tahun Kegiatan wajib diisi', tahunKegiatan, tahunKegiatan, null);
        } else if (isNaN(tahunKegiatan?.value?.trim())) {
            addError('Tahun Kegiatan harus berupa angka', tahunKegiatan, tahunKegiatan, null);
        }

        // --- 2. RK JPT ---
        const rkJptSelect = document.getElementById('rk_jpt');
        if (!rkJptSelect?.value) {
            addError('Rencana JPT wajib dipilih', rkJptSelect, rkJptSelect, null);
        }

        // --- 3. IKI JPT ---
        const ikiJptHidden = document.getElementById('iki_jpt_hidden');
        const ikiJptSelect = document.getElementById('iki_jpt');
        if (!ikiJptHidden?.value && !ikiJptSelect?.value) {
            addError('Indikator JPT wajib dipilih', ikiJptSelect, ikiJptSelect, null);
        }

        // --- 4. Nama Kegiatan ---
        const namaRKKegiatan = document.getElementById('nama_rk_kegiatan');
        if (!namaRKKegiatan?.value?.trim()) {
            addError('Nama Kegiatan wajib diisi', namaRKKegiatan, namaRKKegiatan, null);
        }

        return errors;
    }

    function showValidationKegiatanBanner(errors) {
        const banner = document.getElementById('validationBannerKegiatan');
        const list = document.getElementById('validationListKegiatan');
        if (!banner || !list) return;

        list.innerHTML = '';
        errors.forEach(err => {
            const li = document.createElement('li');
            li.textContent = err.message;
            li.className = 'text-xs text-red-600 dark:text-red-400 cursor-pointer hover:underline';
            if (err.focusEl) {
                li.onclick = () => {
                    err.focusEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    setTimeout(() => err.focusEl.focus(), 300);
                };
            }
            list.appendChild(li);
        });

        banner.classList.remove('hidden');
        banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function saveKegiatan(event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        const errors = validateFormKegiatan();
        if (errors.length > 0) {
            showValidationKegiatanBanner(errors);
            return;
        } else {
            confirmSaveKegiatan();
        }
    }

    function confirmSaveKegiatan() {
        const form = document.getElementById('addKegiatanForm');
        if (!form) {
            alert('Form tidak ditemukan');
            return;
        }
        form.submit();
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('saveKegiatanButton')?.addEventListener('click', saveKegiatan);
        document.getElementById('updateKegiatanButton')?.addEventListener('click', saveKegiatan);
        window.addEventListener('open-smart-modal', function(e) {
            if (e.detail?.modalId === 'modal-kegiatan') {
                clearValidationKegiatan();
            }
        });
    });
</script>
