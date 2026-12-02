@extends('layouts.portal')

@section('title', 'Notulensi & Risalah — Portal Internal Senat Akademik Polines')

@section('content')
@php
    /**
     * 12C — Notulensi & Risalah
     */
    $bulanId = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $tanggal = static function (?string $value) use ($bulanId): string {
        if (! $value) {
            return '-';
        }
        $ts = strtotime($value);

        return $ts ? date('j', $ts) . ' ' . $bulanId[(int) date('n', $ts)] . ' ' . date('Y', $ts) : $value;
    };

    $notulensiMap = $notulensiByMeeting ?? [];
    $defaultMeeting = collect($meetings)->first(fn ($m) => isset($notulensiMap[(int) ($m['id'] ?? 0)]))
        ?? collect($meetings)->first(fn ($m) => ($m['status'] ?? '') === 'Sedang Berlangsung' || str_contains((string) ($m['type'] ?? ''), 'Pleno'))
        ?? ($meetings[0] ?? null);

    $formattedMeetings = collect($meetings)->map(function (array $m) use ($tanggal): array {
        $m['date_formatted'] = $tanggal($m['date'] ?? null);

        return $m;
    })->values()->all();

    $meetingById = collect($formattedMeetings)->keyBy('id');
    $notulensiList = collect($notulensiMap)->map(function (array $n) use ($meetingById, $tanggal): array {
        $m = $meetingById->get((int) ($n['id_rapat'] ?? 0));
        $n['meeting_title'] = $n['meeting_title'] ?: ($m['title'] ?? ('Agenda #' . ($n['id_rapat'] ?? '')));
        $n['meeting_type'] = $m['type'] ?? 'Rapat Senat';
        $n['meeting_date'] = $m['date_formatted'] ?? $tanggal($n['tanggal'] ?? null);

        return $n;
    })->values()->all();

    $formattedUploads = collect($myUploads ?? [])->values()->all();

    $risalah = array_values(array_filter($archives, fn ($a) => str_contains($a['category'] ?? '', 'Notulen')
        || str_contains($a['category'] ?? '', 'Struktur')
        || str_contains($a['category'] ?? '', 'Organisasi')));
    $keputusan = array_values(array_filter($archives, fn ($a) => ! in_array($a, $risalah, true)));
@endphp

<script>
window.senatMinutesWorkspace = function (config) {
    return {
        tab: 'ringkasan',
        overviewTab: 'notulensi',
        meetings: config.meetings || [],
        notulensiMap: config.notulensiMap || {},
        notulensiList: config.notulensiList || [],
        myUploads: config.myUploads || [],
        userId: Number(config.userId || 0),
        baseUrl: config.baseUrl || '',
        csrfToken: config.csrfToken || '',
        selectedId: config.defaultId ? Number(config.defaultId) : null,

        attachments: [],
        loadingDocs: false,
        uploading: false,
        dragging: false,
        uploadError: '',
        uploadSuccess: '',

        init() {
            if (this.selectedId) {
                this.loadWorkspace();
            }
        },

        get selectedMeeting() {
            if (!this.selectedId) return null;
            return this.meetings.find(m => Number(m.id) === Number(this.selectedId)) || null;
        },

        get currentNotulen() {
            if (!this.selectedId) return null;
            return this.notulensiMap[this.selectedId] || this.notulensiMap[String(this.selectedId)] || null;
        },

        get myMeetingAttachments() {
            return this.attachments.filter(doc => doc.mine);
        },

        selectMeeting(id) {
            this.selectedId = id ? Number(id) : null;
            this.uploadError = '';
            this.uploadSuccess = '';
            this.loadWorkspace();
        },

        openFromOverview(id) {
            this.selectMeeting(id);
            const el = document.getElementById('detail-risalah');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        async loadWorkspace() {
            const idRapat = this.selectedId;
            if (!idRapat) {
                this.attachments = [];
                return;
            }
            this.loadingDocs = true;
            try {
                const res = await fetch(`${this.baseUrl}/portal/attendance/${idRapat}/workspace`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                if (Number(this.selectedId) !== Number(idRapat)) return;
                this.attachments = Array.isArray(data.lampiran) ? data.lampiran.map(r => this.mapAttachment(r)) : [];
            } catch (e) {
                this.attachments = [];
            } finally {
                this.loadingDocs = false;
            }
        },

        mapAttachment(r) {
            return {
                id: r.id_lampiran || r.id,
                name: r.nama || 'Dokumen',
                size: Number(r.ukuran || 0),
                url: r.url || '#',
                by: r.user && r.user.nama ? r.user.nama : 'Anggota',
                mine: Number(r.id_user || 0) === this.userId,
                time: this.formatTime(r.created_at),
            };
        },

        async uploadFiles(fileList) {
            if (!this.selectedId || !fileList || fileList.length === 0) return;
            this.uploadError = '';
            this.uploadSuccess = '';
            this.uploading = true;

            let uploadedCount = 0;
            try {
                for (const file of Array.from(fileList)) {
                    const form = new FormData();
                    form.append('file', file);

                    const res = await fetch(`${this.baseUrl}/portal/attendance/${this.selectedId}/lampiran`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: form,
                    });

                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || !json.ok) {
                        throw new Error(json.message || 'Gagal mengunggah berkas.');
                    }
                    if (json.lampiran) {
                        const mapped = this.mapAttachment(json.lampiran);
                        this.attachments.unshift(mapped);
                        this.myUploads.unshift({
                            id: mapped.id,
                            id_rapat: this.selectedId,
                            meeting_title: this.selectedMeeting ? this.selectedMeeting.title : ('Rapat #' + this.selectedId),
                            name: mapped.name,
                            size: mapped.size,
                            url: mapped.url,
                            created_at: json.lampiran.created_at || '',
                        });
                    }
                    uploadedCount++;
                }
                if (uploadedCount > 0) {
                    this.uploadSuccess = uploadedCount + ' dokumen berhasil diunggah.';
                }
            } catch (e) {
                this.uploadError = e.message || 'Terjadi kesalahan saat mengunggah dokumen.';
            } finally {
                this.uploading = false;
            }
        },

        handleFileSelect(event) {
            const files = event.target.files;
            this.uploadFiles(files);
            event.target.value = '';
        },

        handleDrop(event) {
            this.dragging = false;
            if (event.dataTransfer && event.dataTransfer.files) {
                this.uploadFiles(event.dataTransfer.files);
            }
        },

        async removeAttachment(docId) {
            const doc = this.attachments.find(d => Number(d.id) === Number(docId));
            if (!doc || !this.selectedId) return;
            this.uploadError = '';
            this.uploadSuccess = '';
            try {
                const res = await fetch(`${this.baseUrl}/portal/attendance/${this.selectedId}/lampiran/${doc.id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                    },
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.ok) {
                    throw new Error(json.message || 'Gagal menghapus dokumen.');
                }
                this.attachments = this.attachments.filter(d => Number(d.id) !== Number(doc.id));
                this.myUploads = this.myUploads.filter(u => Number(u.id) !== Number(doc.id));
            } catch (e) {
                this.uploadError = e.message || 'Tidak dapat menghapus dokumen.';
            }
        },

        extOf(name) {
            const parts = String(name || '').split('.');
            return parts.length > 1 ? parts.pop().toUpperCase().slice(0, 4) : 'FILE';
        },

        formatBytes(bytes) {
            if (!bytes || bytes <= 0) return 'Tautan';
            const units = ['B', 'KB', 'MB', 'GB'];
            let i = 0;
            let v = bytes;
            while (v >= 1024 && i < units.length - 1) {
                v /= 1024;
                i++;
            }
            return (v < 10 && i > 0 ? v.toFixed(1) : Math.round(v)) + ' ' + units[i];
        },

        formatTime(iso) {
            if (!iso) return '';
            const d = new Date(iso);
            if (isNaN(d.getTime())) return '';
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }) + ' ' +
                String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        },
    };
};
</script>

<div class="mx-auto w-full max-w-[1116px] space-y-6"
     x-data="senatMinutesWorkspace({
         meetings: @js($formattedMeetings),
         notulensiMap: @js($notulensiMap),
         notulensiList: @js($notulensiList),
         myUploads: @js($formattedUploads),
         userId: {{ (int) ($idUser ?? 0) }},
         defaultId: {{ $defaultMeeting ? (int) $defaultMeeting['id'] : 'null' }},
         baseUrl: @js(url('/')),
         csrfToken: @js(csrf_token()),
     })">

    {{-- ================= PAGE HEADER ================= --}}
    <header>
        <h1 class="text-[25px] font-bold leading-tight tracking-tight text-senat-ink">Notulensi &amp; Risalah</h1>
        <p class="mt-1.5 text-[13px] text-senat-muted">Risalah resmi sidang, keputusan rapat, dan dokumen unggahan anggota per agenda.</p>
    </header>

    {{-- ================= HEADER NOTULEN & PEMILIH RAPAT ================= --}}
    <section id="detail-risalah" class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-col gap-3 border-b border-senat-line pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-3">
                <label for="pilih-rapat-notulen" class="shrink-0 text-[12px] font-semibold text-senat-muted">Agenda Rapat:</label>
                @if (! empty($formattedMeetings))
                    <select id="pilih-rapat-notulen"
                            x-model.number="selectedId"
                            @change="selectMeeting(selectedId)"
                            class="h-9 min-w-0 flex-1 rounded-lg border border-senat-line bg-senat-surface px-3 text-[13px] font-medium text-senat-ink focus:border-senat-link focus:outline-none sm:max-w-[520px]">
                        @foreach ($formattedMeetings as $m)
                            <option value="{{ $m['id'] }}">{{ $m['type'] }} — {{ $m['title'] }} ({{ $m['date_formatted'] }})</option>
                        @endforeach
                    </select>
                @else
                    <span class="text-[13px] text-senat-muted">Belum ada agenda rapat tercatat.</span>
                @endif
            </div>

            <div class="shrink-0">
                <template x-if="currentNotulen && currentNotulen.pdf_url">
                    <a :href="currentNotulen.pdf_url" target="_blank" rel="noopener noreferrer"
                       class="inline-flex h-9 items-center justify-center gap-2 rounded-md bg-senat-primary px-4 text-[12px] font-bold text-white transition-colors hover:bg-senat-primaryHover">
                        <x-senat.icon name="download" class="h-4 w-4 shrink-0" />
                        Unduh Risalah PDF
                    </a>
                </template>
                <template x-if="!currentNotulen || !currentNotulen.pdf_url">
                    <span class="inline-flex h-9 items-center rounded-md border border-senat-line bg-slate-100 px-3.5 text-[11.5px] font-semibold text-slate-500">
                        Risalah PDF belum terbit
                    </span>
                </template>
            </div>
        </div>

        <template x-if="selectedMeeting">
            <div class="mt-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full px-2.5 py-[3px] text-[10px] font-bold uppercase tracking-[0.06em]"
                          :class="selectedMeeting.status === 'Sedang Berlangsung' ? 'bg-[#eaf8f0] text-[#116a3c]' : (selectedMeeting.status === 'Terjadwal' ? 'bg-[#eaf3fe] text-senat-link' : 'bg-slate-100 text-senat-muted')"
                          x-text="selectedMeeting.status"></span>
                    <template x-if="currentNotulen && currentNotulen.status">
                        <span class="inline-flex items-center rounded-full bg-[#fff4df] px-2.5 py-[3px] text-[10px] font-bold uppercase tracking-[0.06em] text-[#975c00]"
                              x-text="'Notulen: ' + currentNotulen.status"></span>
                    </template>
                </div>

                <h2 class="mt-3 text-[20px] font-bold leading-snug text-senat-ink" x-text="selectedMeeting.type || 'Risalah Sidang'"></h2>
                <p class="mt-1.5 max-w-[850px] text-[13px] leading-relaxed text-senat-muted" x-text="selectedMeeting.title"></p>

                <dl class="mt-5 grid grid-cols-1 gap-4 border-t border-senat-line pt-4 sm:grid-cols-2">
                    <div>
                        <dt class="flex items-center gap-2 text-[11px] font-medium text-senat-muted"><x-senat.icon name="calendar" class="h-[16px] w-[16px]" /> Waktu</dt>
                        <dd class="mt-1 text-[13px] font-semibold text-senat-ink" x-text="selectedMeeting.date_formatted + ' · ' + selectedMeeting.time"></dd>
                    </div>
                    <div>
                        <dt class="flex items-center gap-2 text-[11px] font-medium text-senat-muted"><x-senat.icon name="map-pin" class="h-[16px] w-[16px]" /> Lokasi</dt>
                        <dd class="mt-1 text-[13px] font-semibold text-senat-ink" x-text="selectedMeeting.room"></dd>
                    </div>
                </dl>
            </div>
        </template>
    </section>

    {{-- ================= TABS ================= --}}
    <div class="overflow-hidden rounded-[14px] border border-senat-line bg-white shadow-[0_2px_8px_rgba(13,26,41,0.05)]">
        <div class="flex flex-wrap" role="tablist" aria-label="Bagian risalah">
            @foreach (['ringkasan' => 'Ringkasan', 'keputusan' => 'Keputusan', 'action' => 'Action Items', 'lampiran' => 'Lampiran'] as $key => $label)
                <button type="button" role="tab" @click="tab = '{{ $key }}'"
                        :aria-selected="tab === '{{ $key }}'"
                        class="relative px-6 py-4 text-[13px] transition-colors"
                        :class="tab === '{{ $key }}' ? 'font-semibold text-senat-link' : 'font-medium text-senat-ink hover:text-senat-link'">
                    {{ $label }}
                    @if ($key === 'lampiran')
                        <span class="ml-1.5 rounded-full bg-[#eef4fc] px-2 py-0.5 text-[10px] font-bold tabular-nums text-senat-link"
                              x-text="attachments.length + {{ count($archives) }}"></span>
                    @endif
                    <span x-cloak x-show="tab === '{{ $key }}'"
                          class="absolute bottom-0 left-6 h-[3px] w-[125px] max-w-[calc(100%-3rem)] rounded-[2px] bg-[#146fc3]"></span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- ================= CONTENT ================= --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_400px] xl:items-start">

        {{-- Primary: Ringkasan / Keputusan / Action Items / Lampiran --}}
        <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_2px_8px_rgba(13,26,41,0.05)]">
            {{-- Ringkasan --}}
            <div x-show="tab === 'ringkasan'">
                <h3 class="text-[18px] font-bold text-senat-ink">Ringkasan Pembahasan</h3>

                <template x-if="currentNotulen && currentNotulen.isi">
                    <div class="mt-4 rounded-xl border border-senat-line bg-senat-surface p-4 text-[13px] leading-relaxed text-senat-ink whitespace-pre-line" x-text="currentNotulen.isi"></div>
                </template>
                <template x-if="!currentNotulen || !currentNotulen.isi">
                    <div class="mt-4 rounded-xl border border-dashed border-senat-line bg-senat-surface/60 p-4 text-[13px] text-senat-muted">
                        Notulensi resmi untuk agenda rapat ini belum diterbitkan oleh Sekretariat Senat.
                    </div>
                </template>

                <div class="mt-5 border-t border-[#e5ecf4] pt-5">
                    <p class="text-[13px] font-semibold text-senat-ink">Arsip &amp; Dokumen Terkait</p>
                    <ul class="mt-4 space-y-3.5">
                        @forelse ($archives as $archive)
                            <li class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-[4px] bg-senat-link" aria-hidden="true"></span>
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-semibold text-senat-ink">{{ $archive['title'] }}</p>
                                        <p class="mt-0.5 text-[11px] text-senat-muted">
                                            {{ $archive['category'] }} · {{ $archive['year'] }} · {{ $archive['file_size'] }}
                                        </p>
                                    </div>
                                </div>
                                @if (($archive['download_url'] ?? '#') !== '#')
                                    <x-senat.button size="sm" variant="primary" icon="download" :href="$archive['download_url']" target="_blank" rel="noopener noreferrer">Unduh</x-senat.button>
                                @endif
                            </li>
                        @empty
                            <li><p class="text-[12px] text-senat-muted">Belum ada arsip dokumen terkait.</p></li>
                        @endforelse
                    </ul>
                </div>
            </div>

            {{-- Keputusan --}}
            <div x-cloak x-show="tab === 'keputusan'">
                <h3 class="text-[18px] font-bold text-senat-ink">Keputusan Sidang</h3>

                <template x-if="currentNotulen && (currentNotulen.rekomendasi || currentNotulen.isi)">
                    <div class="mt-4 rounded-xl border border-senat-line bg-senat-surface p-4">
                        <template x-if="currentNotulen.rekomendasi">
                            <span class="inline-flex items-center rounded-full bg-[#eaf3fe] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-[0.06em] text-senat-link"
                                  x-text="currentNotulen.rekomendasi"></span>
                        </template>
                        <p class="mt-2 text-[13px] leading-relaxed text-senat-ink whitespace-pre-line" x-text="currentNotulen.isi"></p>
                    </div>
                </template>

                <ul class="mt-4 divide-y divide-senat-line">
                    @forelse ($keputusan as $item)
                        <li class="flex items-start gap-4 py-3 first:pt-0 last:pb-0">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-[4px] bg-[#155ead]" aria-hidden="true"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[13px] font-semibold text-senat-ink">{{ $item['title'] }}</p>
                                <p class="mt-0.5 text-[11px] text-senat-muted">{{ $item['category'] }} · {{ $item['year'] }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="py-3"><p class="text-[12px] text-senat-muted">Belum ada keputusan tercatat.</p></li>
                    @endforelse
                </ul>
            </div>

            {{-- Action Items --}}
            <div x-cloak x-show="tab === 'action'">
                <h3 class="text-[18px] font-bold text-senat-ink">Action Items</h3>
                <div class="mt-4">
                    <x-senat.empty title="Belum ada action item"
                                   message="Tindak lanjut keputusan sidang akan tercatat di area ini." />
                </div>
            </div>

            {{-- Lampiran --}}
            <div x-cloak x-show="tab === 'lampiran'">
                <h3 class="text-[18px] font-bold text-senat-ink">Lampiran &amp; Dokumen</h3>

                <template x-if="attachments.length > 0">
                    <div class="mt-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.06em] text-senat-muted">Unggahan Anggota pada Rapat Ini</p>
                        <ul class="mt-2 divide-y divide-senat-line rounded-xl border border-senat-line bg-senat-surface px-4">
                            <template x-for="(doc, i) in attachments" :key="doc.id">
                                <li class="flex items-center justify-between gap-3 py-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-senat-line bg-white text-[10px] font-bold text-senat-primary" x-text="extOf(doc.name)"></span>
                                        <div class="min-w-0">
                                            <p class="truncate text-[13px] font-semibold text-senat-ink" x-text="doc.name"></p>
                                            <p class="text-[11px] text-senat-muted" x-text="doc.by + ' · ' + formatBytes(doc.size)"></p>
                                        </div>
                                    </div>
                                    <a :href="doc.url" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md bg-senat-primary px-3 text-[11px] font-bold text-white hover:bg-senat-primaryHover">
                                        Unduh
                                    </a>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>

                <ul class="mt-4 divide-y divide-senat-line">
                    @forelse ($archives as $archive)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-2 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0 flex-1">
                                <p class="text-[13px] font-semibold text-senat-ink">{{ $archive['title'] }}</p>
                                <p class="mt-0.5 text-[11px] text-senat-muted">{{ $archive['category'] }}</p>
                            </div>
                            <x-senat.badge state="neutral" :dot="false">{{ $archive['file_size'] }}</x-senat.badge>
                            @if (($archive['download_url'] ?? '#') !== '#')
                                <x-senat.button size="sm" variant="primary" icon="download" :href="$archive['download_url']" target="_blank" rel="noopener noreferrer">Unduh</x-senat.button>
                            @endif
                        </li>
                    @empty
                        <li class="py-3"><p class="text-[12px] text-senat-muted">Belum ada lampiran resmi.</p></li>
                    @endforelse
                </ul>
            </div>
        </section>

        {{-- Secondary — Upload Notulensi Pribadi Anda (Word, PDF, Excel, PPT, dll.) --}}
        <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_2px_8px_rgba(13,26,41,0.05)]">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-[18px] font-bold text-senat-ink">Unggah Notulensi Pribadi</h3>
                <x-senat.badge state="info" :dot="false">
                    <span x-text="myMeetingAttachments.length + ' berkas'">0 berkas</span>
                </x-senat.badge>
            </div>
            <p class="mt-2 text-[12px] leading-relaxed text-senat-muted">
                Simpan berkas notulensi atau catatan rapat pribadi Anda (Microsoft Word .doc/.docx, PDF, Excel, atau presentasi). Hanya berkas milik Anda yang tampil di kotak ini.
            </p>

            <label @dragover.prevent="dragging = true"
                   @dragleave.prevent="dragging = false"
                   @drop.prevent="handleDrop($event)"
                   :class="dragging ? 'border-senat-link bg-[#eaf3fe]' : 'border-[#b9cde2] bg-senat-surface hover:border-senat-link hover:bg-[#f2f7fd]'"
                   class="mt-4 flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-4 py-6 text-center transition-colors">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#eaf3fe] text-senat-link">
                    <x-senat.icon name="upload" class="h-5 w-5" />
                </span>
                <span class="mt-2.5 text-[13px] font-semibold text-senat-ink" x-text="uploading ? 'Mengunggah notulensi pribadi...' : 'Pilih atau seret file notulensi Anda ke sini'"></span>
                <span class="mt-1 text-[11px] text-senat-muted">DOC, DOCX, PDF, XLS, XLSX, PPT, PPTX</span>
                <input type="file"
                       class="hidden"
                       multiple
                       :disabled="uploading || !selectedId"
                       accept=".doc,.docx,.pdf,.xls,.xlsx,.ppt,.pptx,.odt,.rtf,.txt,.csv,.jpg,.jpeg,.png"
                       @change="handleFileSelect($event)">
            </label>

            <p x-cloak x-show="uploadError" class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-[12px] font-medium text-rose-700" x-text="uploadError"></p>
            <p x-cloak x-show="uploadSuccess" class="mt-3 rounded-lg bg-[#eaf8f0] px-3 py-2 text-[12px] font-medium text-[#116a3c]" x-text="uploadSuccess"></p>

            <div class="mt-5 border-t border-[#e5ecf4] pt-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[12px] font-semibold text-senat-ink">Notulensi Pribadi Anda (Rapat Ini)</p>
                    <span x-cloak x-show="loadingDocs" class="text-[11px] text-senat-muted">Memuat...</span>
                </div>

                <p x-show="!loadingDocs && myMeetingAttachments.length === 0" class="mt-2 text-[12px] text-senat-muted">
                    Belum ada berkas notulensi pribadi yang Anda unggah pada rapat ini.
                </p>

                <ul x-cloak x-show="myMeetingAttachments.length > 0" class="mt-3 max-h-[280px] divide-y divide-senat-line overflow-y-auto pr-1">
                    <template x-for="doc in myMeetingAttachments" :key="'mine-' + doc.id">
                        <li class="flex items-center justify-between gap-2.5 py-2.5 first:pt-0 last:pb-0">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-senat-line bg-senat-surface text-[9.5px] font-bold text-senat-primary"
                                      x-text="extOf(doc.name)"></span>
                                <div class="min-w-0">
                                    <p class="truncate text-[12.5px] font-semibold text-senat-ink" x-text="doc.name"></p>
                                    <p class="text-[10.5px] text-senat-muted" x-text="formatBytes(doc.size) + (doc.time ? ' · ' + doc.time : '')"></p>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <a :href="doc.url" target="_blank" rel="noopener noreferrer"
                                   class="rounded-md bg-[#eef4fc] px-2.5 py-1 text-[11px] font-semibold text-senat-link hover:bg-[#dceafb]">
                                    Unduh
                                </a>
                                <button type="button" @click="removeAttachment(doc.id)"
                                        class="rounded-md px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">
                                    Hapus
                                </button>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
        </section>
    </div>

    {{-- ================= DAFTAR NOTULENSI & UNGGAHAN ANDA ================= --}}
    <section class="rounded-[14px] border border-senat-line bg-white p-5 shadow-[0_3px_12px_rgba(13,26,41,0.07)]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-senat-line pb-3.5">
            <div>
                <h2 class="text-[17px] font-bold text-senat-ink">Daftar Notulensi &amp; Unggahan Anda</h2>
                <p class="mt-0.5 text-[12px] text-senat-muted">Akses langsung seluruh risalah rapat yang tersedia atau dokumen yang Anda unggah.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="overviewTab = 'notulensi'"
                        :class="overviewTab === 'notulensi' ? 'bg-senat-primary text-white shadow-xs' : 'bg-[#eef4fc] text-senat-link hover:bg-[#dceafb]'"
                        class="rounded-full px-3.5 py-1.5 text-[12px] font-semibold transition-colors">
                    Semua Notulensi (<span x-text="notulensiList.length"></span>)
                </button>
                <button type="button" @click="overviewTab = 'uploads'"
                        :class="overviewTab === 'uploads' ? 'bg-senat-primary text-white shadow-xs' : 'bg-[#eef4fc] text-senat-link hover:bg-[#dceafb]'"
                        class="rounded-full px-3.5 py-1.5 text-[12px] font-semibold transition-colors">
                    Unggahan Anda (<span x-text="myUploads.length"></span>)
                </button>
            </div>
        </div>

        {{-- List 1: Semua Notulensi --}}
        <div x-show="overviewTab === 'notulensi'" class="mt-3">
            <template x-if="notulensiList.length === 0">
                <p class="py-3 text-[13px] text-senat-muted">Belum ada notulensi resmi yang tersimpan.</p>
            </template>
            <ul x-show="notulensiList.length > 0" class="max-h-[250px] divide-y divide-senat-line overflow-y-auto pr-1 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-300">
                <template x-for="n in notulensiList" :key="n.id">
                    <li class="flex flex-col gap-2.5 py-3 first:pt-1 last:pb-1 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-[0.04em] text-senat-link" x-text="n.meeting_type + ' · ' + n.meeting_date"></span>
                                <template x-if="Number(n.id_user) === userId">
                                    <span class="rounded-full bg-[#eaf8f0] px-2 py-0.5 text-[10px] font-bold text-[#116a3c]">Dibuat Anda</span>
                                </template>
                                <template x-if="n.status">
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase text-senat-muted" x-text="n.status"></span>
                                </template>
                            </div>
                            <p class="mt-1 text-[13.5px] font-semibold text-senat-ink" x-text="n.meeting_title"></p>
                            <p class="mt-0.5 line-clamp-1 text-[12px] text-senat-muted" x-text="n.isi"></p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" @click="openFromOverview(n.id_rapat)"
                                    class="inline-flex h-8 items-center rounded-md border border-senat-border bg-[#f8fafc] px-3 text-[11.5px] font-semibold text-senat-primary hover:border-senat-primary">
                                Buka
                            </button>
                            <template x-if="n.pdf_url">
                                <a :href="n.pdf_url" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex h-8 items-center gap-1.5 rounded-md bg-senat-primary px-3 text-[11.5px] font-bold text-white hover:bg-senat-primaryHover">
                                    <x-senat.icon name="download" class="h-3.5 w-3.5" />
                                    Unduh PDF
                                </a>
                            </template>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        {{-- List 2: Unggahan Dokumen Saya --}}
        <div x-cloak x-show="overviewTab === 'uploads'" class="mt-3">
            <template x-if="myUploads.length === 0">
                <p class="py-3 text-[13px] text-senat-muted">Anda belum mengunggah dokumen pada rapat mana pun. Pilih rapat di atas untuk mengunggah Word, PDF, atau berkas lainnya.</p>
            </template>
            <ul x-show="myUploads.length > 0" class="max-h-[250px] divide-y divide-senat-line overflow-y-auto pr-1 [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-300">
                <template x-for="u in myUploads" :key="'my-up-' + u.id">
                    <li class="flex flex-col gap-2.5 py-3 first:pt-1 last:pb-1 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-senat-line bg-senat-surface text-[9.5px] font-bold text-senat-primary"
                                  x-text="extOf(u.name)"></span>
                            <div class="min-w-0">
                                <p class="truncate text-[13.5px] font-semibold text-senat-ink" x-text="u.name"></p>
                                <p class="truncate text-[11.5px] text-senat-muted" x-text="u.meeting_title + ' · ' + formatBytes(u.size)"></p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" @click="openFromOverview(u.id_rapat)"
                                    class="inline-flex h-8 items-center rounded-md border border-senat-border bg-[#f8fafc] px-3 text-[11.5px] font-semibold text-senat-primary hover:border-senat-primary">
                                Buka Rapat
                            </button>
                            <a :href="u.url" target="_blank" rel="noopener noreferrer"
                               class="inline-flex h-8 items-center gap-1.5 rounded-md bg-senat-primary px-3 text-[11.5px] font-bold text-white hover:bg-senat-primaryHover">
                                <x-senat.icon name="download" class="h-3.5 w-3.5" />
                                Unduh
                            </a>
                        </div>
                    </li>
                </template>
            </ul>
        </div>
    </section>

</div>
@endsection
