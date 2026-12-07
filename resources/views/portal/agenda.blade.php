@extends('layouts.portal')

@section('title', 'Agenda & Presensi — Portal Internal Senat Akademik Polines')

@section('content')
@php
    $bulanId = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
    $tanggalPanjang = function (string $value) use ($bulanId, $hari): string {
        $ts = strtotime($value);
        return $ts ? $hari[date('l', $ts)] . ', ' . date('j', $ts) . ' ' . $bulanId[(int) date('n', $ts)] . ' ' . date('Y', $ts) : $value;
    };

    $agendaHariIni = $agendaHariIni ?? [];
    $riwayatRapat = $riwayatRapat ?? [];
    $today = now('Asia/Jakarta')->toDateString();

    $pendingToday = collect($agendaHariIni)->first(
        fn ($m) => strtolower((string) ($m['my_attendance']['status_kehadiran'] ?? 'menunggu')) === 'menunggu'
    );

    $upcoming = array_values(array_filter($meetings ?? [], function ($m) use ($today) {
        $statusLower = strtolower((string) ($m['status'] ?? ''));
        $date = (string) ($m['date'] ?? '');
        return $date > $today && in_array($statusLower, ['terjadwal', 'dijadwalkan'], true);
    }));
@endphp

<div class="mx-auto w-full max-w-[1116px]" x-data="{ tab: 'hari-ini' }">

    {{-- ================= PAGE HEADER ================= --}}
    <header class="mb-6">
        <h1 class="text-[25px] font-bold leading-tight tracking-tight text-senat-ink">Agenda &amp; Presensi</h1>
        <p class="mt-1.5 text-[13px] text-senat-muted">Daftar agenda rapat hari ini dan riwayat rapat yang mengundang Anda.</p>
    </header>

    {{-- ================= FLASH / NOTICE ================= --}}
    @if (session('error'))
        <div class="mb-6 flex items-center gap-3 rounded-[14px] border border-rose-200 bg-rose-50 px-5 py-3 text-[13px] font-medium text-rose-700">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if ($pendingToday)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-[14px] bg-[#fff4df] px-5 py-3 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <span class="text-[16px] font-bold leading-none text-[#a95100]" aria-hidden="true"><x-senat.icon name="warning" class="h-[18px] w-[18px]" /></span>
                <p class="min-w-0 flex-1 text-[13px] font-medium text-[#c56f00]">
                    Kehadiran {{ $pendingToday['title'] }} belum dikonfirmasi.
                </p>
            </div>
            <a href="{{ route('portal.agenda.presensi', ['rapat' => $pendingToday['id']]) }}"
               class="inline-flex h-8 items-center rounded-lg bg-[#a95100] px-3 text-[11.5px] font-semibold text-white hover:bg-[#8c4300]">
                Presensi Sekarang
            </a>
        </div>
    @endif

    {{-- ================= TABS ================= --}}
    <div class="inline-flex max-w-full rounded-[14px] border border-senat-line bg-white p-1.5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div role="tablist" aria-label="Kategori agenda" class="flex flex-wrap items-center gap-1.5">
            @foreach ([
                ['id' => 'hari-ini', 'label' => 'Hari Ini', 'count' => count($agendaHariIni)],
                ['id' => 'riwayat', 'label' => 'Riwayat Rapat', 'count' => count($riwayatRapat)],
            ] as $t)
                <button type="button"
                        role="tab"
                        :aria-selected="(tab === '{{ $t['id'] }}').toString()"
                        @click="tab = '{{ $t['id'] }}'"
                        :class="tab === '{{ $t['id'] }}'
                            ? 'bg-senat-primary text-white font-semibold shadow-xs'
                            : 'text-senat-muted hover:bg-senat-surface hover:text-senat-ink font-medium'"
                        class="flex shrink-0 items-center gap-2 whitespace-nowrap rounded-[10px] px-4 py-2 text-[12px] uppercase tracking-wider transition-all">
                    <span aria-hidden="true"><x-senat.icon :name="$t['id'] === 'hari-ini' ? 'calendar' : 'list'" class="h-[16px] w-[16px]" /></span>
                    <span>{{ $t['label'] }}</span>
                    <span :class="tab === '{{ $t['id'] }}' ? 'bg-white/20 text-white' : 'bg-senat-surface text-senat-ink'"
                          class="rounded-full px-2 py-0.5 text-[10.5px] font-bold tabular-nums transition-colors">{{ $t['count'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- ================= TAB PANEL ================= --}}
    <section class="mt-6 rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-[18px] font-bold text-senat-ink"
                x-text="tab === 'hari-ini' ? 'Agenda Hari Ini' : 'Riwayat Rapat'">Agenda Hari Ini</h2>
            <p class="text-[11px] font-medium text-senat-muted"
               x-text="tab === 'hari-ini' ? '{{ count($agendaHariIni) }} agenda diundang' : '{{ count($riwayatRapat) }} riwayat rapat'"></p>
        </div>

        {{-- ---------- HARI INI ---------- --}}
        <div x-show="tab === 'hari-ini'" class="mt-5 space-y-4">
            @forelse ($agendaHariIni as $meeting)
                @include('portal.partials.agenda-card', [
                    'meeting' => $meeting,
                    'tanggalPanjang' => $tanggalPanjang,
                    'showPresensiButton' => true,
                ])
            @empty
                <x-senat.empty title="Jadwal kosong" message="Tidak ada jadwal rapat hari ini yang mengundang Anda." />
            @endforelse
        </div>

        {{-- ---------- RIWAYAT RAPAT ---------- --}}
        <div x-cloak x-show="tab === 'riwayat'" class="mt-5 space-y-4">
            @forelse ($riwayatRapat as $meeting)
                @include('portal.partials.agenda-card', [
                    'meeting' => $meeting,
                    'tanggalPanjang' => $tanggalPanjang,
                    'showPresensiButton' => false,
                ])
            @empty
                <x-senat.empty title="Jadwal kosong" message="Belum ada riwayat rapat yang mengundang Anda." />
            @endforelse
        </div>
    </section>

    {{-- ================= JADWAL BERIKUTNYA ================= --}}
    <section class="mt-6 rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <h2 class="text-[18px] font-bold text-senat-ink">Jadwal Berikutnya</h2>

        <ul class="mt-5 divide-y divide-senat-line">
            @forelse ($upcoming as $meeting)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 py-4 first:pt-0 last:pb-0">
                    <span class="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-[9px] bg-[#eaf8f0] text-[13px] font-bold text-[#147a4a]" aria-hidden="true"><x-senat.icon name="calendar" class="h-[18px] w-[18px]" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-semibold text-senat-ink">{{ $meeting['title'] }}</p>
                        <p class="mt-0.5 text-[12px] text-senat-muted">{{ $meeting['type'] }} · {{ $tanggalPanjang($meeting['date']) }}</p>
                    </div>
                    <p class="shrink-0 text-[13px] font-semibold text-senat-link">{{ $meeting['time'] }}</p>
                    <a href="{{ route('portal.agenda.presensi', ['rapat' => $meeting['id']]) }}"
                       class="senat-tap inline-flex h-8 shrink-0 items-center justify-center rounded-lg border border-senat-border bg-white px-3 text-[11.5px] font-semibold text-senat-primary shadow-2xs transition hover:bg-senat-badgeBg">
                        Presensi
                    </a>
                </li>
            @empty
                <li class="py-4"><p class="text-[13px] text-senat-muted">Jadwal kosong.</p></li>
            @endforelse
        </ul>
    </section>

</div>
@endsection
