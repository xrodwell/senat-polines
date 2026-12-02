{{--
    Partial — kartu agenda sidang pada 12B (Agenda & Presensi).
    Dipakai oleh portal/agenda.blade.php dengan $meeting dan closure $tanggalPanjang.
--}}
@php
    $meetingId = (int) ($meeting['id'] ?? 0);
    $status = $meeting['status'] ?? 'Terjadwal';
    $statusState = match ($status) {
        'Sedang Berlangsung' => 'success',
        'Terjadwal' => 'info',
        default => 'neutral',
    };
    $isFinished = mb_strtolower(trim($status)) === 'selesai';
    $myEntry = $myAttendanceMap[$meetingId] ?? null;
    $myHadir = (bool) ($myEntry['hadir'] ?? false);
@endphp

<article class="rounded-[14px] border p-5 transition-colors"
         :class="selectedMeetingId === {{ $meetingId }} ? 'border-senat-link bg-[#f0f7ff] shadow-sm' : 'border-senat-line bg-white hover:border-[#b9cde2]'">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
        <div class="min-w-0">
            <h3 class="text-[17px] font-bold leading-snug text-senat-ink">{{ $meeting['title'] }}</h3>
            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                <x-senat.badge :state="$statusState" :dot="false">{{ $status }}</x-senat.badge>
                <x-senat.badge state="neutral" :dot="false">{{ $meeting['type'] }}</x-senat.badge>
                <template x-if="isMeetingHadir({{ $meetingId }})">
                    <x-senat.badge state="success" :dot="false">✓ Anda Hadir</x-senat.badge>
                </template>
                @if ($myEntry && ! $myHadir && ! $isFinished)
                    <template x-if="!isMeetingHadir({{ $meetingId }})">
                        <x-senat.badge state="warning" :dot="false">Belum Presensi</x-senat.badge>
                    </template>
                @endif
            </div>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            @if (! $isFinished)
                <button type="button"
                        @click="selectMeetingForPresence({{ $meetingId }})"
                        :class="selectedMeetingId === {{ $meetingId }} ? 'bg-senat-primaryHover text-white ring-2 ring-[#b8d4f5]' : 'bg-senat-primary text-white hover:bg-senat-primaryHover'"
                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-md px-3.5 text-[12px] font-bold transition-colors">
                    <x-senat.icon name="scan" class="h-4 w-4 shrink-0" />
                    <span x-text="selectedMeetingId === {{ $meetingId }} ? 'Dipilih untuk Presensi' : (isMeetingHadir({{ $meetingId }}) ? 'Lihat Presensi' : 'Pilih & Presensi')"></span>
                </button>
            @else
                <button type="button"
                        @click="selectMeetingForPresence({{ $meetingId }})"
                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-md border border-senat-border bg-[#f8fafc] px-3.5 text-[12px] font-semibold text-senat-primary hover:border-senat-primary">
                    Detail Presensi
                </button>
            @endif
        </div>
    </div>

    <dl class="mt-4 grid grid-cols-1 gap-4 border-t border-senat-line pt-4 sm:grid-cols-3">
        <div>
            <dt class="flex items-center gap-1.5 text-[11px] font-medium text-senat-muted">
                <x-senat.icon name="calendar" class="h-4 w-4 shrink-0" /> Waktu
            </dt>
            <dd class="mt-1 text-[13px] font-semibold text-senat-ink">
                {{ $tanggalPanjang($meeting['date']) }} · {{ $meeting['time'] }}
            </dd>
        </div>
        <div>
            <dt class="flex items-center gap-1.5 text-[11px] font-medium text-senat-muted">
                <x-senat.icon name="map-pin" class="h-4 w-4 shrink-0" /> Lokasi
            </dt>
            <dd class="mt-1 text-[13px] font-semibold text-senat-ink">{{ $meeting['room'] }}</dd>
        </div>
        <div>
            <dt class="flex items-center gap-1.5 text-[11px] font-medium text-senat-muted">
                <x-senat.icon name="users" class="h-4 w-4 shrink-0" /> Penyelenggara
            </dt>
            <dd class="mt-1 text-[13px] font-semibold text-senat-ink">{{ $meeting['organizer'] ?? 'Senat Akademik' }}</dd>
        </div>
    </dl>

    <div class="mt-4 flex flex-wrap gap-x-6 gap-y-1 border-t border-senat-line pt-3 text-[11px] text-senat-muted">
        <p>Terundang: <span class="font-semibold text-senat-ink tabular-nums">{{ $meeting['total_invited'] }}</span> anggota</p>
        <p>Hadir tercatat: <span class="font-semibold text-senat-ink tabular-nums">{{ $meeting['present_count'] }}</span> anggota</p>
    </div>
</article>
