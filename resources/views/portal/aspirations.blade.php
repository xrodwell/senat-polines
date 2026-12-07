@extends('layouts.portal')

@section('title', 'Aspirasi & RUU Kampus — Portal Internal Senat Akademik Polines')

@section('content')
@php
    /**
     * 12E — Aspirasi & RUU Kampus (Figma node 2279:1075)
     */
    $regulationsList = is_array($regulations ?? null) ? $regulations : [];

    $stageKeyFor = static function (string $status): string {
        $s = mb_strtolower(trim($status));
        return match (true) {
            str_contains($s, 'sah') || str_contains($s, 'berlaku') || str_contains($s, 'selesai') => 'pengesahan',
            str_contains($s, 'pleno') || str_contains($s, 'sidang') || str_contains($s, 'pembahasan') => 'pleno',
            str_contains($s, 'kajian') || str_contains($s, 'harmoni') || str_contains($s, 'telaah') => 'kajian',
            default => 'draft',
        };
    };

    $stageCounts = [
        'draft' => 0,
        'kajian' => 0,
        'pleno' => 0,
        'pengesahan' => 0,
    ];
    $activeDrafts = [];

    foreach ($regulationsList as $reg) {
        if (! is_array($reg)) {
            continue;
        }
        $key = $stageKeyFor((string) ($reg['status'] ?? ''));
        $stageCounts[$key]++;
        if ($key !== 'pengesahan') {
            $activeDrafts[] = $reg;
        }
    }

    $pipeline = [
        ['no' => '01', 'title' => 'Draft', 'text' => 'Penyusunan awal', 'count' => $stageCounts['draft'], 'bg' => 'bg-[#eaf3fe]', 'chip' => 'bg-[#155ead]'],
        ['no' => '02', 'title' => 'Kajian', 'text' => 'Telaah & harmonisasi', 'count' => $stageCounts['kajian'], 'bg' => 'bg-[#f1eeff]', 'chip' => 'bg-[#603dcc]'],
        ['no' => '03', 'title' => 'Sidang Pleno', 'text' => 'Pembahasan resmi', 'count' => $stageCounts['pleno'], 'bg' => 'bg-[#fff4df]', 'chip' => 'bg-[#c56f00]'],
        ['no' => '04', 'title' => 'Pengesahan', 'text' => 'Dokumen berlaku', 'count' => $stageCounts['pengesahan'], 'bg' => 'bg-[#eaf8f0]', 'chip' => 'bg-[#147a4a]'],
    ];

    $statusState = static function (string $status): string {
        $s = mb_strtolower($status);
        return match (true) {
            str_contains($s, 'ditindaklanjuti') || str_contains($s, 'diterima') || str_contains($s, 'selesai') => 'success',
            str_contains($s, 'telaah') || str_contains($s, 'ditinjau') || str_contains($s, 'proses') => 'warning',
            default => 'neutral',
        };
    };

    $aspirationStatuses = collect($aspirations ?? [])
        ->pluck('status')
        ->filter()
        ->unique()
        ->values()
        ->all();
@endphp

<div class="mx-auto w-full max-w-[1116px] space-y-6">

    {{-- ================= PAGE HEADER ================= --}}
    <header>
        <h1 class="text-[25px] font-bold leading-tight tracking-tight text-senat-ink">Aspirasi &amp; RUU Kampus</h1>
        <p class="mt-1.5 text-[13px] text-senat-muted">Lacak aspirasi, naskah akademik, dan proses RUU Kampus secara transparan.</p>
    </header>

    {{-- ================= PIPELINE ================= --}}
    <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <x-senat.badge state="info" :dot="false">Alur Legislasi Senat</x-senat.badge>
            <span class="text-[12px] font-medium tabular-nums text-senat-muted">{{ count($regulationsList) }} produk hukum tercatat</span>
        </div>
        <h2 class="mt-3 text-[20px] font-bold text-senat-ink">Tahap pembentukan RUU Kampus</h2>
        <p class="mt-1.5 max-w-[800px] text-[13px] leading-relaxed text-senat-muted">
            Status mengikuti alur dokumen: Draft, Kajian, Sidang Pleno, dan Pengesahan.
        </p>

        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($pipeline as $stage)
                <div class="{{ $stage['bg'] }} rounded-[12px] px-4 py-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex h-[30px] w-[30px] items-center justify-center rounded-[15px] {{ $stage['chip'] }} text-[11px] font-bold text-white tabular-nums">
                            {{ $stage['no'] }}
                        </span>
                        <span class="rounded-full bg-white/80 px-2.5 py-0.5 text-[11px] font-semibold tabular-nums text-senat-ink">
                            {{ $stage['count'] }} berkas
                        </span>
                    </div>
                    <p class="mt-3 text-[14px] font-semibold text-senat-ink">{{ $stage['title'] }}</p>
                    <p class="mt-0.5 text-[11px] text-senat-muted">{{ $stage['text'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[730px_1fr] xl:items-start">

        {{-- ================= ASPIRASI MASUK ================= --}}
        <section x-data="{ q: '', statusFilter: 'semua' }"
                 class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-[18px] font-bold text-senat-ink">Aspirasi Masuk</h2>
                    <p class="mt-0.5 text-[12px] tabular-nums text-senat-muted">{{ count($aspirations) }} aspirasi tercatat</p>
                </div>
                <x-senat.button size="sm" icon="plus" :href="route('public.aspirations')">Buat Aspirasi</x-senat.button>
            </div>

            {{-- Filter & Pencarian ringkas --}}
            <div class="mt-4 space-y-2.5 border-b border-senat-line pb-3.5">
                <div class="flex items-center gap-2 rounded-lg border border-senat-line bg-senat-surface px-3">
                    <x-senat.icon name="search" class="h-4 w-4 shrink-0 text-senat-muted" />
                    <label for="aspirasi-cari" class="sr-only">Cari aspirasi</label>
                    <input id="aspirasi-cari" type="search" x-model="q"
                           placeholder="Cari judul aspirasi, kode tiket, atau komisi..."
                           class="h-9 min-w-0 flex-1 border-0 bg-transparent p-0 text-[13px] text-senat-ink placeholder:text-senat-muted focus:outline-none focus:ring-0">
                </div>

                @if (! empty($aspirationStatuses))
                    <div class="flex items-center gap-2 overflow-x-auto py-0.5 [&::-webkit-scrollbar]:h-1 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-200">
                        <button type="button" @click="statusFilter = 'semua'"
                                :class="statusFilter === 'semua' ? 'bg-senat-primary text-white shadow-xs' : 'bg-[#eef4fc] text-senat-link hover:bg-[#dceafb]'"
                                class="shrink-0 whitespace-nowrap rounded-full px-3 py-1 text-[11.5px] font-semibold transition-colors">
                            Semua
                        </button>
                        @foreach ($aspirationStatuses as $st)
                            <button type="button" @click="statusFilter = @js($st)"
                                    :class="statusFilter === @js($st) ? 'bg-senat-primary text-white shadow-xs' : 'bg-[#eef4fc] text-senat-link hover:bg-[#dceafb]'"
                                    class="shrink-0 whitespace-nowrap rounded-full px-3 py-1 text-[11.5px] font-semibold transition-colors">
                                {{ $st }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <ul class="mt-1 divide-y divide-senat-line lg:max-h-[420px] lg:min-h-[220px] lg:overflow-y-auto lg:overscroll-contain lg:pr-2 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-300 hover:[&::-webkit-scrollbar-thumb]:bg-slate-400">
                @forelse ($aspirations as $aspiration)
                    <li class="flex flex-col gap-2 py-4 first:pt-3 last:pb-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4"
                        x-show="(statusFilter === 'semua' || statusFilter === @js($aspiration['status'])) && (q === '' || @js(mb_strtolower($aspiration['subject'] . ' ' . $aspiration['sender_category'] . ' ' . $aspiration['committee_target'] . ' ' . $aspiration['ticket_code'])).includes(q.toLowerCase()))">
                        <div class="min-w-0 flex-1">
                            <p class="text-[14px] font-semibold leading-snug text-senat-ink">{{ $aspiration['subject'] }}</p>
                            <p class="mt-1 text-[12px] text-senat-muted">
                                {{ $aspiration['sender_category'] }} · {{ $aspiration['committee_target'] }}
                            </p>
                            <p class="mt-1 text-[11px] tabular-nums text-senat-muted">
                                {{ $aspiration['ticket_code'] }} · {{ $aspiration['submitted_at'] }}
                            </p>
                        </div>
                        <x-senat.badge class="shrink-0 self-start" :state="$statusState($aspiration['status'])" :dot="false">
                            {{ $aspiration['status'] }}
                        </x-senat.badge>
                    </li>
                @empty
                    <li class="py-4"><p class="text-[13px] text-senat-muted">Belum ada aspirasi yang tercatat.</p></li>
                @endforelse
            </ul>
        </section>

        {{-- ================= PUBLIC HEARING DIGITAL ================= --}}
        <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-[18px] font-bold text-senat-ink">Public Hearing Digital</h2>
                @if (count($activeDrafts) > 0)
                    <x-senat.badge state="warning" :dot="false">{{ count($activeDrafts) }} draf aktif</x-senat.badge>
                @endif
            </div>
            <p class="mt-2 text-[13px] leading-relaxed text-senat-muted">
                Draf peraturan yang sedang dalam tahap penyusunan, kajian, atau harmonisasi sebelum pengesahan.
            </p>

            @if (count($activeDrafts) > 0)
                <ul class="mt-4 divide-y divide-senat-line rounded-xl border border-senat-line bg-senat-surface px-4">
                    @foreach (array_slice($activeDrafts, 0, 3) as $draft)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-[13px] font-semibold leading-snug text-senat-ink">{{ $draft['title'] }}</p>
                                <x-senat.badge class="shrink-0" state="info" :dot="false">{{ $draft['status'] }}</x-senat.badge>
                            </div>
                            <p class="mt-1 text-[11px] text-senat-muted">{{ $draft['category'] }} · {{ $draft['nomor'] }}</p>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="mt-4 rounded-xl border border-[#ccead8] bg-[#eaf8f0] p-4">
                    <div class="flex items-start gap-3">
                        <x-senat.icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-[#116a3c]" />
                        <div>
                            <p class="text-[13px] font-semibold text-senat-ink">Tidak ada draf menunggu masukan</p>
                            <p class="mt-1 text-[12px] text-senat-muted">Seluruh {{ $stageCounts['pengesahan'] }} peraturan tercatat saat ini sudah disahkan.</p>
                        </div>
                    </div>
                </div>
            @endif

            <x-senat.button class="mt-5 w-full justify-center" variant="secondary" icon="file-text" :href="route('public.regulations')">Lihat Draf &amp; Regulasi</x-senat.button>
        </section>
    </div>

</div>
@endsection
