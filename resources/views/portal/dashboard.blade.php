@extends('layouts.portal')

@section('title', 'Dashboard Anggota — Portal Internal Senat Akademik Polines')

@section('content')
@php
    /**
     * 12A — Dashboard Anggota · Ringkasan
     */
    $bulanId = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = static function (?string $value) use ($bulanId): string {
        if (! $value) {
            return '-';
        }
        $ts = strtotime($value);

        return $ts ? date('j', $ts) . ' ' . $bulanId[(int) date('n', $ts)] . ' ' . date('Y', $ts) : $value;
    };

    $attendanceMap = $myAttendanceMap ?? [];
    $upcoming = array_values($stats['upcoming'] ?? []);
    $todayDate = now()->toDateString();

    $pendingMeetings = array_values(array_filter($meetings, function (array $m) use ($attendanceMap, $todayDate): bool {
        $statusLower = mb_strtolower(trim((string) ($m['status'] ?? '')));
        if ($statusLower === 'selesai') {
            return false;
        }
        $id = (int) ($m['id'] ?? 0);
        if (isset($attendanceMap[$id]) && ($attendanceMap[$id]['hadir'] ?? false)) {
            return false;
        }
        $date = substr((string) ($m['date'] ?? ''), 0, 10);

        return $statusLower === 'sedang berlangsung' || $date >= $todayDate;
    }));

    $perluKonfirmasi = count(array_filter($pendingMeetings, function (array $m) use ($attendanceMap): bool {
        $id = (int) ($m['id'] ?? 0);

        return isset($attendanceMap[$id]) && ! ($attendanceMap[$id]['hadir'] ?? false);
    }));

    $pendingAspirations = array_values(array_filter($aspirations, function (array $a): bool {
        $raw = mb_strtolower((string) ($a['raw_status'] ?? $a['status'] ?? ''));

        return ! str_contains($raw, 'selesai') && ! str_contains($raw, 'ditindaklanjuti');
    }));

    $agendaTerdekat = $pendingMeetings[0] ?? ($upcoming[0] ?? ($stats['active'] ?? ($meetings[0] ?? null)));

    $votingOpen = is_array($activeVoting ?? null)
        && in_array(mb_strtolower((string) ($activeVoting['status'] ?? '')), ['dibuka', 'aktif', 'active', 'open', 'berlangsung'], true);
    $votingValue = $votingOpen ? 'Dibuka' : '—';
    $votingHint = $votingOpen
        ? \Illuminate\Support\Str::limit((string) ($activeVoting['judul'] ?? $activeVoting['judul_voting'] ?? '1 sesi voting aktif'), 34)
        : 'Belum ada voting dibuka';

    $attendanceHint = ($stats['invited'] ?? 0) > 0
        ? ($stats['present'] ?? 0) . '/' . ($stats['invited'] ?? 0) . ' rapat dihadiri'
        : 'Belum ada undangan rapat';
@endphp

<div class="mx-auto w-full max-w-[1116px]">

    {{-- ================= FLASH ALERT NOTIFICATION ================= --}}
    @if (session('success'))
        <div class="mb-6 flex items-center justify-between gap-3 rounded-[14px] bg-emerald-50 border border-emerald-200 px-5 py-3.5 text-emerald-800 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">✓</span>
                <span class="text-[13px] font-semibold">{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-sm font-bold">✕</button>
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 flex items-center justify-between gap-3 rounded-[14px] bg-rose-50 border border-rose-200 px-5 py-3.5 text-rose-800 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700">!</span>
                <span class="text-[13px] font-semibold">{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-600 hover:text-rose-900 text-sm font-bold">✕</button>
        </div>
    @endif

    {{-- ================= PAGE HEADER ================= --}}
    <header class="mb-6">
        <h1 class="text-[25px] font-bold leading-tight tracking-tight text-senat-ink">Dashboard Anggota</h1>
        <p class="mt-1.5 text-[13px] text-senat-muted">
            Ringkasan aktivitas persidangan, kehadiran pribadi, dan warta terbaru untuk {{ session('auth_user_name', 'Anggota Senat') }}.
        </p>
    </header>

    {{-- ================= NOTICE (hanya jika ada undangan belum presensi) ================= --}}
    @if ($perluKonfirmasi > 0)
        <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-3 rounded-[14px] bg-[#fff4df] px-5 py-3 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
            <x-senat.icon name="warning" class="h-[18px] w-[18px] shrink-0 text-[#e88a00]" />
            <p class="min-w-0 flex-1 text-[13px] font-medium text-[#975c00]">
                {{ $perluKonfirmasi }} agenda rapat menunggu konfirmasi presensi Anda.
            </p>
            <x-senat.button variant="secondary" size="sm" :href="route('portal.agenda')">Lihat Agenda</x-senat.button>
        </div>
    @endif

    {{-- ================= KPI ================= --}}
    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <x-senat.stat label="Agenda" :value="$stats['total']" :hint="count($upcoming) . ' sidang terjadwal'" icon="folder" />
        <x-senat.stat label="E-Voting" :value="$votingValue" :hint="$votingHint" icon="check" />
        <x-senat.stat label="Kehadiran" :value="$stats['attendance_rate'] . '%'" :hint="$attendanceHint" icon="clock" />
        <x-senat.stat label="Tindak lanjut" :value="count($pendingAspirations)" hint="Aspirasi menunggu telaah" icon="warning" />
    </div>

    {{-- ================= PRIORITAS + AGENDA TERDEKAT ================= --}}
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">

        {{-- Tindakan Prioritas --}}
        <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)] lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-senat-line pb-3.5">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-[18px] font-bold text-senat-ink">Tindakan Prioritas</h2>
                    @if (count($pendingMeetings) + count($pendingAspirations) > 0)
                        <x-senat.badge state="warning" :dot="false">Perlu respons</x-senat.badge>
                    @else
                        <x-senat.badge state="success" :dot="false">Semua tertangani</x-senat.badge>
                    @endif
                </div>
                <span class="text-[12px] font-medium tabular-nums text-senat-muted">
                    {{ count($pendingMeetings) + count($pendingAspirations) }} item
                </span>
            </div>

            <ul class="mt-2 max-h-[340px] divide-y divide-senat-line overflow-y-auto pr-1 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-300">
                @foreach (array_slice($pendingMeetings, 0, 3) as $meeting)
                    @php
                        $sedang = ($meeting['status'] ?? '') === 'Sedang Berlangsung';
                        $dot = $sedang ? 'bg-[#e88a00]' : 'bg-senat-link';
                    @endphp
                    <li class="flex items-start justify-between gap-4 py-3.5">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <a href="{{ route('portal.agenda') }}" class="text-[13.5px] font-semibold text-senat-ink hover:text-senat-link">
                                    {{ $sedang ? 'Konfirmasi presensi' : 'Agenda terjadwal' }}: {{ $meeting['title'] }}
                                </a>
                                <p class="mt-0.5 text-[11.5px] text-senat-muted">
                                    {{ $meeting['type'] ?? 'Agenda' }} · {{ $tanggal($meeting['date']) }} · {{ $meeting['time'] }}
                                </p>
                            </div>
                        </div>
                        <x-senat.badge class="shrink-0" :state="$sedang ? 'success' : 'info'" :dot="false">
                            {{ $meeting['status'] ?? 'Terjadwal' }}
                        </x-senat.badge>
                    </li>
                @endforeach

                @foreach (array_slice($pendingAspirations, 0, 5) as $aspiration)
                    @php
                        $aspStatus = (string) ($aspiration['status'] ?? 'Menunggu Verifikasi');
                        $aspState = str_contains(mb_strtolower($aspStatus), 'telaah') ? 'warning' : 'neutral';
                    @endphp
                    <li class="flex items-start justify-between gap-4 py-3.5">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#7048e8]" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <a href="{{ route('portal.aspirations') }}" class="text-[13.5px] font-semibold text-senat-ink hover:text-senat-link">
                                    {{ $aspiration['subject'] }}
                                </a>
                                <p class="mt-0.5 text-[11.5px] text-senat-muted">
                                    {{ $aspiration['committee_target'] }} · {{ $aspiration['ticket_code'] }}
                                </p>
                            </div>
                        </div>
                        <x-senat.badge class="shrink-0" :state="$aspState" :dot="false">
                            {{ $aspStatus }}
                        </x-senat.badge>
                    </li>
                @endforeach

                @if (empty($pendingMeetings) && empty($pendingAspirations))
                    <li class="py-5">
                        <p class="text-[13px] text-senat-muted">Tidak ada agenda atau aspirasi yang menunggu respons Anda saat ini.</p>
                    </li>
                @endif
            </ul>
        </section>

        {{-- Agenda Terdekat --}}
        <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
            <h2 class="text-[18px] font-bold text-senat-ink">Agenda Terdekat</h2>

            @if ($agendaTerdekat)
                @php
                    $terdekatStatus = $agendaTerdekat['status'] ?? 'Terjadwal';
                    $terdekatState = $terdekatStatus === 'Sedang Berlangsung' ? 'success' : ($terdekatStatus === 'Terjadwal' ? 'info' : 'neutral');
                @endphp
                <div class="mt-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-senat.badge state="info" :dot="false">{{ $agendaTerdekat['type'] ?? 'Agenda' }}</x-senat.badge>
                        <x-senat.badge :state="$terdekatState" :dot="false">{{ $terdekatStatus }}</x-senat.badge>
                    </div>
                    <h3 class="mt-3 text-[15.5px] font-semibold leading-snug text-senat-ink">{{ $agendaTerdekat['title'] }}</h3>
                    <dl class="mt-4 space-y-2 border-t border-senat-line pt-3.5 text-[12px]">
                        <div class="flex items-center gap-2 text-senat-muted">
                            <x-senat.icon name="calendar" class="h-4 w-4 shrink-0" />
                            <span class="font-medium text-senat-ink">{{ $tanggal($agendaTerdekat['date']) }} · {{ $agendaTerdekat['time'] }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-senat-muted">
                            <x-senat.icon name="map-pin" class="h-4 w-4 shrink-0" />
                            <span class="truncate">{{ $agendaTerdekat['room'] }}</span>
                        </div>
                    </dl>
                    <x-senat.button class="mt-5 w-full justify-center" :href="route('portal.agenda')">Buka Agenda &amp; Presensi</x-senat.button>
                </div>
            @else
                <p class="mt-4 text-[13px] text-senat-muted">Belum ada agenda terjadwal.</p>
            @endif
        </section>
    </div>

    {{-- ================= WARTA & PENGUMUMAN ================= --}}
    <section class="mt-6">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-[18px] font-bold text-senat-ink">Warta &amp; Pengumuman</h2>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10.5px] font-bold text-emerald-800">
                        Up-to-date
                    </span>
                </div>
                <p class="text-[11.5px] text-senat-muted">Warta resmi dan siaran pers Senat Akademik yang siap diakses publik</p>
            </div>
            <div class="flex items-center gap-2">
                <x-senat.button variant="ghost" size="sm" :trailing="'›'" :href="route('public.news')">Kanal berita publik</x-senat.button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            @forelse (array_slice($announcements, 0, 4) as $announcement)
                <a href="{{ route('public.news.show', $announcement['slug']) }}"
                   class="group flex h-full flex-col overflow-hidden rounded-[14px] border border-senat-line bg-white shadow-[0_3px_12px_rgba(13,26,41,0.06)] transition-all hover:border-senat-primary/40 hover:shadow-[0_6px_20px_rgba(13,26,41,0.1)]">
                    @if (!empty($announcement['thumbnail']))
                        <div class="h-32 w-full overflow-hidden bg-slate-100">
                            <img src="{{ $announcement['thumbnail'] }}" alt="{{ $announcement['title'] }}" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                        </div>
                    @else
                        <div class="flex h-32 w-full items-center justify-center bg-senat-surface text-senat-muted">
                            <x-senat.icon name="image" class="h-8 w-8" />
                        </div>
                    @endif
                    <div class="flex flex-1 flex-col p-4">
                        <div class="flex items-center justify-between gap-1.5">
                            <x-senat.badge state="neutral" :dot="false">{{ $announcement['category'] }}</x-senat.badge>
                            @if (($announcement['date'] ?? '') === date('Y-m-d'))
                                <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[9.5px] font-bold text-emerald-800 uppercase tracking-wider">Baru</span>
                            @endif
                        </div>
                        <h3 class="mt-2.5 text-[13.5px] font-semibold leading-snug text-senat-ink group-hover:text-senat-primary line-clamp-2">
                            {{ $announcement['title'] }}
                        </h3>
                        <p class="mt-1.5 line-clamp-2 text-[11.5px] leading-relaxed text-senat-muted">
                            {{ $announcement['excerpt'] }}
                        </p>
                        <div class="mt-auto pt-3 flex items-center justify-between text-[11px] font-medium text-senat-muted border-t border-slate-100">
                            <span>{{ $tanggal($announcement['date']) }}</span>
                            <span class="text-senat-primary font-bold group-hover:underline">Baca ›</span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="md:col-span-2 xl:col-span-4">
                    @if ($newsAvailable ?? true)
                        <x-senat.empty title="Belum ada warta terpublikasi" message="Warta terbaru Senat akan muncul di area ini setelah dipublikasikan." />
                    @else
                        <x-senat.empty title="Warta sementara tidak tersedia" message="Tidak dapat mengambil data warta dari backend saat ini." />
                    @endif
                </div>
            @endforelse
        </div>
    </section>

</div>
@endsection
