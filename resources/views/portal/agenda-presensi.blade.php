@push('head')
<style>
    #qr-reader {
        width: 100% !important;
        height: 100% !important;
        border: none !important;
        background: #000;
    }
    #qr-reader video {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 8px;
    }
    #qr-reader__scan_region {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    #qr-reader__scan_region img {
        display: none !important;
    }
</style>
@endpush

@extends('layouts.portal')

@section('title', 'Presensi Rapat — ' . ($meeting['title'] ?? 'Agenda Sidang'))

@section('content')
@php
    $bulanId = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
    $tanggalPanjang = function (string $value) use ($bulanId, $hari): string {
        $ts = strtotime($value);
        return $ts ? $hari[date('l', $ts)] . ', ' . date('j', $ts) . ' ' . $bulanId[(int) date('n', $ts)] . ' ' . date('Y', $ts) : $value;
    };

    $initialStatus = strtolower((string) ($myAttendance['status_kehadiran'] ?? 'menunggu'));
    $initialWaktu = $myAttendance['waktu_presensi'] ?? '';
    $initialCatatan = $myAttendance['catatan_admin'] ?? '';
    $isOpen = (bool) ($meeting['is_presensi_open'] ?? false);
@endphp

<div class="mx-auto w-full max-w-[1116px] space-y-5" x-data="agendaPresensiScanner()">

    {{-- Navigasi Kembali --}}
    <div>
        <a href="{{ route('portal.agenda') }}"
           class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-senat-link hover:underline">
            <span aria-hidden="true">‹</span>
            <span>Kembali ke Agenda &amp; Presensi</span>
        </a>
    </div>

    {{-- Keterangan Agenda Rapat --}}
    <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <x-senat.badge state="neutral" :dot="false">{{ $meeting['type'] ?? 'Rapat' }}</x-senat.badge>
                    @if ($isOpen)
                        <x-senat.badge state="success">Sesi Presensi Dibuka</x-senat.badge>
                    @else
                        <x-senat.badge state="warning">Sesi Presensi Belum Dibuka / Terkunci</x-senat.badge>
                    @endif
                </div>
                <h1 class="mt-2.5 text-[22px] font-bold leading-snug text-senat-ink">{{ $meeting['title'] ?? 'Agenda Rapat' }}</h1>
            </div>
        </div>

        <dl class="mt-4 grid grid-cols-1 gap-3 border-t border-senat-line pt-4 sm:grid-cols-3">
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-wider text-senat-muted">Tanggal &amp; Waktu</dt>
                <dd class="mt-1 text-[13px] font-semibold text-senat-ink">
                    {{ $tanggalPanjang((string) ($meeting['date'] ?? date('Y-m-d'))) }} · {{ $meeting['time'] ?? '09:00 WIB' }}
                </dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-wider text-senat-muted">Lokasi / Ruangan</dt>
                <dd class="mt-1 text-[13px] font-semibold text-senat-ink">{{ $meeting['room'] ?? 'Ruang Sidang Senat Polines' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-wider text-senat-muted">Kehadiran Rapat</dt>
                <dd class="mt-1 text-[13px] font-semibold text-senat-ink tabular-nums">
                    {{ $meeting['present_count'] ?? 0 }} / {{ $meeting['total_invited'] ?? 0 }} Anggota Hadir
                </dd>
            </div>
        </dl>
    </section>

    {{-- Panel Utama Scanner & Presensi --}}
    <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        {{-- Banner sukses jika sudah hadir --}}
        <div x-show="attendanceStatus === 'hadir'"
             @if ($initialStatus !== 'hadir') x-cloak @endif
             style="{{ $initialStatus === 'hadir' ? '' : 'display: none;' }}"
             class="rounded-xl bg-emerald-50 border border-emerald-200 p-6 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 text-xl font-bold mb-3">✓</div>
            <h2 class="text-base font-bold text-emerald-900">Presensi Berhasil Tercatat</h2>
            <p class="text-xs text-emerald-700 mt-1">
                Tercatat atas nama <strong class="font-semibold">{{ $currentMember['name'] ?? 'Anggota Senat' }}</strong>
                <span x-show="waktuHadir" @if (empty($initialWaktu)) x-cloak @endif>pada pukul <span class="font-mono font-bold" x-text="waktuHadir">{{ $initialWaktu }}</span> WIB</span>.
            </p>
            <p class="text-[11px] text-emerald-600 mt-1">Status kehadiran Anda telah tersinkronkan ke monitor kuorum Sekretariat Senat.</p>
        </div>

        <div x-show="attendanceStatus !== 'hadir'"
             @if ($initialStatus === 'hadir') x-cloak @endif
             style="{{ $initialStatus === 'hadir' ? 'display: none;' : '' }}"
             class="grid grid-cols-1 gap-6 lg:grid-cols-[400px_1fr] lg:items-stretch">
            {{-- Camera Scanner Container --}}
            <div>
                <div class="relative h-full flex flex-col overflow-hidden rounded-[12px] bg-[#0d1b2d] border border-slate-700 shadow-md">
                    <div class="flex items-center justify-between px-4 py-3 bg-[#0d1b2d]/90 border-b border-slate-700/60 z-10 shrink-0">
                        <span class="rounded-full px-3 py-1 text-[10px] font-bold tracking-[0.06em]"
                              :class="kamera ? 'bg-emerald-950 text-emerald-400 border border-emerald-700' : 'bg-slate-800 text-slate-400'">
                            <span x-text="kamera ? '● PEMINDAI KAMERA AKTIF' : '○ KAMERA NONAKTIF'"></span>
                        </span>
                        <span class="text-[11px] text-slate-400 font-mono truncate max-w-[170px]">{{ $currentMember['name'] ?? 'Anggota' }}</span>
                    </div>

                    <div class="relative aspect-[4/3] w-full flex-1 flex items-center justify-center bg-black overflow-hidden">
                        <div id="qr-reader" class="w-full h-full" x-show="kamera"></div>

                        <div x-show="!kamera" class="flex flex-col items-center justify-center p-6 text-center text-white">
                            <div class="h-14 w-14 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 mb-3 border border-slate-700">
                                <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            </div>
                            <p class="text-sm font-semibold text-slate-200">Kamera Scanner Presensi</p>
                            <p class="text-xs text-slate-400 mt-1 max-w-[260px]">Arahkan kamera ke kode QR presensi sidang.</p>

                            <div class="mt-4">
                                <x-senat.button variant="primary" size="sm" type="button" @click="startCamera()">
                                    Buka Kamera Live
                                </x-senat.button>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between px-4 py-2.5 bg-[#0d1b2d] border-t border-slate-700/60 shrink-0" x-show="kamera">
                        <span class="text-[11px] text-slate-300">Posisikan QR di dalam area bidik</span>
                        <button type="button" @click="stopCamera()"
                                class="rounded bg-slate-800 px-3 py-1 text-[11px] font-semibold text-slate-200 hover:bg-slate-700">
                            Tutup Kamera
                        </button>
                    </div>
                </div>
            </div>

            {{-- Controls, Manual Input & Status --}}
            <div class="flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-[18px] font-bold text-senat-ink">Presensi Sidang Elektronik</h2>
                            <p class="text-xs text-senat-muted mt-0.5">Identitas: <strong class="text-senat-primary">{{ $currentMember['name'] ?? 'Anggota Senat' }}</strong></p>
                        </div>
                        <x-senat.badge state="info" :dot="false">Akun Terverifikasi</x-senat.badge>
                    </div>

                    <div x-show="statusMessage" x-cloak class="rounded-lg p-3 text-xs font-medium"
                         :class="{
                             'bg-blue-50 text-blue-800 border border-blue-200': scanStatus === 'scanning' || scanStatus === 'submitting',
                             'bg-emerald-50 text-emerald-800 border border-emerald-200': scanStatus === 'success',
                             'bg-rose-50 text-rose-800 border border-rose-200': scanStatus === 'error'
                         }">
                        <div class="flex items-center gap-2">
                            <span x-show="scanStatus === 'submitting'" class="h-3 w-3 animate-spin rounded-full border-2 border-blue-600 border-t-transparent"></span>
                            <span x-text="statusMessage"></span>
                        </div>
                    </div>

                    {{-- Input Manual Kode Sesi --}}
                    <div class="rounded-xl border border-senat-line bg-white p-4">
                        <label for="sessionCodeInput" class="block text-[11px] font-bold uppercase tracking-wider text-senat-ink">
                            Tidak dapat memindai kamera? Masukkan Kode Sesi:
                        </label>
                        <p class="text-[11px] text-senat-muted mt-0.5">Masukkan kode sesi yang tertera di layar (misal: PLN-892)</p>
                        <div class="mt-2.5 flex flex-wrap items-center gap-2">
                            <input id="sessionCodeInput" type="text" x-model="kode" maxlength="10"
                                   placeholder="Contoh: PLN-892"
                                   @keydown.enter.prevent="submitManualCode()"
                                   class="h-10 flex-1 min-w-[180px] rounded-lg border border-[#9fb3c8] px-3 font-mono text-sm uppercase font-bold text-senat-ink placeholder:text-senat-muted placeholder:font-normal focus:border-senat-link focus:outline-none focus:ring-2 focus:ring-senat-badgeBg">
                            <x-senat.button variant="primary" type="button" @click="submitManualCode()" ::disabled="scanStatus === 'submitting'">
                                Verifikasi Kode Sesi
                            </x-senat.button>
                        </div>
                    </div>
                </div>

                {{-- Status & Ajukan Izin --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-senat-line bg-white p-3.5">
                        <template x-if="attendanceStatus === 'izin'">
                            <div>
                                <x-senat.badge state="info" :dot="false">Izin Tercatat</x-senat.badge>
                                <p class="mt-2.5 text-[11px] leading-relaxed text-senat-muted" x-text="catatanAdmin || 'Pengajuan izin Anda telah dicatat pada agenda ini.'"></p>
                            </div>
                        </template>
                        <template x-if="attendanceStatus === 'tidak_hadir'">
                            <div>
                                <x-senat.badge state="danger" :dot="false">Tidak Hadir</x-senat.badge>
                                <p class="mt-2.5 text-[11px] leading-relaxed text-senat-muted">Status kehadiran tercatat Tidak Hadir.</p>
                            </div>
                        </template>
                        <template x-if="attendanceStatus !== 'izin' && attendanceStatus !== 'tidak_hadir'">
                            <div>
                                <x-senat.badge state="warning" :dot="false">Belum presensi</x-senat.badge>
                                <p class="mt-2.5 text-[11px] leading-relaxed text-senat-muted">
                                    Setelah QR/kode valid, status agenda berubah menjadi Hadir dan waktu check-in dicatat.
                                </p>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-col justify-between gap-2.5 rounded-xl border border-senat-line bg-white p-3.5">
                        <div>
                            <p class="text-[12px] font-semibold text-senat-ink">Tidak dapat hadir?</p>
                            @if ($canSubmitIzin ?? false)
                                <p class="mt-1 text-[11px] leading-relaxed text-senat-muted">
                                    Ajukan alasan ketidakhadiran Anda untuk agenda rapat ini.
                                </p>
                            @else
                                <p class="mt-1 text-[11px] leading-relaxed text-amber-700">
                                    {{ $izinBlockedReason ?? 'Pengajuan izin hanya tersedia ketika jadwal rapat sudah dimulai.' }}
                                </p>
                            @endif
                        </div>
                        <div>
                            @if ($canSubmitIzin ?? false)
                                <x-senat.button size="sm" variant="secondary" type="button" @click="showIzinModal = true">
                                    Ajukan Izin
                                </x-senat.button>
                            @else
                                <x-senat.button size="sm" variant="secondary" type="button" disabled class="opacity-50 cursor-not-allowed">
                                    Ajukan Izin
                                </x-senat.button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Modal Ajukan Izin --}}
    <div x-show="showIzinModal"
         x-cloak
         x-transition.opacity.duration.150ms
         @keydown.escape.window="showIzinModal = false"
         @click.self="showIzinModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="izin-modal-title">
        <div class="w-full max-w-md rounded-2xl border border-senat-line bg-white p-6 shadow-2xl" @click.stop>
            <div class="flex items-center justify-between border-b border-senat-line pb-3">
                <h3 id="izin-modal-title" class="text-[17px] font-bold text-senat-ink">Ajukan Izin Rapat</h3>
                <button type="button" @click="showIzinModal = false" class="rounded-lg p-1 text-senat-muted hover:bg-slate-100 hover:text-senat-ink" aria-label="Tutup">✕</button>
            </div>

            <div class="mt-4 space-y-3">
                <p class="text-[12px] text-senat-body">
                    Agenda: <strong class="text-senat-ink">{{ $meeting['title'] ?? 'Agenda Rapat' }}</strong>
                </p>
                <div>
                    <label for="izinAlasanInput" class="block text-[11.5px] font-semibold text-senat-ink mb-1.5">Alasan Ketidakhadiran</label>
                    <textarea id="izinAlasanInput"
                              rows="3"
                              x-model="izinAlasan"
                              maxlength="255"
                              placeholder="Contoh: Sedang menjalankan tugas dinas luar kota."
                              class="w-full rounded-xl border border-[#9fb3c8] p-3 text-[13px] text-senat-ink placeholder:text-senat-muted focus:border-senat-link focus:outline-none focus:ring-2 focus:ring-senat-badgeBg"></textarea>
                    <p x-show="izinError" x-cloak class="mt-1 text-[11.5px] text-rose-600" x-text="izinError"></p>
                </div>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2.5 border-t border-senat-line pt-4">
                <x-senat.button variant="secondary" size="sm" type="button" @click="showIzinModal = false">
                    Batal
                </x-senat.button>
                <x-senat.button variant="primary" size="sm" type="button" @click="submitIzin()" ::disabled="izinSubmitting">
                    <span x-text="izinSubmitting ? 'Mengirim...' : 'Kirim Pengajuan Izin'"></span>
                </x-senat.button>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
(function() {
    function registerAgendaPresensiScanner() {
        if (!window.Alpine || window._agendaPresensiScannerRegistered) return;
        window._agendaPresensiScannerRegistered = true;
        window.Alpine.data('agendaPresensiScanner', () => ({
            kamera: false,
            kode: '',
            scanner: null,
            scanStatus: 'idle',
            statusMessage: '',
            attendanceStatus: @js($initialStatus),
            waktuHadir: @js($initialWaktu),
            catatanAdmin: @js($initialCatatan),
            userId: {{ (int) ($currentMember['id'] ?? 6) }},
            meetingId: {{ (int) ($meeting['id'] ?? 0) }},
            showIzinModal: false,
            izinAlasan: '',
            izinError: '',
            izinSubmitting: false,

            startCamera() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.scanStatus = 'error';
                    this.statusMessage = 'Browser membatasi live video via HTTP biasa. Silakan masukkan Kode Sesi manual.';
                    return;
                }
                this.kamera = true;
                this.scanStatus = 'scanning';
                this.statusMessage = 'Arahkan kotak bidik kamera tepat ke QR Code di layar.';
                this.$nextTick(() => {
                    if (window.Html5Qrcode && !this.scanner) {
                        this.scanner = new window.Html5Qrcode('qr-reader');
                        this.scanner.start(
                            { facingMode: 'environment' },
                            {
                                fps: 15,
                                aspectRatio: 1.0,
                                qrbox: (viewfinderWidth, viewfinderHeight) => {
                                    const min = Math.min(viewfinderWidth, viewfinderHeight);
                                    const size = Math.floor(min * 0.75);
                                    return { width: size, height: size };
                                }
                            },
                            (decodedText) => {
                                this.onQrScanned(decodedText);
                            },
                            () => {}
                        ).catch(err => {
                            this.scanStatus = 'error';
                            this.statusMessage = 'Gagal mengakses kamera: ' + (err.message || 'Izin kamera ditolak. Silakan gunakan kode sesi manual.');
                        });
                    }
                });
            },

            stopCamera() {
                if (this.scanner) {
                    this.scanner.stop().then(() => {
                        this.scanner.clear();
                        this.scanner = null;
                    }).catch(() => { this.scanner = null; });
                }
                this.kamera = false;
                if (this.scanStatus === 'scanning') this.scanStatus = 'idle';
            },

            async onQrScanned(token) {
                if (this.scanStatus === 'submitting' || this.attendanceStatus === 'hadir') return;
                this.stopCamera();
                await this.submitPresence({ token_qr: token });
            },

            async submitManualCode() {
                if (!this.kode || this.kode.trim().length < 3) {
                    this.scanStatus = 'error';
                    this.statusMessage = 'Mohon ketikkan kode sesi yang valid (contoh: PLN-892).';
                    return;
                }
                await this.submitPresence({ kode_sesi: this.kode.trim() });
            },

            async submitPresence(payload) {
                this.scanStatus = 'submitting';
                this.statusMessage = 'Memverifikasi token presensi ke sistem Senat...';

                try {
                    const res = await fetch('{{ route('portal.presensi.submit') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            id_user: this.userId,
                            id_rapat: this.meetingId,
                            ...payload
                        })
                    });

                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.scanStatus = 'success';
                        this.attendanceStatus = 'hadir';
                        this.waktuHadir = data.data?.waktu_presensi || new Date().toLocaleTimeString('id-ID');
                        this.statusMessage = data.message || 'Presensi berhasil dicatat!';
                    } else {
                        this.scanStatus = 'error';
                        this.statusMessage = data.message || 'Gagal memproses presensi.';
                    }
                } catch (e) {
                    this.scanStatus = 'error';
                    this.statusMessage = 'Kesalahan koneksi ke server: ' + e.message;
                }
            },

            async submitIzin() {
                const alasan = (this.izinAlasan || '').trim();
                if (alasan.length < 3) {
                    this.izinError = 'Mohon tuliskan alasan ketidakhadiran minimal 3 karakter.';
                    return;
                }
                this.izinError = '';
                this.izinSubmitting = true;

                try {
                    const res = await fetch('{{ route('portal.agenda.izin', ['rapat' => $meeting['id']]) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ alasan })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.attendanceStatus = 'izin';
                        this.catatanAdmin = data.data?.catatan_admin || ('Izin: ' + alasan);
                        this.scanStatus = 'success';
                        this.statusMessage = data.message || 'Pengajuan izin berhasil dicatat.';
                        this.showIzinModal = false;
                        this.izinAlasan = '';
                    } else {
                        this.izinError = data.message || 'Gagal mengirim pengajuan izin.';
                    }
                } catch (e) {
                    this.izinError = 'Kesalahan koneksi ke server: ' + e.message;
                } finally {
                    this.izinSubmitting = false;
                }
            }
        }));
    }

    if (window.Alpine) {
        registerAgendaPresensiScanner();
    } else {
        document.addEventListener('alpine:init', registerAgendaPresensiScanner);
    }
})();
</script>
@endpush
@endsection
