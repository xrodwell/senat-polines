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

@section('title', 'Agenda & Presensi — Portal Internal Senat Akademik Polines')

@section('content')
@php
    /**
     * 12B — Agenda & Presensi
     */
    $bulanId = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
    $tanggalPanjang = static function (string $value) use ($bulanId, $hari): string {
        $ts = strtotime($value);

        return $ts ? $hari[date('l', $ts)] . ', ' . date('j', $ts) . ' ' . $bulanId[(int) date('n', $ts)] : $value;
    };

    $active = $stats['active'] ?? null;
    $upcoming = array_values($stats['upcoming'] ?? []);
    $attendanceMap = $myAttendanceMap ?? [];
    $todayDate = now()->toDateString();

    $hariIni = array_values(array_filter(
        $meetings,
        fn ($m) => substr((string) ($m['date'] ?? ''), 0, 10) === $todayDate
    ));

    $khusus = array_values(array_filter($meetings, fn ($m) => str_contains((string) ($m['type'] ?? ''), 'Pleno')));
    $reguler = array_values(array_filter($meetings, fn ($m) => ! str_contains((string) ($m['type'] ?? ''), 'Pleno')));

    $unconfirmedMeeting = collect($hariIni)->first(function (array $m) use ($attendanceMap): bool {
        $id = (int) ($m['id'] ?? 0);
        $entry = $attendanceMap[$id] ?? null;

        return $entry !== null && ! ($entry['hadir'] ?? false);
    });

    $formattedMeetings = collect($meetings)->map(function (array $m) use ($tanggalPanjang): array {
        $m['date_formatted'] = $tanggalPanjang((string) ($m['date'] ?? ''));

        return $m;
    })->values()->all();
@endphp

<script>
window.senatAgendaScanner = function (config) {
    return {
        tab: 'hari-ini',
        meetings: config.meetings || [],
        attendanceMap: config.attendanceMap || {},
        userId: Number(config.userId || 0),
        submitUrl: config.submitUrl || '',
        csrfToken: config.csrfToken || '',

        selectedMeetingId: null,
        kamera: false,
        kode: '',
        scanner: null,
        scanStatus: 'idle',
        statusMessage: '',

        get selectedMeeting() {
            if (!this.selectedMeetingId) return null;
            return this.meetings.find(m => Number(m.id) === Number(this.selectedMeetingId)) || null;
        },

        isMeetingHadir(id) {
            const entry = this.attendanceMap[id] || this.attendanceMap[String(id)];
            return Boolean(entry && entry.hadir);
        },

        meetingWaktuHadir(id) {
            const entry = this.attendanceMap[id] || this.attendanceMap[String(id)];
            return entry && entry.waktu ? entry.waktu : '';
        },

        selectMeetingForPresence(id) {
            const targetId = id ? Number(id) : null;
            if (this.selectedMeetingId !== targetId) {
                this.stopCamera();
                this.scanStatus = 'idle';
                this.statusMessage = '';
                this.kode = '';
            }
            this.selectedMeetingId = targetId;
            if (targetId) {
                this.$nextTick(() => {
                    const panel = document.getElementById('panel-presensi-rapat');
                    if (panel) {
                        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            }
        },

        closePresencePanel() {
            this.stopCamera();
            this.selectedMeetingId = null;
            this.scanStatus = 'idle';
            this.statusMessage = '';
            this.kode = '';
        },

        startCamera() {
            if (!this.selectedMeetingId) return;
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.scanStatus = 'error';
                this.statusMessage = 'Browser membatasi live kamera melalui HTTP non-HTTPS. Silakan masukkan Kode Sesi secara manual.';
                return;
            }
            this.kamera = true;
            this.scanStatus = 'scanning';
            this.statusMessage = 'Arahkan kotak bidik kamera tepat ke QR Code di layar proyektor.';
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
                                const size = Math.floor(min * 0.72);
                                return { width: size, height: size };
                            }
                        },
                        (decodedText) => {
                            this.onQrScanned(decodedText);
                        },
                        () => {}
                    ).catch(err => {
                        this.scanStatus = 'error';
                        this.statusMessage = 'Gagal mengakses kamera: ' + (err.message || 'Izin kamera ditolak. Gunakan kode sesi manual.');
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
            if (this.scanStatus === 'submitting' || this.isMeetingHadir(this.selectedMeetingId)) return;
            this.stopCamera();
            await this.submitPresence({ token_qr: token });
        },

        async submitManualCode() {
            if (!this.selectedMeetingId) {
                this.scanStatus = 'error';
                this.statusMessage = 'Pilih agenda rapat terlebih dahulu sebelum verifikasi kode sesi.';
                return;
            }
            if (!this.kode || this.kode.trim().length < 3) {
                this.scanStatus = 'error';
                this.statusMessage = 'Mohon ketikkan kode sesi yang valid (contoh: PLN-892).';
                return;
            }
            await this.submitPresence({ kode_sesi: this.kode.trim() });
        },

        async submitPresence(payload) {
            this.scanStatus = 'submitting';
            this.statusMessage = 'Memverifikasi presensi ke sistem Senat...';

            try {
                const res = await fetch(this.submitUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        id_user: this.userId,
                        id_rapat: this.selectedMeetingId,
                        ...payload
                    })
                });

                const data = await res.json();
                if (res.ok && data.success) {
                    const targetId = Number(data.data?.id_rapat || this.selectedMeetingId);
                    this.scanStatus = 'success';
                    this.attendanceMap[targetId] = {
                        id_rapat: targetId,
                        status: 'Hadir',
                        hadir: true,
                        waktu: data.data?.waktu_presensi || new Date().toLocaleTimeString('id-ID'),
                    };
                    this.statusMessage = data.message || 'Presensi berhasil dicatat!';
                } else {
                    this.scanStatus = 'error';
                    this.statusMessage = data.message || 'Gagal memproses presensi.';
                }
            } catch (e) {
                this.scanStatus = 'error';
                this.statusMessage = 'Kesalahan koneksi ke server: ' + e.message;
            }
        }
    };
};
</script>

<div class="mx-auto w-full max-w-[1116px] space-y-6"
     x-data="senatAgendaScanner({
         meetings: @js($formattedMeetings),
         attendanceMap: @js($attendanceMap),
         userId: {{ (int) ($currentMember['id'] ?? 0) }},
         submitUrl: @js(route('portal.presensi.submit')),
         csrfToken: @js(csrf_token()),
     })">

    {{-- ================= PAGE HEADER ================= --}}
    <header>
        <h1 class="text-[25px] font-bold leading-tight tracking-tight text-senat-ink">Agenda &amp; Presensi</h1>
        <p class="mt-1.5 text-[13px] text-senat-muted">Pilih agenda rapat terlebih dahulu untuk memindai QR presensi atau memasukkan kode sesi.</p>
    </header>

    {{-- ================= NOTICE (hanya jika ada undangan hari ini yg belum presensi) ================= --}}
    @if ($unconfirmedMeeting)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-[14px] bg-[#fff4df] px-5 py-3 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
            <div class="flex min-w-0 items-center gap-3">
                <x-senat.icon name="warning" class="h-[18px] w-[18px] shrink-0 text-[#a95100]" />
                <p class="text-[13px] font-medium text-[#975c00]">
                    Kehadiran Anda pada <strong>{{ $unconfirmedMeeting['title'] }}</strong> belum dikonfirmasi.
                </p>
            </div>
            <x-senat.button size="sm" variant="secondary" type="button" @click="selectMeetingForPresence({{ (int) $unconfirmedMeeting['id'] }})">
                Presensi Sekarang
            </x-senat.button>
        </div>
    @endif

    {{-- ================= TABS ================= --}}
    <div class="overflow-hidden rounded-[14px] border border-senat-line bg-white shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-wrap" role="tablist" aria-label="Kelompok agenda">
            @foreach ([
                'hari-ini' => ['label' => 'HARI INI', 'count' => count($hariIni), 'icon' => 'calendar'],
                'reguler' => ['label' => 'REGULER', 'count' => count($reguler), 'icon' => 'list'],
                'khusus' => ['label' => 'KHUSUS', 'count' => count($khusus), 'icon' => 'list'],
            ] as $key => $meta)
                <button type="button" role="tab" @click="tab = '{{ $key }}'"
                        :aria-selected="tab === '{{ $key }}'"
                        class="relative flex flex-1 cursor-pointer items-center justify-center gap-2 py-4 text-[12px] font-semibold tracking-[0.02em] transition-colors sm:flex-none sm:px-7"
                        :class="tab === '{{ $key }}' ? 'text-senat-link' : 'text-senat-ink hover:text-senat-link'">
                    <x-senat.icon :name="$meta['icon']" class="h-4 w-4 shrink-0" />
                    <span>{{ $meta['label'] }}</span>
                    <span class="rounded-full bg-[#eef4fc] px-2 py-0.5 text-[10px] font-bold tabular-nums text-senat-link">{{ $meta['count'] }}</span>
                    <span x-cloak x-show="tab === '{{ $key }}'"
                          class="absolute inset-x-4 bottom-0 h-[3px] rounded-full bg-senat-link sm:inset-x-6"></span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- ================= LANGKAH 1: PILIH AGENDA RAPAT ================= --}}
    <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-senat-line pb-3.5">
            <div>
                <h2 class="text-[18px] font-bold text-senat-ink">
                    <span x-show="tab === 'hari-ini'">Agenda Hari Ini</span>
                    <span x-cloak x-show="tab === 'reguler'">Agenda Reguler</span>
                    <span x-cloak x-show="tab === 'khusus'">Agenda Khusus (Pleno)</span>
                </h2>
                <p class="mt-0.5 text-[12px] text-senat-muted">Klik tombol <strong>Pilih &amp; Presensi</strong> pada rapat yang ingin Anda ikuti.</p>
            </div>
            <span class="rounded-full bg-[#eaf8f0] px-3 py-1 text-[12px] font-semibold tabular-nums text-[#116a3c]">
                Kehadiran Anda: {{ $stats['present'] }}/{{ $stats['invited'] }}
            </span>
        </div>

        {{-- HARI INI --}}
        <div x-show="tab === 'hari-ini'" class="mt-5 space-y-4">
            @forelse ($hariIni as $meeting)
                @include('portal.partials.agenda-card', ['meeting' => $meeting, 'tanggalPanjang' => $tanggalPanjang, 'myAttendanceMap' => $attendanceMap])
            @empty
                <x-senat.empty title="Belum ada jadwal hari ini"
                               message="Tidak ada sidang atau rapat yang dijadwalkan untuk hari ini. Lihat tab Reguler atau Khusus untuk daftar agenda lainnya." />
            @endforelse
        </div>

        {{-- REGULER --}}
        <div x-cloak x-show="tab === 'reguler'" class="mt-5 space-y-4">
            @forelse ($reguler as $meeting)
                @include('portal.partials.agenda-card', ['meeting' => $meeting, 'tanggalPanjang' => $tanggalPanjang, 'myAttendanceMap' => $attendanceMap])
            @empty
                <x-senat.empty title="Belum ada agenda reguler" message="Rapat komisi terjadwal akan tampil di sini." />
            @endforelse
        </div>

        {{-- KHUSUS --}}
        <div x-cloak x-show="tab === 'khusus'" class="mt-5 space-y-4">
            @forelse ($khusus as $meeting)
                @include('portal.partials.agenda-card', ['meeting' => $meeting, 'tanggalPanjang' => $tanggalPanjang, 'myAttendanceMap' => $attendanceMap])
            @empty
                <x-senat.empty title="Belum ada agenda khusus" message="Sidang pleno dan musyawarah khusus akan tampil di sini." />
            @endforelse
        </div>
    </section>

    {{-- ================= LANGKAH 2: PANEL PRESENSI (MUNCUL SETELAH PILIH RAPAT) ================= --}}
    <section id="panel-presensi-rapat"
             x-cloak
             x-show="selectedMeeting"
             x-transition.opacity.duration.150ms
             class="rounded-[14px] border-2 border-senat-link/40 bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-senat-line pb-4">
            <div class="min-w-0">
                <span class="text-[11px] font-bold uppercase tracking-[0.06em] text-senat-link">Presensi Rapat Terpilih</span>
                <h2 class="mt-1 text-[18px] font-bold text-senat-ink" x-text="selectedMeeting ? selectedMeeting.title : ''"></h2>
                <p class="mt-0.5 text-[12px] text-senat-muted"
                   x-text="selectedMeeting ? selectedMeeting.date_formatted + ' · ' + selectedMeeting.time + ' · ' + selectedMeeting.room : ''"></p>
            </div>
            <button type="button" @click="closePresencePanel()"
                    class="inline-flex h-8 shrink-0 items-center gap-1 rounded-md border border-senat-border bg-[#f8fafc] px-3 text-[12px] font-semibold text-senat-muted hover:border-senat-ink hover:text-senat-ink">
                Tutup
            </button>
        </div>

        {{-- Jika sudah hadir --}}
        <div x-show="selectedMeeting && isMeetingHadir(selectedMeeting.id)" class="mt-5 rounded-xl border border-emerald-300 bg-emerald-50 p-5 text-center">
            <div class="mx-auto mb-2 inline-flex h-11 w-11 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                <x-senat.icon name="check" class="h-6 w-6" />
            </div>
            <h3 class="text-base font-bold text-emerald-900">Kehadiran Anda Telah Terverifikasi</h3>
            <p class="mt-1 text-xs text-emerald-700">
                Tercatat atas nama <strong>{{ $currentMember['name'] }}</strong>
                <template x-if="selectedMeeting && meetingWaktuHadir(selectedMeeting.id)">
                    <span>pada <span class="font-mono font-bold" x-text="meetingWaktuHadir(selectedMeeting.id)"></span></span>
                </template>.
            </p>
        </div>

        {{-- Kamera & Kode Sesi --}}
        <div x-show="selectedMeeting && !isMeetingHadir(selectedMeeting.id)" class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-[360px_1fr] lg:items-start">
            {{-- Camera Scanner Container --}}
            <div class="overflow-hidden rounded-[12px] border border-slate-700 bg-[#0d1b2d] shadow-md">
                <div class="flex items-center justify-between border-b border-slate-700/60 bg-[#0d1b2d]/90 px-4 py-2.5">
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold tracking-[0.06em]"
                          :class="kamera ? 'border border-emerald-700 bg-emerald-950 text-emerald-400' : 'bg-slate-800 text-slate-400'">
                        <span x-text="kamera ? '● KAMERA AKTIF' : '○ KAMERA NONAKTIF'"></span>
                    </span>
                    <span class="truncate text-[11px] font-mono text-slate-400">{{ $currentMember['name'] }}</span>
                </div>

                <div class="relative flex aspect-[4/3] w-full items-center justify-center overflow-hidden bg-black">
                    <div id="qr-reader" class="h-full w-full" x-show="kamera"></div>

                    <div x-show="!kamera" class="flex flex-col items-center justify-center p-5 text-center text-white">
                        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full border border-slate-700 bg-slate-800 text-slate-400">
                            <x-senat.icon name="scan" class="h-6 w-6" />
                        </div>
                        <p class="text-[13px] font-semibold text-slate-200">Kamera Scanner Presensi</p>
                        <p class="mt-1 max-w-[240px] text-[11px] text-slate-400">Arahkan kamera ke layar QR proyektor ruang sidang.</p>
                        <div class="mt-4">
                            <x-senat.button variant="primary" size="sm" type="button" @click="startCamera()">
                                Buka Kamera Live
                            </x-senat.button>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-slate-700/60 bg-[#0d1b2d] px-4 py-2.5" x-show="kamera">
                    <span class="text-[11px] text-slate-300">Posisikan QR di dalam area bidik</span>
                    <button type="button" @click="stopCamera()"
                            class="rounded bg-slate-800 px-3 py-1 text-[11px] font-semibold text-slate-200 hover:bg-slate-700">
                        Tutup Kamera
                    </button>
                </div>
            </div>

            {{-- Scanner Controls & Manual Input --}}
            <div class="flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-[17px] font-bold text-senat-ink">Presensi Sidang Elektronik</h3>
                            <p class="mt-0.5 text-xs text-senat-muted">
                                Identitas: <strong class="text-senat-primary">{{ $currentMember['name'] }}</strong> · NIP {{ $currentMember['nip'] }}
                            </p>
                        </div>
                        <x-senat.badge state="info" :dot="false">Akun Terverifikasi</x-senat.badge>
                    </div>

                    <p class="mt-2.5 text-[12.5px] leading-relaxed text-senat-body">
                        Pindai QR yang ditayangkan Sekretariat pada layar proyektor ruang sidang, atau masukkan kode sesi secara manual di bawah ini.
                    </p>

                    <div x-show="statusMessage" x-cloak class="mt-3 rounded-lg p-3 text-xs font-medium"
                         :class="{
                             'border border-blue-200 bg-blue-50 text-blue-800': scanStatus === 'scanning' || scanStatus === 'submitting',
                             'border border-emerald-200 bg-emerald-50 text-emerald-800': scanStatus === 'success',
                             'border border-rose-200 bg-rose-50 text-rose-800': scanStatus === 'error'
                         }">
                        <div class="flex items-center gap-2">
                            <span x-show="scanStatus === 'submitting'" class="h-3 w-3 animate-spin rounded-full border-2 border-blue-600 border-t-transparent"></span>
                            <span x-text="statusMessage"></span>
                        </div>
                    </div>

                    <div class="mt-4 rounded-xl border border-senat-line bg-senat-surface p-4">
                        <label for="sessionCodeInput" class="block text-[11px] font-bold uppercase tracking-wider text-senat-ink">
                            Masukkan Kode Sesi Manual
                        </label>
                        <p class="mt-0.5 text-[11px] text-senat-muted">Kode sesi tertera pada layar proyektor (misal: PLN-892)</p>
                        <div class="mt-2.5 flex flex-wrap items-center gap-2">
                            <input id="sessionCodeInput" type="text" x-model="kode" maxlength="16"
                                   placeholder="Contoh: PLN-892"
                                   @keydown.enter.prevent="submitManualCode()"
                                   class="h-10 w-full max-w-[240px] rounded-lg border border-[#9fb3c8] bg-white px-3 font-mono text-sm font-bold uppercase text-senat-ink placeholder:font-normal placeholder:text-senat-muted focus:border-senat-link focus:outline-none focus:ring-2 focus:ring-senat-badgeBg">
                            <x-senat.button variant="primary" type="button" @click="submitManualCode()" ::disabled="scanStatus === 'submitting'">
                                Verifikasi Kode Sesi
                            </x-senat.button>
                        </div>
                    </div>
                </div>

                <p class="text-[11px] text-senat-muted">
                    Presensi hanya dapat dilakukan saat sesi dibuka dan belum dibekukan oleh Sekretariat.
                </p>
            </div>
        </div>
    </section>

    {{-- ================= JADWAL BERIKUTNYA ================= --}}
    <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <h2 class="text-[18px] font-bold text-senat-ink">Jadwal Berikutnya</h2>

        <ul class="mt-4 divide-y divide-senat-line">
            @forelse ($upcoming as $meeting)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 py-3.5 first:pt-0 last:pb-0">
                    <span class="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-[9px] bg-[#eaf8f0] text-[13px] font-bold text-[#147a4a]" aria-hidden="true">
                        <x-senat.icon name="calendar" class="h-[18px] w-[18px]" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-semibold text-senat-ink">{{ $meeting['title'] }}</p>
                        <p class="mt-0.5 text-[12px] text-senat-muted">{{ $meeting['type'] }} · {{ $tanggalPanjang($meeting['date']) }}</p>
                    </div>
                    <p class="shrink-0 text-[13px] font-semibold text-senat-link">{{ $meeting['time'] }}</p>
                </li>
            @empty
                <li class="py-4"><p class="text-[13px] text-senat-muted">Belum ada jadwal berikutnya.</p></li>
            @endforelse
        </ul>
    </section>

</div>
@endsection
