<div wire:key="screen-presensi-qr"
                     wire:poll.15s.visible="refreshAttendance"
                     x-data="{ showFreezeConfirm: false, izinNoteModal: { open: false, nama: '', nip: '', catatan: '' } }"
                     class="space-y-6">

                    {{-- Meeting Selector Bar --}}
                    @include('livewire.admin.partials.meeting-selector-bar', ['selectorPrefix' => 'presensi'])
                    <div class="grid gap-5 xl:grid-cols-[730px_minmax(0,1fr)]">
                        {{-- Kartu Status Presensi & Sidang Aktif --}}
                        <section class="rounded-[14px] border border-senat-sidebarLine bg-white p-5 shadow-[0_3px_12px_0_rgba(13,26,41,0.07)] flex flex-col justify-between gap-6">
                            <div>
                                <h2 class="text-[20px] font-bold leading-snug text-senat-ink">
                                    {{ $liveMeeting['title'] ?? ($activeMeeting['title'] ?? 'Sidang Senat Akademik Polines') }}
                                </h2>
                                <p class="mt-2 text-[13px] text-senat-body">
                                    {{ $liveMeeting['room'] ?? ($activeMeeting['room'] ?? 'Ruang Sidang Utama') }} · {{ $liveMeeting['time'] ?? ($activeMeeting['time'] ?? '09:00 WIB') }}
                                </p>

                                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                                    <div class="rounded-[10px] bg-senat-surface px-3.5 py-3 border border-senat-line">
                                        <p class="text-[12px] font-medium text-senat-muted">Tanggal Sidang</p>
                                        <p class="mt-1 text-[15px] font-bold text-senat-ink">
                                            {{ !empty($liveMeeting['date']) ? \Illuminate\Support\Carbon::parse($liveMeeting['date'])->format('d M Y') : '—' }}
                                        </p>
                                    </div>
                                    <div class="rounded-[10px] bg-senat-surface px-3.5 py-3 border border-senat-line">
                                        <p class="text-[12px] font-medium text-senat-muted">Jenis Rapat</p>
                                        <p class="mt-1 text-[15px] font-bold text-senat-ink truncate" title="{{ $liveMeeting['type'] ?? ($liveMeeting['jenis_rapat'] ?? 'Rapat Pleno') }}">
                                            {{ $liveMeeting['type'] ?? ($liveMeeting['jenis_rapat'] ?? 'Rapat Pleno') }}
                                        </p>
                                    </div>
                                    <div class="rounded-[10px] bg-senat-surface px-3.5 py-3 border border-senat-line">
                                        <p class="text-[12px] font-medium text-senat-muted">Diundang</p>
                                        <p class="mt-1 text-[15px] font-bold text-senat-ink">
                                            {{ $liveKuorum['total_invited'] ?? count($liveAnggota) }} <span class="text-[12px] font-normal text-senat-body">anggota</span>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-4 border-t border-senat-sidebarLine">
                                <h3 class="text-[15px] font-semibold text-senat-ink">Rekap Kehadiran</h3>
                                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                    <div class="rounded-[10px] bg-[#eaf8f0] px-3.5 py-3 border border-emerald-100">
                                        <p class="text-[12px] font-medium text-senat-ink">Hadir tercatat</p>
                                        <p class="mt-1 text-[18px] font-bold text-senat-ink">
                                            {{ $liveKuorum['present_count'] ?? 0 }} <span class="text-[11px] font-normal text-senat-body">({{ $liveKuorum['present_percentage'] ?? 0 }}%)</span>
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-senat-muted">Peserta terverifikasi</p>
                                    </div>
                                    <div class="rounded-[10px] bg-[#fff4df] px-3.5 py-3 border border-amber-200">
                                        <p class="text-[12px] font-medium text-senat-ink">Menunggu validasi</p>
                                        <p class="mt-1 text-[18px] font-bold text-senat-ink">
                                            {{ $liveKuorum['menunggu_count'] ?? 0 }} <span class="text-[11px] font-normal text-senat-body">peserta</span>
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-senat-muted">Belum presensi</p>
                                    </div>
                                    <div class="rounded-[10px] bg-senat-badgeBg px-3.5 py-3 border border-senat-badgeLine">
                                        <p class="text-[12px] font-medium text-senat-ink">Izin</p>
                                        <p class="mt-1 text-[18px] font-bold text-senat-ink">
                                            {{ $liveKuorum['izin_count'] ?? 0 }} <span class="text-[11px] font-normal text-senat-body">peserta</span>
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-senat-muted">Tidak dihitung kuorum</p>
                                    </div>
                                    <div class="rounded-[10px] bg-[#fdecef] px-3.5 py-3 border border-rose-200">
                                        <p class="text-[12px] font-medium text-senat-ink">Tidak hadir</p>
                                        <p class="mt-1 text-[18px] font-bold text-senat-ink">
                                            {{ $liveKuorum['tidak_hadir_count'] ?? 0 }} <span class="text-[11px] font-normal text-senat-body">peserta</span>
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-senat-muted">Tanpa keterangan</p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        {{-- Status Kuorum (Figma 13D Right Column) --}}
                        <section class="rounded-[14px] border border-senat-sidebarLine bg-white p-5 shadow-[0_3px_12px_0_rgba(13,26,41,0.07)] flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between">
                                    <h2 class="text-[18px] font-bold text-senat-ink">Status Kuorum</h2>
                                    @if ($liveKuorum['is_kuorum'] ?? false)
                                        <x-senat.badge state="success">Memenuhi Kuorum</x-senat.badge>
                                    @else
                                        <x-senat.badge state="warning">Belum Kuorum</x-senat.badge>
                                    @endif
                                </div>
                                <p class="mt-1.5 text-[12px] text-senat-body">Angka diisi otomatis sesudah presensi disahkan.</p>

                                <dl class="mt-5 space-y-3">
                                    <div class="flex items-center justify-between gap-3 rounded-[10px] bg-senat-surface px-4 py-3.5">
                                        <dt class="text-[13px] font-medium text-senat-ink">Peserta terdaftar</dt>
                                        <dd class="text-[11px] font-mono font-bold text-senat-muted">{{ $liveKuorum['total_invited'] ?? 34 }} peserta</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 rounded-[10px] bg-[#eaf8f0] px-4 py-3.5">
                                        <dt class="text-[13px] font-medium text-senat-ink">Hadir tercatat</dt>
                                        <dd class="text-[11px] font-mono font-bold text-[#116a3c]">{{ $liveKuorum['present_count'] ?? 0 }} peserta ({{ $liveKuorum['present_percentage'] ?? 0 }}%)</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 rounded-[10px] bg-senat-surface px-4 py-3.5">
                                        <dt class="text-[13px] font-medium text-senat-ink">Ambang kuorum</dt>
                                        <dd class="text-[11px] font-mono font-bold text-senat-orange">{{ $liveKuorum['ambang_kuorum'] ?? 23 }} peserta (67%)</dd>
                                    </div>
                                </dl>

                                <p class="mt-4 text-[12px] leading-relaxed text-senat-body">
                                    Syarat sah putusan: kehadiran minimal 2/3 anggota aktif. Izin resmi tidak dihitung dalam kalkulasi kuorum.
                                </p>
                            </div>

                            <div class="mt-5 pt-3 border-t border-senat-sidebarLine">
                                <x-senat.button variant="primary" size="sm" type="button" class="w-full justify-center text-center" wire:click="select('Kuorum & Kehadiran Anggota')">
                                    Buka Lembar Kuorum &amp; Berita Acara ›
                                </x-senat.button>
                            </div>
                        </section>
                    </div>

                    {{-- PANEL QR PRESENSI INLINE (TANPA MODAL) --}}
                    <section wire:key="inline-qr-panel"
                             class="rounded-[14px] border border-senat-sidebarLine bg-white p-6 shadow-[0_3px_12px_0_rgba(13,26,41,0.07)]">
                        @if ($isPresensiOpen)
                            <div class="flex flex-col md:flex-row md:items-center gap-8">
                                {{-- Kanvas QR Code Besar + Kode Sesi di Bawahnya (Tanpa BG Biru) --}}
                                <div class="flex flex-col items-center justify-center shrink-0 gap-3">
                                    <div wire:ignore
                                         wire:key="qr-canvas-{{ $activeMeetingId }}-{{ md5($qrToken) }}"
                                         class="p-4 bg-white border border-senat-sidebarLine rounded-[14px] shadow-xs"
                                         x-data="{
                                             token: @js($qrToken),
                                             draw() {
                                                 this.$nextTick(() => {
                                                     const canvas = this.$refs.qrCanvas;
                                                     if (canvas && window.renderQrCode && this.token) {
                                                         window.renderQrCode(canvas, this.token, { width: 280, margin: 2 });
                                                     }
                                                 });
                                             }
                                         }"
                                         x-init="draw()"
                                         @qr-updated.window="token = $event.detail.token; draw()">
                                        <canvas x-ref="qrCanvas" class="max-w-full"></canvas>
                                    </div>
                                    <div class="rounded-lg bg-senat-surface border border-senat-line px-5 py-1.5 font-mono text-[20px] font-bold text-senat-primary tracking-wider text-center">
                                        {{ $sessionCode ?: 'PLN-892' }}
                                    </div>
                                </div>

                                {{-- Info Scan, Progress Kuorum & Aksi --}}
                                <div class="flex-1 min-w-0 space-y-5">
                                    <div>
                                        <x-senat.badge state="success">Aktif</x-senat.badge>
                                        <h3 class="mt-3 text-[20px] font-bold text-senat-ink">Pindai QR Presensi Sidang</h3>
                                        <p class="mt-1.5 text-[13px] leading-relaxed text-senat-body">
                                            Pindai kode QR atau masukkan kode manual untuk mencatat kehadiran sidang.
                                        </p>
                                    </div>

                                    {{-- Progress Kehadiran & Kuorum --}}
                                    @php
                                        $kuorumPercent = min(100, max(0, (float) ($liveKuorum['present_percentage'] ?? 0)));
                                        $presentCount = $liveKuorum['present_count'] ?? 0;
                                        $totalInvited = $liveKuorum['total_invited'] ?? count($liveAnggota);
                                    @endphp
                                    <div class="rounded-[12px] border border-senat-line bg-white p-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-[13px]">
                                            <span class="font-semibold text-senat-ink">Kehadiran &amp; Kuorum</span>
                                            <span class="font-medium text-senat-body">
                                                {{ $presentCount }} / {{ $totalInvited }} Peserta ({{ $liveKuorum['present_percentage'] ?? 0 }}%)
                                            </span>
                                        </div>
                                        <div class="mt-2.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full bg-[#3b66c4] transition-all duration-300"
                                                 style="width: {{ $kuorumPercent }}%"></div>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-3">
                                        <x-senat.button variant="secondary"
                                                        size="sm"
                                                        type="button"
                                                        wire:click="generateQrPresensi">
                                            ↻ Generate QR Baru
                                        </x-senat.button>
                                        <x-senat.button variant="primary"
                                                        size="sm"
                                                        type="button"
                                                        @click="showFreezeConfirm = true">
                                            Bekukan Presensi &amp; Kunci Kuorum
                                        </x-senat.button>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <x-senat.badge state="danger">Nonaktif</x-senat.badge>
                                    <h3 class="mt-2 text-[16px] font-bold text-senat-ink">Layar QR Presensi Sedang Dibekukan</h3>
                                    <p class="mt-1 text-[12.5px] text-senat-body">
                                        Sesi presensi sedang terkunci sehingga QR Code tidak dapat dipindai. Buka kembali sesi untuk menampilkan QR Code &amp; kode sesi aktif.
                                    </p>
                                </div>
                                <x-senat.button variant="primary"
                                                type="button"
                                                wire:click="generateQrPresensi">
                                    ↻ Buka Kembali Sesi &amp; Generate QR Baru
                                </x-senat.button>
                            </div>
                        @endif
                    </section>

                    {{-- TABEL ANGGOTA & VALIDASI PRESENSI SECARA LIVE --}}
                    <section class="rounded-[14px] border border-senat-sidebarLine bg-white p-5 shadow-[0_3px_12px_0_rgba(13,26,41,0.07)]">
                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-senat-sidebarLine pb-4">
                            <div>
                                <h3 class="text-[17px] font-bold text-senat-ink flex items-center gap-2">
                                    Daftar Kehadiran Anggota Sidang
                                    <span class="inline-flex items-center gap-1 text-[11px] font-normal text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-ping"></span> Live Sync
                                    </span>
                                </h3>
                                <p class="text-[12px] text-senat-muted mt-0.5">Admin dapat mengubah status kehadiran peserta secara langsung. Perubahan akan memiliki cap verifikasi Admin.</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                {{-- Filter status --}}
                                <div class="flex items-center gap-1.5 bg-senat-surface p-1 rounded-lg border border-senat-line text-xs">
                                @foreach (['semua' => 'Semua', 'hadir' => 'Hadir', 'izin' => 'Izin', 'tidak_hadir' => 'Tidak Hadir', 'menunggu' => 'Menunggu'] as $fKey => $fLabel)
                                    <button type="button"
                                            wire:key="filter-tab-{{ $fKey }}"
                                            wire:click="$set('filterKehadiran', '{{ $fKey }}')"
                                            class="px-3 py-1 rounded-md text-[11px] font-semibold transition-colors {{ $filterKehadiran === $fKey ? 'bg-white shadow text-senat-primary font-bold' : 'text-senat-muted hover:text-senat-ink' }}">
                                        {{ $fLabel }}
                                    </button>
                                @endforeach
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <button type="button"
                                            wire:click="exportExcel"
                                            class="inline-flex items-center justify-center h-8 px-3 rounded-lg text-[11px] font-semibold bg-[#116a3c] text-white hover:bg-[#0d542f] transition-colors shadow-xs"
                                            title="Unduh Rekap Kehadiran Sidang ke Excel (.xls)">
                                        <span>Ekspor Excel (.xls)</span>
                                    </button>
                                    <button type="button"
                                            wire:click="exportCsv"
                                            class="inline-flex items-center justify-center h-8 px-3 rounded-lg text-[11px] font-semibold bg-[#116a3c] text-white hover:bg-[#0d542f] transition-colors shadow-xs"
                                            title="Unduh format CSV">
                                        <span>Ekspor CSV</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Tabel Data --}}
                        <div class="mt-4 overflow-x-auto md:overflow-visible">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="bg-senat-surface text-senat-muted uppercase tracking-wider text-[10px] border-b border-senat-line font-bold">
                                        <th class="py-2.5 px-3">No</th>
                                        <th class="py-2.5 px-3">Anggota Senat</th>
                                        <th class="py-2.5 px-3">Status Kehadiran</th>
                                        <th class="py-2.5 px-3">Waktu &amp; Metode</th>
                                        <th class="py-2.5 px-3">Catatan / Verifikasi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-senat-line">
                                    @forelse ($filteredAnggota as $idx => $a)
                                        @php
                                            $status = $a['status_kehadiran'] ?? 'menunggu';
                                            $statusUi = match ($status) {
                                                'hadir' => [
                                                    'label' => 'Hadir',
                                                    'pill' => 'bg-[#eaf8f0] text-[#116a3c] border-[#bbf0d2] hover:bg-[#dcf4e6]',
                                                    'dot' => 'bg-[#16a34a]',
                                                ],
                                                'izin' => [
                                                    'label' => 'Izin',
                                                    'pill' => 'bg-senat-badgeBg text-senat-link border-senat-badgeLine hover:bg-blue-100/70',
                                                    'dot' => 'bg-senat-link',
                                                ],
                                                'tidak_hadir' => [
                                                    'label' => 'Tidak Hadir',
                                                    'pill' => 'bg-[#fdecef] text-[#991b1b] border-[#fca5a5] hover:bg-rose-100',
                                                    'dot' => 'bg-[#dc2626]',
                                                ],
                                                default => [
                                                    'label' => 'Menunggu',
                                                    'pill' => 'bg-slate-100 text-senat-muted border-slate-200 hover:bg-slate-200/70',
                                                    'dot' => 'bg-slate-400',
                                                ],
                                            };
                                        @endphp
                                        <tr wire:key="row-member-{{ $a['id_user'] }}"
                                            class="hover:bg-senat-surface/60 transition-colors {{ $status === 'hadir' ? 'bg-[#eaf8f0]/30' : '' }}">
                                            <td class="py-3 px-3 font-mono text-senat-muted">{{ $idx + 1 }}</td>
                                            <td class="py-3 px-3">
                                                <div class="font-bold text-senat-ink text-[13px]">{{ $a['nama'] }}</div>
                                                <div class="text-[11px] font-mono text-senat-muted">NIP/ID: {{ $a['nim_nip'] }}</div>
                                            </td>
                                            <td class="py-3 px-3">
                                                <div class="relative inline-block text-left"
                                                     wire:key="status-dropdown-{{ $a['id_user'] }}"
                                                     x-data="{ openStatus: false }"
                                                     @click.outside="openStatus = false"
                                                     @keydown.escape.window="openStatus = false">
                                                    <button type="button"
                                                            @click="openStatus = !openStatus"
                                                            :aria-expanded="openStatus"
                                                            title="Klik untuk ubah status kehadiran (Admin)"
                                                            class="inline-flex w-[120px] items-center justify-between gap-1 whitespace-nowrap rounded-full border px-2.5 py-0.5 text-[9.5px] font-bold uppercase tracking-normal transition-colors cursor-pointer {{ $statusUi['pill'] }}">
                                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap">
                                                            <span class="h-1.5 w-1.5 rounded-full shrink-0 {{ $statusUi['dot'] }}"></span>
                                                            <span>{{ $statusUi['label'] }}</span>
                                                        </span>
                                                        <svg class="h-3 w-3 shrink-0 opacity-70 transition-transform duration-150"
                                                             :class="openStatus ? 'rotate-180' : ''"
                                                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                                        </svg>
                                                    </button>

                                                    <div x-show="openStatus"
                                                         x-cloak
                                                         x-transition.opacity.duration.120ms
                                                         class="absolute left-0 z-30 mt-1.5 w-44 rounded-xl border border-senat-sidebarLine bg-white p-1 shadow-xl">
                                                        <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-senat-muted border-b border-senat-line/60 mb-1">
                                                            Edit Status (Admin)
                                                        </div>

                                                        <button type="button"
                                                                wire:key="btn-act-hadir-{{ $a['id_user'] }}"
                                                                wire:click="validateMember({{ $a['id_user'] }}, 'hadir')"
                                                                wire:loading.attr="disabled"
                                                                wire:target="validateMember"
                                                                @click="openStatus = false"
                                                                @disabled($status === 'hadir')
                                                                class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-[12px] transition {{ $status === 'hadir' ? 'bg-[#eaf8f0] text-[#116a3c] font-bold cursor-default' : 'text-senat-ink hover:bg-[#f0fdf4] hover:text-[#116a3c]' }}">
                                                            <span class="inline-flex items-center gap-2">
                                                                <span class="h-2 w-2 rounded-full bg-[#16a34a]"></span>
                                                                Hadir
                                                            </span>
                                                            @if ($status === 'hadir')
                                                                <span>✓</span>
                                                            @endif
                                                        </button>

                                                        <button type="button"
                                                                wire:key="btn-act-izin-{{ $a['id_user'] }}"
                                                                wire:click="validateMember({{ $a['id_user'] }}, 'izin')"
                                                                wire:loading.attr="disabled"
                                                                wire:target="validateMember"
                                                                @click="openStatus = false"
                                                                @disabled($status === 'izin')
                                                                class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-[12px] transition {{ $status === 'izin' ? 'bg-senat-badgeBg text-senat-link font-bold cursor-default' : 'text-senat-ink hover:bg-senat-badgeBg/60 hover:text-senat-link' }}">
                                                            <span class="inline-flex items-center gap-2">
                                                                <span class="h-2 w-2 rounded-full bg-senat-link"></span>
                                                                Izin
                                                            </span>
                                                            @if ($status === 'izin')
                                                                <span>✓</span>
                                                            @endif
                                                        </button>

                                                        <button type="button"
                                                                wire:key="btn-act-alpa-{{ $a['id_user'] }}"
                                                                wire:click="validateMember({{ $a['id_user'] }}, 'tidak_hadir')"
                                                                wire:loading.attr="disabled"
                                                                wire:target="validateMember"
                                                                @click="openStatus = false"
                                                                @disabled($status === 'tidak_hadir')
                                                                class="flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-[12px] transition {{ $status === 'tidak_hadir' ? 'bg-[#fdecef] text-[#991b1b] font-bold cursor-default' : 'text-senat-ink hover:bg-[#fef2f2] hover:text-[#991b1b]' }}">
                                                            <span class="inline-flex items-center gap-2">
                                                                <span class="h-2 w-2 rounded-full bg-[#dc2626]"></span>
                                                                Tidak Hadir
                                                            </span>
                                                            @if ($status === 'tidak_hadir')
                                                                <span>✓</span>
                                                            @endif
                                                        </button>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3 px-3">
                                                @php
                                                    $rawMetode = strtolower((string) ($a['metode_presensi'] ?? ''));
                                                    $displayWaktu = $a['waktu_presensi'] ?: (($rawMetode !== '' || !empty($a['is_edited_by_admin'])) ? ($a['waktu_update'] ?? null) : null);
                                                    $displayMetode = match ($rawMetode) {
                                                        'qr_scan' => 'Scan QR',
                                                        'token_input' => 'Kode Sesi',
                                                        'izin_mandiri' => $status === 'izin' ? 'Mandiri' : 'Kode / QR',
                                                        'manual_admin' => 'Manual Admin',
                                                        default => !empty($a['is_edited_by_admin'])
                                                            ? 'Manual Admin'
                                                            : ($status === 'izin' ? 'Mandiri' : ($status === 'hadir' ? 'Kode / QR' : '')),
                                                    };
                                                @endphp
                                                @if ($displayWaktu || $displayMetode !== '' || !empty($a['is_edited_by_admin']))
                                                    @if ($displayWaktu)
                                                        <span class="font-mono text-senat-ink font-semibold text-[12px]">{{ $displayWaktu }} WIB</span>
                                                    @endif
                                                    @if ($displayMetode !== '')
                                                        <div class="text-[10.5px] text-senat-muted">
                                                            {{ $displayMetode }}
                                                        </div>
                                                    @endif
                                                @else
                                                    <span class="text-senat-muted text-[11px]">—</span>
                                                @endif
                                            </td>
                                            <td class="py-3 px-3">
                                                @php
                                                    $rawCatatan = (string) ($a['catatan_admin'] ?? '');
                                                    $izinReason = trim((string) preg_replace('/^Izin:\s*/i', '', $rawCatatan));
                                                @endphp
                                                @if ($status === 'izin')
                                                    <button type="button"
                                                            @click="izinNoteModal = { open: true, nama: @js($a['nama']), nip: @js($a['nim_nip']), catatan: @js($izinReason !== '' ? $izinReason : 'Anggota tercatat Izin (tanpa keterangan tambahan).') }"
                                                            class="text-[12px] font-medium text-senat-link underline hover:text-senat-primary transition-colors cursor-pointer">
                                                        Lihat pesan
                                                    </button>
                                                @elseif ($status === 'hadir' && empty($a['is_edited_by_admin']))
                                                    <span class="text-[11px] text-senat-muted">Otomatis</span>
                                                @else
                                                    <span class="text-[11px] text-senat-muted">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr wire:key="empty-table-row">
                                            <td colspan="5" class="py-8 text-center text-senat-muted">
                                                Tidak ada anggota yang sesuai dengan filter kehadiran.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- MODAL KONFIRMASI BEKUKAN PRESENSI --}}
                    <div x-show="showFreezeConfirm"
                         x-cloak
                         x-transition.opacity.duration.150ms
                         @keydown.escape.window="showFreezeConfirm = false"
                         @click.self="showFreezeConfirm = false"
                         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
                         role="dialog"
                         aria-modal="true"
                         aria-labelledby="freeze-confirm-title">
                        <div class="w-full max-w-md rounded-2xl border border-senat-sidebarLine bg-white p-6 shadow-2xl"
                             @click.stop>
                            <div class="flex items-start gap-4">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 id="freeze-confirm-title" class="text-[17px] font-bold text-senat-ink">
                                        Bekukan Sesi Presensi?
                                    </h3>
                                    <p class="mt-1.5 text-[13px] leading-relaxed text-senat-body">
                                        QR Code akan langsung kedaluwarsa dan status kuorum akan dikunci untuk berita acara. Anggota tidak dapat melakukan scan mandiri kecuali sesi dibuka kembali.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-senat-sidebarLine pt-4">
                                <x-senat.button variant="secondary"
                                                size="sm"
                                                type="button"
                                                @click="showFreezeConfirm = false">
                                    Batal
                                </x-senat.button>
                                <x-senat.button variant="primary"
                                                size="sm"
                                                type="button"
                                                @click="showFreezeConfirm = false; $wire.freezePresensi()">
                                    Ya, Bekukan &amp; Kunci Kuorum
                                </x-senat.button>
                            </div>
                        </div>
                    </div>

                    {{-- MODAL LIHAT PESAN IZIN ANGGOTA --}}
                    <div x-show="izinNoteModal.open"
                         x-cloak
                         x-transition.opacity.duration.150ms
                         @keydown.escape.window="izinNoteModal.open = false"
                         @click.self="izinNoteModal.open = false"
                         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
                         role="dialog"
                         aria-modal="true"
                         aria-labelledby="izin-note-modal-title">
                        <div class="w-full max-w-md rounded-2xl border border-senat-sidebarLine bg-white p-6 shadow-2xl"
                             @click.stop>
                            <div class="flex items-start justify-between gap-3 border-b border-senat-sidebarLine pb-3">
                                <div>
                                    <h3 id="izin-note-modal-title" class="text-[17px] font-bold text-senat-ink">
                                        Keterangan Izin Anggota
                                    </h3>
                                    <p class="mt-0.5 text-[12px] text-senat-muted">
                                        <span class="font-semibold text-senat-ink" x-text="izinNoteModal.nama"></span>
                                        <span> · NIP/ID: </span>
                                        <span class="font-mono" x-text="izinNoteModal.nip"></span>
                                    </p>
                                </div>
                                <button type="button"
                                        @click="izinNoteModal.open = false"
                                        class="rounded-lg p-1 text-senat-muted hover:bg-slate-100 hover:text-senat-ink"
                                        aria-label="Tutup">✕</button>
                            </div>

                            <div class="mt-4 rounded-xl border border-senat-line bg-senat-surface p-4">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-senat-muted">Alasan / Pesan Izin:</p>
                                <p class="mt-1.5 text-[13.5px] leading-relaxed text-senat-ink whitespace-pre-line" x-text="izinNoteModal.catatan"></p>
                            </div>

                            <div class="mt-5 flex justify-end border-t border-senat-sidebarLine pt-4">
                                <x-senat.button variant="primary"
                                                size="sm"
                                                type="button"
                                                @click="izinNoteModal.open = false">
                                    Tutup
                                </x-senat.button>
                            </div>
                        </div>
                    </div>
                </div>
