{{--
    Partial — kartu jadwal agenda rapat pada 12B (Agenda & Presensi).
    Dipakai oleh portal/agenda.blade.php dengan $meeting, $tanggalPanjang, dan opsional $showPresensiButton.
--}}
@php
    $showPresensiButton = $showPresensiButton ?? true;
    $status = $meeting['status'] ?? 'Terjadwal';
    $statusLower = strtolower((string) $status);
    $statusState = match (true) {
        in_array($statusLower, ['sedang berlangsung', 'berlangsung', 'aktif', 'open', 'dibuka'], true) => 'success',
        in_array($statusLower, ['terjadwal', 'dijadwalkan'], true) => 'info',
        default => 'neutral',
    };

    $myStatus = strtolower((string) ($meeting['my_attendance']['status_kehadiran'] ?? 'menunggu'));
    $myStatusUi = match ($myStatus) {
        'hadir' => ['label' => 'Hadir', 'state' => 'success'],
        'izin' => ['label' => 'Izin', 'state' => 'info'],
        'tidak_hadir' => ['label' => 'Tidak Hadir', 'state' => 'danger'],
        default => ['label' => 'Belum Presensi', 'state' => 'warning'],
    };
@endphp

<article class="rounded-[14px] border border-senat-line {{ $showPresensiButton ? 'bg-[#eaf3fe]' : 'bg-white' }} p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <h3 class="text-[18px] font-bold leading-snug text-senat-ink">{{ $meeting['title'] }}</h3>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-senat.badge :state="$myStatusUi['state']" :dot="false">{{ $myStatusUi['label'] }}</x-senat.badge>
                <x-senat.badge state="neutral" :dot="false">{{ $meeting['type'] }}</x-senat.badge>
                <x-senat.badge :state="$statusState" :dot="false">{{ $status }}</x-senat.badge>
            </div>
        </div>

        @if ($showPresensiButton)
            <div class="flex shrink-0 items-center">
                <a href="{{ route('portal.agenda.presensi', ['rapat' => $meeting['id']]) }}"
                   class="senat-tap inline-flex h-9 items-center justify-center rounded-lg bg-senat-primary px-4 text-[12px] font-semibold text-white shadow-xs transition hover:bg-senat-primary/90">
                    Presensi
                </a>
            </div>
        @endif
    </div>

    <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3 border-t border-senat-line/70 pt-4">
        <div>
            <dt class="flex items-center gap-2 text-[11px] font-medium text-senat-muted">
                <span aria-hidden="true"><x-senat.icon name="calendar" class="h-[18px] w-[18px]" /></span> Waktu
            </dt>
            <dd class="mt-1 text-[13px] font-semibold text-senat-ink">
                {{ $tanggalPanjang($meeting['date']) }} · {{ $meeting['time'] }}
            </dd>
        </div>
        <div>
            <dt class="flex items-center gap-2 text-[11px] font-medium text-senat-muted">
                <span aria-hidden="true"><x-senat.icon name="folder" class="h-[18px] w-[18px]" /></span> Lokasi
            </dt>
            <dd class="mt-1 text-[13px] font-semibold text-senat-ink">{{ $meeting['room'] }}</dd>
        </div>
        <div>
            <dt class="text-[11px] font-medium text-senat-muted">Partisipasi Sidang</dt>
            <dd class="mt-1 text-[13px] font-semibold text-senat-ink tabular-nums">
                {{ $meeting['present_count'] ?? 0 }} / {{ $meeting['total_invited'] ?? 0 }} Hadir
            </dd>
        </div>
    </dl>
</article>
