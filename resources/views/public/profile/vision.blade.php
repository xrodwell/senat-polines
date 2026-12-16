@extends('layouts.public')

@section('title', 'Visi & Misi Senat Akademik — Senat Akademik Politeknik Negeri Semarang')
@section('description', 'Visi kelembagaan dan misi strategis Senat Akademik Politeknik Negeri Semarang dalam mengawal mutu pendidikan vokasi terapan.')

@section('content')

    {{-- 02A — Profil · Visi & Misi (Figma node 2019:2) --}}
    <x-senat.page-hero
        eyebrow="Mengenal Senat Akademik"
        title="Visi & Misi Senat Akademik"
        subtitle="Komitmen kelembagaan dalam mewujudkan tata kelola akademik berintegritas, mandiri, dan berdaya saing global di Politeknik Negeri Semarang."
    />

    @php
        $pilarNilai = ['Integritas Keilmuan', 'Otonomi & Etika', 'Akuntabilitas Publik'];

        $visiSenat = 'Menjadi lembaga normatif akademik terpercaya yang mengawal integritas keilmuan, kebebasan akademik, dan keunggulan pendidikan vokasi terapan berstandar internasional di Politeknik Negeri Semarang.';

        $misiSenat = [
            [
                'title' => 'Kebijakan & Kurikulum Vokasi Terapan',
                'body' => 'Menetapkan norma dan kebijakan penyelenggaraan pendidikan vokasi yang adaptif terhadap transformasi industri global.',
            ],
            [
                'title' => 'Pengawasan Mutu & Kebebasan Akademik',
                'body' => 'Mengawasi pelaksanaan standar penjaminan mutu, etika keilmuan, dan kebebasan mimbar akademik secara objektif dan adil.',
            ],
            [
                'title' => 'Pertimbangan Strategis & Akreditasi',
                'body' => 'Memberikan rekomendasi atas pembukaan prodi, restrukturisasi kurikulum, dan pengusulan kenaikan jabatan fungsional dosen.',
            ],
            [
                'title' => 'Penyaluran Aspirasi & Tata Kelola Transparan',
                'body' => 'Menjembatani aspirasi sivitas akademika guna memperkuat tata kelola Polines yang transparan, profesional, dan akuntabel.',
            ],
        ];
    @endphp

    {{-- ================= ARAH KEBIJAKAN & LANDASAN NILAI ================= --}}
    <section class="senat-shell pb-14 pt-9 lg:pb-16 lg:pt-10">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.1em] text-senat-hero">Arah Kebijakan &amp; Landasan Nilai</p>
            <h2 class="mt-3 text-[22px] font-bold leading-[1.2] text-[#0f172a]">Visi Kelembagaan &amp; Misi Strategis Senat</h2>
            <p class="mt-3 max-w-[1264px] text-[13.5px] leading-[1.5] text-senat-muted">
                Pedoman filosofis dan komitmen normatif Senat Akademik dalam mengawal mutu pendidikan vokasi terapan Politeknik Negeri Semarang.
            </p>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,520fr)_minmax(0,720fr)]">

            {{-- Card — Visi Senat Akademik --}}
            <article class="relative overflow-hidden rounded-[10px] bg-senat-primary lg:min-h-[460px]">
                <div class="absolute inset-x-0 top-0 h-1 bg-senat-orange" aria-hidden="true"></div>

                <div class="p-8">
                    <span class="inline-flex h-6 items-center rounded-[4px] bg-white/15 px-[18px] text-[10.5px] font-bold uppercase tracking-[0.06em] text-white">
                        Visi Senat
                    </span>

                    <p class="mt-6 select-none text-[48px] font-bold leading-[0.6] text-senat-orange" aria-hidden="true">&ldquo;</p>

                    <p class="mt-5 max-w-[456px] text-[17px] font-semibold leading-[1.4] text-white">{{ $visiSenat }}</p>

                    <div class="mt-7 h-px w-full max-w-[456px] bg-white/15" aria-hidden="true"></div>

                    <p class="mt-5 text-[11px] font-bold uppercase tracking-[0.06em] text-senat-orange">3 Pilar Nilai Utama :</p>

                    <ul class="mt-4 max-w-[456px] space-y-2">
                        @foreach ($pilarNilai as $pilar)
                            <li class="flex h-8 items-center gap-4 rounded-[6px] bg-white/[0.08] px-3.5 text-[12.5px] font-medium text-white">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-senat-orange" aria-hidden="true"></span>
                                {{ $pilar }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </article>

            {{-- Card — Misi Senat Akademik --}}
            <article class="relative overflow-hidden rounded-[10px] border border-[#e2e8f0] bg-white lg:min-h-[460px]">
                <div class="absolute inset-x-0 top-0 h-1 bg-senat-hero" aria-hidden="true"></div>

                <div class="p-8">
                    <span class="inline-flex h-6 items-center rounded-[4px] bg-senat-badgeBg px-[18px] text-[10.5px] font-bold uppercase tracking-[0.06em] text-senat-hero">
                        Misi Strategis
                    </span>

                    <h3 class="mt-4 text-[16px] font-bold leading-snug text-[#0f172a]">4 Pilar Misi &amp; Komitmen Kelembagaan Senat</h3>

                    <ul class="mt-5 space-y-2.5">
                        @foreach ($misiSenat as $misi)
                            <li class="flex gap-3 rounded-[6px] border border-[#f1f5f9] bg-[#f8fafc] px-[15px] py-[13px]">
                                <span class="mt-[1px] flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-senat-primary text-[11px] font-bold text-white tabular-nums">
                                    {{ $loop->iteration }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[13.5px] font-bold leading-snug text-[#0f172a]">{{ $misi['title'] }}</p>
                                    <p class="mt-1 text-[12px] leading-[1.45] text-[#475569]">{{ $misi['body'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </article>
        </div>
    </section>

@endsection
