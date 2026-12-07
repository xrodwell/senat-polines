@php
    $prefix = $selectorPrefix ?? 'presensi';

    $formatMeetingStatus = function (?string $rawStatus): array {
        $s = strtolower(trim((string) $rawStatus));
        if (in_array($s, ['sedang berlangsung', 'berlangsung', 'aktif', 'open', 'dibuka'], true)) {
            return [
                'label' => 'Sedang Berlangsung',
                'pill' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ];
        }
        if (in_array($s, ['terjadwal', 'dijadwalkan'], true)) {
            return [
                'label' => 'Terjadwal',
                'pill' => 'bg-amber-50 text-amber-700 border-amber-200',
            ];
        }
        if (in_array($s, ['selesai', 'ditutup', 'closed'], true)) {
            return [
                'label' => 'Selesai',
                'pill' => 'bg-slate-100 text-slate-600 border-slate-200',
            ];
        }
        return [
            'label' => $rawStatus ? ucfirst($rawStatus) : 'Draft',
            'pill' => 'bg-sky-50 text-sky-700 border-sky-200',
        ];
    };

    $selectedMeetingItem = collect($availableMeetings)->first(function ($m) use ($selectedMeetingId) {
        $id = $m['id'] ?? ($m['id_rapat'] ?? null);
        return (string) $id === (string) $selectedMeetingId;
    }) ?? ($availableMeetings[0] ?? null);

    $selectedMeta = $formatMeetingStatus($selectedMeetingItem['status'] ?? 'Terjadwal');

    $meetingDatesJson = collect($availableMeetings)->map(function ($m) {
        return !empty($m['date']) ? \Illuminate\Support\Carbon::parse($m['date'])->format('Y-m-d') : '';
    })->filter()->values()->all();
@endphp

<div x-data="{ openMeetingMenu: false, filterDate: '', availableDates: @js($meetingDatesJson) }"
     class="rounded-[14px] border border-senat-sidebarLine bg-white p-4 shadow-sm flex flex-wrap items-end justify-between gap-3">
    <div class="flex flex-wrap items-end gap-3 min-w-0 flex-1">
        <div class="min-w-[260px] flex-1 relative"
             @click.outside="openMeetingMenu = false"
             @keydown.escape.window="openMeetingMenu = false">
            <label id="select-meeting-{{ $prefix }}-label" class="text-[10.5px] font-bold uppercase tracking-wider text-senat-muted block">Pilih Agenda Sidang (Aktif / Terjadwal / Riwayat):</label>

            <button type="button"
                    id="select-meeting-{{ $prefix }}"
                    @click="openMeetingMenu = !openMeetingMenu"
                    :aria-expanded="openMeetingMenu"
                    aria-labelledby="select-meeting-{{ $prefix }}-label"
                    class="mt-1.5 flex h-10 w-full items-center justify-between gap-3 rounded-xl border border-senat-border bg-slate-50 px-3.5 text-left transition hover:bg-white focus:border-senat-link focus:bg-white focus:outline-none focus:ring-2 focus:ring-senat-link/20">
                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold shrink-0 {{ $selectedMeta['pill'] }}">
                        {{ $selectedMeta['label'] }}
                    </span>
                    <span class="truncate text-[13px] font-bold text-senat-ink">
                        {{ $selectedMeetingItem['title'] ?? ($selectedMeetingItem['nama_agenda'] ?? 'Sidang Senat') }}
                    </span>
                    @if (!empty($selectedMeetingItem['date']))
                        <span class="text-[11.5px] font-medium text-senat-muted shrink-0">
                            · {{ \Illuminate\Support\Carbon::parse($selectedMeetingItem['date'])->format('d M Y') }}
                        </span>
                    @endif
                </div>
                <svg class="h-4 w-4 shrink-0 text-senat-muted transition-transform duration-150"
                     :class="openMeetingMenu ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            {{-- Dropdown List --}}
            <div x-show="openMeetingMenu"
                 x-cloak
                 x-transition.opacity.duration.120ms
                 class="absolute left-0 right-0 z-40 mt-1.5 max-h-80 overflow-y-auto rounded-xl border border-senat-sidebarLine bg-white p-1.5 shadow-xl">
                @foreach ($availableMeetings as $m)
                    @php
                        $mId = $m['id'] ?? ($m['id_rapat'] ?? '');
                        $isSelected = (string) $selectedMeetingId === (string) $mId;
                        $meta = $formatMeetingStatus($m['status'] ?? 'Terjadwal');
                        $mDateIso = !empty($m['date']) ? \Illuminate\Support\Carbon::parse($m['date'])->format('Y-m-d') : '';
                    @endphp
                    <button type="button"
                            wire:key="meeting-opt-{{ $prefix }}-{{ $mId }}"
                            x-show="!filterDate || filterDate === '{{ $mDateIso }}'"
                            @click="openMeetingMenu = false; $wire.selectMeeting('{{ $mId }}')"
                            class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left transition {{ $isSelected ? 'bg-senat-badgeBg/70 ring-1 ring-senat-badgeLine' : 'hover:bg-slate-50' }}">
                        <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2.5">
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[10.5px] font-bold shrink-0 {{ $meta['pill'] }}">
                                {{ $meta['label'] }}
                            </span>
                            <span class="min-w-0 flex-1 truncate text-[12.5px] {{ $isSelected ? 'font-bold text-senat-primary' : 'font-semibold text-senat-ink' }}">
                                {{ $m['title'] ?? ($m['nama_agenda'] ?? 'Sidang Senat') }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-[11px] font-mono text-senat-muted">
                                {{ \Illuminate\Support\Carbon::parse($m['date'] ?? now())->format('d M Y') }}
                            </span>
                            @if ($isSelected)
                                <span class="text-senat-link font-bold text-[13px]">✓</span>
                            @endif
                        </div>
                    </button>
                @endforeach
                <div x-show="filterDate && !availableDates.includes(filterDate)"
                     x-cloak
                     class="px-3 py-4 text-center text-[12px] text-senat-muted">
                    Tidak ada agenda sidang pada tanggal tersebut.
                </div>
            </div>
        </div>

        {{-- Filter Tanggal --}}
        <div class="shrink-0 flex items-center gap-1.5">
            <input id="filter-meeting-date-{{ $prefix }}"
                   type="date"
                   aria-label="Filter Tanggal"
                   x-model="filterDate"
                   @change="if (filterDate) openMeetingMenu = true"
                   class="h-10 rounded-xl border border-senat-border bg-slate-50 px-3 text-[12px] font-semibold text-senat-ink focus:border-senat-link focus:bg-white focus:outline-none focus:ring-2 focus:ring-senat-link/20">
            <button type="button"
                    x-show="filterDate !== ''"
                    x-cloak
                    @click="filterDate = ''"
                    title="Reset filter tanggal"
                    class="h-10 rounded-xl border border-senat-border bg-white px-2.5 text-[11px] font-semibold text-senat-muted hover:bg-slate-50 hover:text-senat-ink">
                ✕
            </button>
        </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('admin.preview', ['tab' => 'Jadwal & Agenda Sidang']) }}"
           class="senat-tap inline-flex h-10 items-center gap-1.5 rounded-xl border border-senat-border bg-white px-3.5 text-[12px] font-semibold text-senat-body hover:bg-slate-50 shadow-2xs">
            <span>+ Buat Sidang Baru</span>
        </a>
    </div>
</div>
