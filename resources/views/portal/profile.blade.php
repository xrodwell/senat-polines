@extends('layouts.portal')

@section('title', 'Profil Anggota — Portal Internal Senat Akademik Polines')

@section('content')
@php
    /**
     * 12G — Profil Anggota (Figma node 2281:1477)
     * Data yang tersedia: $stats, $committees, $periode, $memberProfile.
     */
    $periode = $periode ?? \App\Support\SenatDirectory::PERIOD;

    $profile = $memberProfile ?? [];
    $currentName = $profile['name'] ?? session('auth_user_name', 'Anggota Senat');
    $currentNip = $profile['nip'] ?? session('auth_user_nip', '-');
    $currentEmail = $profile['email'] ?? session('auth_user_email', '-');
    $currentRole = $profile['role'] ?? session('auth_user_role', 'anggota');
    $jabatanLabel = $profile['jabatan'] ?? ($currentRole === 'admin' ? 'Administrator Sistem' : 'Anggota Senat');
    $unitLabel = $profile['unit'] ?? ($currentRole === 'admin' ? 'Pengelola Portal Senat' : 'Senat Akademik Polines');
    $focusDesc = $profile['focus'] ?? 'Menjalankan fungsi pengawasan normatif, penetapan kurikulum, dan pertimbangan akademik Politeknik Negeri Semarang.';

    $initialsOf = function (string $name): string {
        $parts = collect(explode(' ', preg_replace('/,.*$/', '', $name)))
            ->filter(fn ($part) => $part !== '' && ! str_contains($part, '.'))
            ->values();
        $out = $parts->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');

        return $out !== '' ? $out : mb_strtoupper(mb_substr($name, 0, 1));
    };

    // Standar foto profil: images/members/{nip}.jpg
    $defaultNipPhoto = ($currentNip && $currentNip !== '-') ? 'images/members/' . $currentNip . '.jpg' : null;
    $photoCandidate = ($profile['photo'] ?? session('auth_user_foto')) ?: $defaultNipPhoto;
    $avatarPhoto = ($photoCandidate && (
        file_exists(public_path($photoCandidate)) || 
        file_exists(base_path('../Backend-Senat-Polines/public/' . $photoCandidate))
    )) ? $photoCandidate : null;
@endphp

<div class="mx-auto w-full max-w-[1116px] space-y-6">

    {{-- ================= PAGE HEADER ================= --}}
    <header>
        <h1 class="text-[25px] font-bold leading-tight tracking-tight text-senat-ink">Profil Anggota</h1>
        <p class="mt-1.5 text-[13px] text-senat-muted">Identitas, periode keanggotaan, komisi, dan rekam aktivitas Senat.</p>
    </header>

    {{-- ================= PROFIL ================= --}}
    <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-wrap items-center gap-5">
            @if (! empty($avatarPhoto))
                <img src="{{ asset($avatarPhoto) }}" alt="{{ $currentName }}" class="h-[84px] w-[84px] shrink-0 rounded-full object-cover object-top border-2 border-[#c7dcf0] shadow-sm">
            @else
                <span class="flex h-[84px] w-[84px] shrink-0 items-center justify-center rounded-full bg-[#eaf3fe] text-[28px] font-bold text-senat-primary border-2 border-[#c7dcf0] shadow-xs" aria-hidden="true">
                    {{ $initialsOf($currentName) }}
                </span>
            @endif
            <div class="min-w-0">
                <h2 class="text-[22px] font-bold leading-snug text-senat-ink">{{ $currentName }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <x-senat.badge state="info" :dot="false">{{ $jabatanLabel }}</x-senat.badge>
                    <x-senat.badge state="neutral" :dot="false">Periode {{ $periode }}</x-senat.badge>
                </div>
                <p class="mt-2 text-[13px] text-senat-body">Politeknik Negeri Semarang</p>
            </div>
        </div>

        <dl class="mt-6 grid grid-cols-1 gap-x-8 gap-y-5 border-t border-senat-line pt-5 sm:grid-cols-2">
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-senat-body">NIP</dt>
                <dd class="mt-1.5 text-[14px] font-medium tabular-nums text-senat-ink">{{ $currentNip ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-senat-body">Jabatan</dt>
                <dd class="mt-1.5 text-[14px] font-medium text-senat-ink">{{ $jabatanLabel }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-senat-body">Komisi / Unit</dt>
                <dd class="mt-1.5 text-[14px] font-medium text-senat-ink">{{ $unitLabel }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-senat-body">Periode</dt>
                <dd class="mt-1.5 text-[14px] font-medium text-senat-ink">{{ $periode }}</dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-senat-body">Kehadiran</dt>
                <dd class="mt-1.5 text-[14px] font-medium tabular-nums text-senat-ink">
                    @if (($stats['invited'] ?? 0) > 0)
                        {{ $stats['attendance_rate'] }}% ({{ $stats['present'] }}/{{ $stats['invited'] }} rapat)
                    @else
                        Belum ada riwayat presensi
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-senat-body">Email</dt>
                <dd class="mt-1.5 text-[14px] font-medium text-senat-ink">{{ $currentEmail ?: '-' }}</dd>
            </div>
        </dl>

        @if (! empty($focusDesc))
            <p class="mt-5 border-t border-senat-line pt-5 text-[13px] leading-relaxed text-senat-muted">{{ $focusDesc }}</p>
        @endif
    </section>

    {{-- ================= KINERJA & TRANSPARANSI ================= --}}
    @php
        $attendanceRate = max(0, min(100, (int) ($stats['attendance_rate'] ?? $stats['persentase'] ?? 0)));
        $upcomingCount = is_array($stats['upcoming'] ?? null) ? count($stats['upcoming']) : 0;
    @endphp
    <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-[18px] font-bold text-senat-ink">Kinerja &amp; Transparansi</h2>
                <p class="mt-1.5 text-[13px] leading-relaxed text-senat-muted">
                    Ringkasan rekam kehadiran sidang pleno, rapat komisi, dan agenda pada periode berjalan.
                </p>
            </div>
            <x-senat.button variant="secondary" icon="calendar" :href="route('portal.agenda')">Lihat Rekap Kehadiran</x-senat.button>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-[360px_1fr] md:items-stretch">
            <div class="flex flex-col justify-between rounded-xl border border-[#ccead8] bg-[#eaf8f0] p-4">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-[#116a3c] text-white" aria-hidden="true">
                            <x-senat.icon name="chart" class="h-[18px] w-[18px]" />
                        </span>
                        <div>
                            <p class="text-[26px] font-bold leading-none tabular-nums text-senat-ink">{{ $attendanceRate }}%</p>
                            <p class="mt-1 text-[12px] font-medium text-senat-body">Tingkat Kehadiran Anda</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-white/80 px-2.5 py-1 text-[11px] font-semibold tabular-nums text-[#116a3c] border border-[#ccead8]">
                        {{ $stats['present'] ?? 0 }}/{{ $stats['invited'] ?? 0 }}
                    </span>
                </div>
                <div class="mt-4 h-1.5 w-full overflow-hidden rounded-full bg-[#ccead8]" aria-hidden="true">
                    <div class="h-full rounded-full bg-[#116a3c]" style="width: {{ $attendanceRate }}%"></div>
                </div>
            </div>

            <dl class="divide-y divide-senat-line rounded-xl border border-senat-line bg-senat-surface px-4">
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-[12px] text-senat-muted">Total agenda tercatat</dt>
                    <dd class="text-[13px] font-semibold tabular-nums text-senat-ink">{{ $stats['total'] ?? 0 }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-[12px] text-senat-muted">Undangan dihadiri</dt>
                    <dd class="text-[13px] font-semibold tabular-nums text-senat-ink">{{ $stats['present'] ?? 0 }}/{{ $stats['invited'] ?? 0 }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 py-3">
                    <dt class="text-[12px] text-senat-muted">Agenda mendatang</dt>
                    <dd class="text-[13px] font-semibold tabular-nums text-senat-ink">{{ $upcomingCount }}</dd>
                </div>
            </dl>
        </div>
    </section>

</div>
@endsection
