@extends('layouts.public')

@section('title', '404 Halaman Tidak Ditemukan — Senat Akademik Polines')
@section('description', 'Halaman yang Anda cari tidak ditemukan di Portal Senat Akademik Politeknik Negeri Semarang.')

@section('content')
<section class="senat-shell py-16 sm:py-24">
    <div class="mx-auto max-w-xl rounded-[18px] border border-senat-line bg-white p-8 sm:p-10 text-center shadow-[0_8px_28px_rgba(13,26,41,0.08)]">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-senat-badgeLine bg-senat-badgeBg text-senat-link">
            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
            </svg>
        </div>

        <div class="mt-5 inline-flex items-center rounded-full border border-senat-badgeLine bg-senat-badgeBg px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-senat-link">
            404 · Halaman Tidak Ditemukan
        </div>

        <h1 class="mt-4 text-[26px] font-bold leading-tight tracking-tight text-senat-ink sm:text-[30px]">
            Halaman yang Anda Cari Tidak Ditemukan
        </h1>

        <p class="mt-3 text-[13.5px] leading-relaxed text-senat-body">
            Maaf, alamat halaman yang Anda tuju tidak tersedia, sudah dipindahkan, atau terdapat kesalahan penulisan URL.
        </p>

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('public.home') }}"
               class="senat-tap inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-senat-primary px-5 text-[13px] font-bold text-white shadow-[0_6px_18px_rgba(4,12,39,0.16)] transition hover:bg-senat-primary/90">
                <span>Kembali ke Beranda</span>
            </a>

            <button type="button"
                    onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='{{ route('public.home') }}'; }"
                    class="senat-tap inline-flex h-11 items-center justify-center rounded-lg border border-senat-border bg-white px-5 text-[13px] font-semibold text-senat-ink transition hover:bg-senat-surface">
                Halaman Sebelumnya
            </button>
        </div>
    </div>
</section>
@endsection
