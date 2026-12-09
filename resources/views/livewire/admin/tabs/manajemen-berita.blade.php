<div wire:key="screen-berita-siaran-pers" class="space-y-5">
                    {{-- Publikasi Warta & Berita Senat (Full Width) --}}
                    <section class="rounded-[14px] border border-senat-sidebarLine bg-white p-5 shadow-[0_3px_12px_0_rgba(13,26,41,0.07)]">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between border-b border-senat-sidebarLine pb-4">
                            <div>
                                <h2 class="text-[18px] font-bold text-senat-ink">Publikasi Warta & Berita Senat</h2>
                                <p class="text-[12px] text-senat-body">Kanal siaran pers dan transparansi kegiatan persidangan</p>
                            </div>
                            <x-senat.button variant="primary" size="sm" type="button" wire:click="openCreatePostModal">
                                <x-senat.icon name="plus" class="h-4 w-4" />
                                <span>Tulis Berita</span>
                            </x-senat.button>
                        </div>

                        {{-- Bar Filter & Pencarian --}}
                        <div class="mt-4 flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="relative flex-1">
                                <x-senat.icon name="search" class="absolute left-3 top-2.5 h-4 w-4 text-senat-muted" />
                                <input type="text"
                                       wire:model.live.debounce.300ms="postSearch"
                                       placeholder="Cari berita berdasarkan judul atau kategori..."
                                       class="w-full rounded-lg border border-senat-border bg-senat-surface py-2 pl-9 pr-3 text-[12.5px] text-senat-ink placeholder-senat-muted focus:border-senat-primary focus:bg-white focus:outline-hidden">
                            </div>
                            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0">
                                @foreach (['Semua', 'Warta Senat', 'Sidang Pleno', 'Pengawasan Akademik', 'Kerja Sama', 'Regulasi'] as $catOption)
                                    <button type="button"
                                            wire:click="$set('postFilterCategory', '{{ $catOption }}')"
                                            class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold transition-colors {{ $postFilterCategory === $catOption ? 'bg-senat-primary text-white' : 'bg-senat-surface text-senat-body hover:bg-slate-200' }}">
                                        {{ $catOption }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Daftar Berita --}}
                        <ul class="mt-4 divide-y divide-senat-sidebarLine">
                            @forelse ($posts as $post)
                                <li wire:key="post-item-{{ $post['id'] }}" class="py-4 first:pt-1">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-2">
                                            <x-senat.badge state="neutral">{{ $post['category'] }}</x-senat.badge>
                                            @if (($post['status'] ?? 'Terpublikasi') === 'Terpublikasi')
                                                <x-senat.badge state="success">Terpublikasi</x-senat.badge>
                                            @else
                                                <x-senat.badge state="warning">Draf</x-senat.badge>
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-senat-muted">{{ $post['date'] }}</span>
                                    </div>

                                    <div class="mt-3 flex items-start gap-5">
                                        @if (!empty($post['thumbnail']))
                                            <img src="{{ $post['thumbnail'] }}"
                                                 alt="{{ $post['title'] }}"
                                                 class="h-16 w-20 shrink-0 rounded-lg border border-senat-border object-cover">
                                        @else
                                            <div class="flex h-16 w-20 shrink-0 items-center justify-center rounded-lg border border-senat-border bg-senat-surface text-senat-muted">
                                                <x-senat.icon name="image" class="h-6 w-6" />
                                            </div>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <h3 class="text-[15px] font-semibold text-senat-ink leading-snug">{{ $post['title'] }}</h3>
                                            <p class="mt-1 text-[12.5px] leading-relaxed text-senat-body line-clamp-2">{{ $post['excerpt'] }}</p>
                                            <div class="mt-1 flex items-center gap-2 text-[11px] text-senat-muted">
                                                <span>Penulis: {{ $post['author'] ?? 'Sekretariat Senat' }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                                        {{-- Tombol Edit --}}
                                        <x-senat.button variant="secondary" size="sm" type="button" wire:click="openEditPostModal({{ $post['id'] }})">
                                            <x-senat.icon name="edit" class="h-3.5 w-3.5" />
                                            <span>Edit</span>
                                        </x-senat.button>

                                        {{-- Tombol Publikasikan / Tarik ke Draf --}}
                                        @if (($post['status'] ?? 'Terpublikasi') === 'Terpublikasi')
                                            <x-senat.button variant="secondary" size="sm" type="button" wire:click="togglePublishPost({{ $post['id'] }})">
                                                <span class="text-amber-700">Tarik ke Draf</span>
                                            </x-senat.button>
                                        @else
                                            <x-senat.button variant="primary" size="sm" type="button" wire:click="togglePublishPost({{ $post['id'] }})">
                                                <x-senat.icon name="check" class="h-3.5 w-3.5" />
                                                <span>Publikasikan</span>
                                            </x-senat.button>
                                        @endif

                                        {{-- Tombol Hapus Berita --}}
                                        <button type="button"
                                                wire:click="deletePost({{ $post['id'] }})"
                                                wire:confirm="Apakah Anda yakin ingin menghapus berita ini?"
                                                class="inline-flex h-9 items-center justify-center rounded-md border border-red-200 bg-red-50 px-2.5 text-[11.5px] font-semibold text-red-700 hover:bg-red-100 transition-colors">
                                            <x-senat.icon name="trash" class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </li>
                            @empty
                                <li class="py-8 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-senat-surface text-senat-muted">
                                        <x-senat.icon name="file-text" class="h-6 w-6" />
                                    </div>
                                    <p class="mt-2 text-[13px] font-medium text-senat-ink">Tidak ada berita yang ditemukan</p>
                                    <p class="text-[11px] text-senat-muted">Coba ubah kata kunci pencarian atau buat berita baru.</p>
                                </li>
                            @endforelse
                        </ul>
                    </section>
                </div>

                {{-- MODAL DIALOG: Tulis & Edit Berita --}}
                @if ($showPostModal)
                    <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-2 backdrop-blur-xs sm:p-4"
                         wire:click.self="closePostModal"
                         wire:keydown.escape="closePostModal">
                        <div class="relative my-auto flex max-h-[calc(100dvh-1rem)] min-h-0 w-full max-w-3xl flex-col overflow-hidden rounded-[16px] border border-senat-border bg-white shadow-2xl sm:max-h-[calc(100dvh-2rem)]">
                            {{-- Header Modal --}}
                            <div class="flex shrink-0 items-center justify-between border-b border-senat-sidebarLine bg-[#f8fafc] px-4 py-4 sm:px-6">
                                <div>
                                    <h3 class="text-[17px] font-bold text-senat-ink">
                                        {{ $editingPostId ? 'Edit Warta & Berita Senat' : 'Tulis Berita & Siaran Pers Baru' }}
                                    </h3>
                                    <p class="text-[11.5px] text-senat-muted">
                                        {{ $editingPostId ? 'Perbarui konten berita dan status publikasi' : 'Buat naskah rilis pers resmi Senat Akademik Polines' }}
                                    </p>
                                </div>
                                <button type="button" wire:click="closePostModal" class="rounded-full p-1.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700 transition-colors">
                                    <x-senat.icon name="close" class="h-5 w-5" />
                                </button>
                            </div>

                            {{-- Form Isi Modal --}}
                            <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:p-6">
                                {{-- Alert jika ada validasi yang belum lengkap --}}
                                @if ($errors->any())
                                    <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-[12px] text-red-700">
                                        <p class="font-bold flex items-center gap-1.5">
                                            <x-senat.icon name="warning" class="h-4 w-4 text-red-600" />
                                            <span>Mohon lengkapi kolom yang wajib diisi:</span>
                                        </p>
                                        <ul class="list-disc list-inside mt-1.5 text-[11.5px] space-y-0.5">
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                {{-- Judul Berita --}}
                                <div>
                                    <label class="block text-[12px] font-bold text-senat-ink">Judul Berita <span class="text-red-500">*</span></label>
                                    <input type="text"
                                           wire:model="postTitle"
                                           placeholder="Contoh: Sidang Pleno Penetapan Standar Kompetensi Mahasiswa Vokasi 2026"
                                           class="mt-1 w-full rounded-lg border border-senat-border px-3.5 py-2 text-[13px] text-senat-ink placeholder-senat-muted focus:border-senat-primary focus:outline-hidden">
                                    @error('postTitle') <span class="text-[11px] font-semibold text-red-500">{{ $message }}</span> @enderror
                                </div>

                                {{-- Baris 2 Kolom: Kategori & Tanggal --}}
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-[12px] font-bold text-senat-ink">Kategori Berita <span class="text-red-500">*</span></label>
                                        <select wire:model="postCategory" class="mt-1 w-full rounded-lg border border-senat-border bg-white px-3.5 py-2 text-[13px] text-senat-ink focus:border-senat-primary focus:outline-hidden">
                                            <option value="Warta Senat">Warta Senat</option>
                                            <option value="Sidang Pleno">Sidang Pleno</option>
                                            <option value="Pengawasan Akademik">Pengawasan Akademik</option>
                                            <option value="Kerja Sama">Kerja Sama</option>
                                            <option value="Regulasi">Regulasi</option>
                                            <option value="Siaran Pers">Siaran Pers</option>
                                        </select>
                                        @error('postCategory') <span class="text-[11px] font-semibold text-red-500">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[12px] font-bold text-senat-ink">Tanggal Publikasi</label>
                                        <input type="date"
                                               wire:model="postDate"
                                               class="mt-1 w-full rounded-lg border border-senat-border px-3.5 py-2 text-[13px] text-senat-ink focus:border-senat-primary focus:outline-hidden">
                                    </div>
                                </div>

                                {{-- Ringkasan Berita --}}
                                <div>
                                    <label class="block text-[12px] font-bold text-senat-ink">Ringkasan Berita (Excerpt)</label>
                                    <textarea wire:model="postExcerpt"
                                              rows="2"
                                              placeholder="Ringkasan singkat 1-2 kalimat untuk kartu berita portal publik..."
                                              class="mt-1 w-full rounded-lg border border-senat-border px-3.5 py-2 text-[13px] text-senat-ink placeholder-senat-muted focus:border-senat-primary focus:outline-hidden"></textarea>
                                </div>

                                {{-- Isi Berita Lengkap --}}
                                <div>
                                    <label class="block text-[12px] font-bold text-senat-ink">Isi Berita Lengkap <span class="text-red-500">*</span></label>
                                    <textarea wire:model="postBody"
                                              rows="6"
                                              placeholder="Tuliskan naskah lengkap berita, hasil sidang, dokumentasi, atau siaran pers di sini..."
                                              class="mt-1 w-full rounded-lg border border-senat-border px-3.5 py-2.5 text-[13px] text-senat-ink placeholder-senat-muted leading-relaxed focus:border-senat-primary focus:outline-hidden"></textarea>
                                    @error('postBody') <span class="text-[11px] font-semibold text-red-500">{{ $message }}</span> @enderror
                                </div>

                                {{-- Galeri Gambar Berita --}}
                                <div class="rounded-lg border border-senat-border bg-senat-surface p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <label class="block text-[12px] font-bold text-senat-ink">Galeri Gambar Berita</label>
                                            <p class="mt-0.5 text-[11px] text-senat-muted">
                                                {{ count($postImages) > 0 ? count($postImages) . ' foto dipilih · foto pertama menjadi gambar utama.' : 'Unggah foto langsung dari komputer atau tempel tautan gambar.' }}
                                            </p>
                                        </div>

                                        @if (count($postImages) > 0 && count($postImages) < 12)
                                            @if ($showAddImageForm)
                                                <button type="button" wire:click="closeAddImageForm" class="rounded-md border border-senat-border bg-white px-3 py-1.5 text-[11px] font-semibold text-senat-body hover:bg-slate-50">
                                                    Tutup
                                                </button>
                                            @else
                                                <button type="button" wire:click="openAddImageForm" class="inline-flex items-center gap-1 rounded-md border border-senat-primary/40 bg-white px-3 py-1.5 text-[11px] font-semibold text-senat-primary hover:bg-blue-50">
                                                    <span>+ Tambah Foto Baru</span>
                                                </button>
                                            @endif
                                        @endif
                                    </div>

                                    @if (count($postImages) === 0 || $showAddImageForm)
                                        <div class="mt-3 space-y-2.5">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <input type="file"
                                                       id="post-image-upload-input"
                                                       accept=".png,.jpg,.jpeg,.webp"
                                                       onchange="window.openNewsPhotoCropperFromInput && window.openNewsPhotoCropperFromInput(this, 'post-image-new')"
                                                       class="hidden">
                                                <label for="post-image-upload-input"
                                                       class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-senat-primary px-3.5 py-2 text-[11.5px] font-semibold text-white shadow-2xs transition-colors hover:bg-senat-primaryHover">
                                                    <x-senat.icon name="upload" class="h-3.5 w-3.5" />
                                                    <span>Upload Foto dari Komputer</span>
                                                </label>
                                            </div>

                                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                                <input type="url" wire:model="postImageUrl" placeholder="Atau tempel tautan gambar (https://...)"
                                                       class="min-w-0 flex-1 rounded-lg border border-senat-border bg-white px-3 py-2 text-[12.5px] text-senat-ink placeholder-senat-muted focus:border-senat-primary focus:outline-hidden">
                                                <button type="button" wire:click="addPostImageFromUrl" class="shrink-0 rounded-lg border border-senat-border bg-white px-3.5 py-2 text-[11.5px] font-semibold text-senat-primary hover:border-senat-primary">
                                                    Tambahkan Tautan
                                                </button>
                                            </div>
                                        </div>
                                        @error('postImageUpload') <span class="mt-1 block text-[11px] font-semibold text-red-500">{{ $message }}</span> @enderror
                                        @error('postImageUrl') <span class="mt-1 block text-[11px] font-semibold text-red-500">{{ $message }}</span> @enderror
                                    @endif

                                    @if (count($postImages) > 0)
                                        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                            @foreach ($postImages as $index => $image)
                                                <div wire:key="post-image-{{ $index }}" class="overflow-hidden rounded-lg border border-senat-border bg-white">
                                                    <div class="relative h-28 w-full overflow-hidden bg-slate-100">
                                                        <img src="{{ $image }}" alt="Gambar berita {{ $index + 1 }}" class="h-full w-full object-cover">
                                                        @if ($index === 0)
                                                            <span class="absolute left-1.5 top-1.5 rounded bg-senat-primary/90 px-1.5 py-0.5 text-[9.5px] font-bold text-white">Utama</span>
                                                        @endif
                                                    </div>
                                                    <div class="flex flex-wrap items-center justify-between gap-1.5 px-2.5 py-2">
                                                        <button type="button"
                                                                x-on:click="window.dispatchEvent(new CustomEvent('open-news-cropper', { detail: { url: @js($image), isObjectUrl: false, mode: 'post-image', index: {{ $index }}, mediaId: null, originalName: 'foto-berita-{{ $index + 1 }}.jpg' } }))"
                                                                class="rounded border border-senat-primary/40 bg-white px-2 py-0.5 text-[10px] font-semibold text-senat-primary hover:bg-blue-50">
                                                            Edit Foto
                                                        </button>
                                                        <div class="flex items-center gap-2">
                                                            @if ($index > 0)
                                                                <button type="button" wire:click="makePostImagePrimary({{ $index }})" class="shrink-0 text-[10px] font-semibold text-emerald-700 hover:underline">Utama</button>
                                                            @endif
                                                            <button type="button" wire:click="removePostImage({{ $index }})" class="shrink-0 text-[10px] font-semibold text-red-600 hover:underline">Hapus</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if ($errors->has('postImages') || $errors->has('postImages.*'))
                                        <p class="mt-1.5 text-[11px] font-semibold text-red-600">{{ $errors->first('postImages') ?: $errors->first('postImages.*') }}</p>
                                    @endif
                                </div>

                                {{-- Lampiran berita --}}
                                <div class="rounded-lg border border-senat-border bg-senat-surface p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h4 class="text-[12px] font-bold text-senat-ink">Lampiran Berita</h4>
                                            <p class="mt-0.5 text-[11px] text-senat-muted">Unggah dokumen langsung dari komputer atau tempel tautan berkas.</p>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <input type="file"
                                                   wire:model="postAttachmentUpload"
                                                   id="post-attachment-upload-input"
                                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.png,.jpg,.jpeg,.webp"
                                                   class="hidden">
                                            <label for="post-attachment-upload-input"
                                                   class="inline-flex cursor-pointer items-center gap-1 rounded-md border border-senat-primary/40 bg-white px-3 py-1.5 text-[11px] font-semibold text-senat-primary hover:bg-blue-50">
                                                <span wire:loading.remove wire:target="postAttachmentUpload">Upload Berkas</span>
                                                <span wire:loading wire:target="postAttachmentUpload">Mengunggah...</span>
                                            </label>
                                        </div>
                                    </div>
                                    @error('postAttachmentUpload') <span class="mt-1 block text-[11px] font-semibold text-red-500">{{ $message }}</span> @enderror
                                    <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                                        <input type="text" wire:model="postAttachmentName" placeholder="Nama lampiran (opsional)"
                                               class="min-w-0 rounded-lg border border-senat-border px-3 py-2 text-[12px] text-senat-ink sm:w-1/3">
                                        <input type="url" wire:model="postAttachmentUrl" placeholder="Tautan dokumen atau berkas"
                                               class="min-w-0 flex-1 rounded-lg border border-senat-border px-3 py-2 text-[12px] text-senat-ink">
                                        <button type="button" wire:click="addPostAttachmentFromUrl" class="rounded-lg border border-senat-border bg-white px-3 py-2 text-[11px] font-semibold text-senat-primary">Tambah</button>
                                    </div>
                                    @error('postAttachmentUrl') <span class="text-[11px] font-semibold text-red-500">{{ $message }}</span> @enderror
                                    @if (count($postAttachments) > 0)
                                        <ul class="mt-3 space-y-2">
                                            @foreach ($postAttachments as $index => $attachment)
                                                <li wire:key="post-attachment-{{ $index }}" class="flex items-center justify-between gap-3 rounded-md border border-senat-border bg-white px-3 py-2">
                                                    <a href="{{ $attachment['url'] }}" target="_blank" rel="noopener noreferrer" class="min-w-0 truncate text-[11px] font-medium text-senat-link hover:underline">{{ $attachment['name'] }}</a>
                                                    <button type="button" wire:click="removePostAttachment({{ $index }})" class="shrink-0 text-[10px] font-semibold text-red-600">Hapus</button>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>

                                {{-- Status Publikasi --}}
                                <div class="rounded-lg border border-senat-border bg-senat-surface p-3.5">
                                    <label class="block text-[12px] font-bold text-senat-ink">Status Publikasi</label>
                                    <div class="mt-2 flex items-center gap-5 text-[13px]">
                                        <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-senat-ink">
                                            <input type="radio" wire:model="postStatus" value="Terpublikasi" class="text-senat-primary focus:ring-senat-primary">
                                            <span>Terpublikasi (Langsung tayang di portal)</span>
                                        </label>
                                        <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-senat-ink">
                                            <input type="radio" wire:model="postStatus" value="Draf" class="text-senat-primary focus:ring-senat-primary">
                                            <span>Draf (Simpan internal terlebih dahulu)</span>
                                        </label>
                                    </div>
                                </div>

                                {{-- Footer Aksi Modal --}}
                                <div class="flex flex-col-reverse items-stretch justify-between gap-3 border-t border-senat-sidebarLine pt-4 sm:flex-row sm:items-center">
                                    <x-senat.button variant="secondary" size="md" type="button" wire:click="closePostModal">
                                        Batal
                                    </x-senat.button>

                                    <div class="flex flex-col gap-2 sm:flex-row">
                                        <x-senat.button variant="secondary" size="md" type="button" wire:click="savePost(false)" wire:loading.attr="disabled">
                                            <span wire:loading.remove wire:target="savePost(false)">Simpan sebagai Draf</span>
                                            <span wire:loading wire:target="savePost(false)">Menyimpan...</span>
                                        </x-senat.button>

                                        <x-senat.button variant="primary" size="md" type="button" wire:click="savePost(true)" wire:loading.attr="disabled">
                                            <span wire:loading.remove wire:target="savePost(true)">{{ $editingPostId ? 'Simpan Perubahan' : 'Publikasikan Sekarang' }}</span>
                                            <span wire:loading wire:target="savePost(true)">Memproses...</span>
                                        </x-senat.button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- MODAL ATUR & EDIT FOTO BERITA (Crop, Rotate, Flip, Zoom, Geser) --}}
                <div wire:ignore
                     x-data="{
                         open: false,
                         imageUrl: '',
                         isObjectUrl: false,
                         mode: 'post-image',
                         postImageIndex: null,
                         mediaId: null,
                         originalName: 'foto-berita.jpg',
                         aspect: '16:9',
                         zoom: 1,
                         rotation: 0,
                         flipX: 1,
                         offsetX: 0,
                         offsetY: 0,
                         natW: 0,
                         natH: 0,
                         frameW: 528,
                         frameH: 297,
                         dragging: false,
                         startX: 0,
                         startY: 0,
                         startOffsetX: 0,
                         startOffsetY: 0,
                         imgEl: null,
                         saving: false,
                         errorMsg: '',
                         cleanupUrl() {
                             if (this.isObjectUrl && this.imageUrl && this.imageUrl.startsWith('blob:')) {
                                 try { URL.revokeObjectURL(this.imageUrl); } catch (_) {}
                             }
                         },
                         closeModal() {
                             if (this.saving) return;
                             this.cleanupUrl();
                             this.open = false;
                             this.imageUrl = '';
                             this.isObjectUrl = false;
                             this.imgEl = null;
                         },
                         openWith(detail) {
                             if (!detail || !detail.url) return;
                             this.cleanupUrl();
                             this.open = true;
                             this.imageUrl = detail.url;
                             this.isObjectUrl = Boolean(detail.isObjectUrl);
                             this.mode = detail.mode || 'post-image';
                             this.postImageIndex = detail.index ?? null;
                             this.mediaId = detail.mediaId ?? null;
                             this.originalName = detail.originalName || 'foto-berita.jpg';
                             this.aspect = '16:9';
                             this.zoom = 1;
                             this.rotation = 0;
                             this.flipX = 1;
                             this.offsetX = 0;
                             this.offsetY = 0;
                             this.natW = 0;
                             this.natH = 0;
                             this.errorMsg = '';
                             this.saving = false;
                             this.loadSourceImage();
                         },
                         loadSourceImage() {
                             const img = new Image();
                             const isSameOrigin = this.imageUrl.startsWith('/') || this.imageUrl.startsWith(window.location.origin) || this.imageUrl.startsWith('blob:') || this.imageUrl.startsWith('data:');
                             if (!isSameOrigin) {
                                 img.crossOrigin = 'anonymous';
                             }
                             img.onload = () => {
                                 this.imgEl = img;
                                 this.natW = img.naturalWidth || 800;
                                 this.natH = img.naturalHeight || 450;
                                 this.updateFrameSize();
                                 this.clampOffsets();
                             };
                             img.onerror = () => {
                                 this.imgEl = null;
                                 this.errorMsg = 'Gambar tidak dapat dimuat untuk diedit (kemungkinan diblokir CORS dari domain eksternal). Silakan unggah foto dari komputer.';
                             };
                             img.src = this.imageUrl;
                         },
                         setAspect(ratio) {
                             this.aspect = ratio;
                             this.updateFrameSize();
                             this.offsetX = 0;
                             this.offsetY = 0;
                             this.clampOffsets();
                         },
                         updateFrameSize() {
                             const maxW = Math.min(540, Math.max(280, window.innerWidth - 64));
                             if (this.aspect === '16:9') {
                                 this.frameW = maxW;
                                 this.frameH = Math.round(maxW * 9 / 16);
                             } else if (this.aspect === '4:3') {
                                 this.frameW = Math.min(480, maxW);
                                 this.frameH = Math.round(this.frameW * 3 / 4);
                             } else if (this.aspect === '1:1') {
                                 const s = Math.min(340, maxW);
                                 this.frameW = s;
                                 this.frameH = s;
                             } else {
                                 const effW = (this.rotation % 180 === 0) ? (this.natW || 16) : (this.natH || 9);
                                 const effH = (this.rotation % 180 === 0) ? (this.natH || 9) : (this.natW || 16);
                                 const r = effW / effH;
                                 this.frameW = maxW;
                                 this.frameH = Math.min(360, Math.max(180, Math.round(maxW / r)));
                                 if (this.frameH === 360) {
                                     this.frameW = Math.min(maxW, Math.round(360 * r));
                                 }
                             }
                         },
                         effDims() {
                             const w = this.natW || 800;
                             const h = this.natH || 450;
                             return (this.rotation % 180 === 0) ? { w, h } : { w: h, h: w };
                         },
                         currentScale() {
                             const d = this.effDims();
                             const base = Math.max(this.frameW / d.w, this.frameH / d.h);
                             return base * parseFloat(this.zoom || 1);
                         },
                         clampOffsets() {
                             if (!this.natW || !this.natH) return;
                             const d = this.effDims();
                             const s = this.currentScale();
                             const drawW = d.w * s;
                             const drawH = d.h * s;
                             const maxX = Math.max(0, (drawW - this.frameW) / 2);
                             const maxY = Math.max(0, (drawH - this.frameH) / 2);
                             this.offsetX = Math.max(-maxX, Math.min(maxX, this.offsetX));
                             this.offsetY = Math.max(-maxY, Math.min(maxY, this.offsetY));
                         },
                         startDrag(e) {
                             if (!this.natW) return;
                             this.dragging = true;
                             this.startX = e.clientX;
                             this.startY = e.clientY;
                             this.startOffsetX = this.offsetX;
                             this.startOffsetY = this.offsetY;
                             if (e.currentTarget && e.currentTarget.setPointerCapture) {
                                 try { e.currentTarget.setPointerCapture(e.pointerId); } catch (_) {}
                             }
                         },
                         onDrag(e) {
                             if (!this.dragging) return;
                             this.offsetX = this.startOffsetX + (e.clientX - this.startX);
                             this.offsetY = this.startOffsetY + (e.clientY - this.startY);
                             this.clampOffsets();
                         },
                         endDrag() {
                             this.dragging = false;
                         },
                         rotateBy(deg) {
                             this.rotation = (this.rotation + deg + 360) % 360;
                             this.updateFrameSize();
                             this.clampOffsets();
                         },
                         toggleFlipX() {
                             this.flipX = this.flipX === 1 ? -1 : 1;
                         },
                         resetPosition() {
                             this.zoom = 1;
                             this.rotation = 0;
                             this.flipX = 1;
                             this.offsetX = 0;
                             this.offsetY = 0;
                             this.updateFrameSize();
                             this.clampOffsets();
                         },
                         imgStyle() {
                             if (!this.natW || !this.natH) return 'display:none;';
                             const s = this.currentScale();
                             const w = this.natW * s;
                             const h = this.natH * s;
                             return `width:${w}px;height:${h}px;max-width:none;max-height:none;left:50%;top:50%;transform:translate(calc(-50% + ${this.offsetX}px),calc(-50% + ${this.offsetY}px)) rotate(${this.rotation}deg) scaleX(${this.flipX});`;
                         },
                         async applyCrop() {
                             if (!this.imgEl || !this.natW) {
                                 this.errorMsg = 'Gambar belum siap untuk disimpan.';
                                 return;
                             }
                             this.saving = true;
                             this.errorMsg = '';
                             try {
                                 const s = this.currentScale();
                                 const outRatio = Math.min(1280 / this.frameW, Math.max(1, 1 / s));
                                 const outW = Math.max(1, Math.round(this.frameW * outRatio));
                                 const outH = Math.max(1, Math.round(this.frameH * outRatio));

                                 const canvas = document.createElement('canvas');
                                 canvas.width = outW;
                                 canvas.height = outH;
                                 const ctx = canvas.getContext('2d');
                                 ctx.fillStyle = '#ffffff';
                                 ctx.fillRect(0, 0, outW, outH);
                                 ctx.save();
                                 ctx.translate(outW / 2 + this.offsetX * outRatio, outH / 2 + this.offsetY * outRatio);
                                 ctx.rotate((this.rotation * Math.PI) / 180);
                                 ctx.scale(this.flipX, 1);
                                 const drawW = this.natW * s * outRatio;
                                 const drawH = this.natH * s * outRatio;
                                 ctx.drawImage(this.imgEl, -drawW / 2, -drawH / 2, drawW, drawH);
                                 ctx.restore();

                                 const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
                                 const rootEl = this.$el.closest('[wire\\:id]');
                                 const livewireComp = (typeof $wire !== 'undefined' && $wire)
                                     ? $wire
                                     : (window.Livewire && rootEl ? window.Livewire.find(rootEl.getAttribute('wire:id')) : null);
                                 if (!livewireComp) {
                                     throw new Error('Komponen Livewire tidak ditemukan.');
                                 }
                                 await livewireComp.call('saveCroppedImage', dataUrl, this.mode, this.postImageIndex, this.mediaId, this.originalName);
                                 this.cleanupUrl();
                                 this.open = false;
                                 this.imageUrl = '';
                                 this.isObjectUrl = false;
                                 this.imgEl = null;
                             } catch (err) {
                                 this.errorMsg = 'Gagal memproses foto (pastikan gambar berasal dari komputer atau domain yang mendukung CORS).';
                             } finally {
                                 this.saving = false;
                             }
                         }
                     }"
                     x-on:open-news-cropper.window="openWith($event.detail)"
                     x-on:keydown.escape.window="if (open) closeModal()"
                     x-show="open"
                     x-cloak
                     style="z-index: 90;"
                     class="fixed inset-0 z-[90] flex items-center justify-center overflow-y-auto bg-black/75 p-2 backdrop-blur-xs sm:p-4">
                    <section class="flex max-h-[calc(100dvh-1rem)] min-h-0 w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-senat-border bg-white shadow-2xl sm:max-h-[calc(100dvh-2rem)]"
                             role="dialog" aria-modal="true" aria-labelledby="news-cropper-title">
                        <header class="flex shrink-0 items-center justify-between gap-3 border-b border-senat-sidebarLine bg-[#f8fafc] px-4 py-3.5 sm:px-6">
                            <div>
                                <h3 id="news-cropper-title" class="text-[15px] font-bold text-senat-ink">Atur &amp; Edit Foto Berita</h3>
                                <p class="text-[11px] text-senat-muted">Crop, geser posisi, putar, balik, atau atur zoom sebelum disimpan</p>
                            </div>
                            <button type="button" x-on:click="closeModal()" class="rounded-full p-1.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700" aria-label="Tutup editor foto">×</button>
                        </header>

                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto p-4 sm:p-6">
                            <template x-if="errorMsg">
                                <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[12px] font-medium text-red-700" x-text="errorMsg"></div>
                            </template>

                            {{-- Toolbar Rasio & Transformasi --}}
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="mr-1 text-[11px] font-bold text-senat-muted">Rasio:</span>
                                    <button type="button" x-on:click="setAspect('16:9')" x-bind:class="aspect === '16:9' ? 'bg-senat-primary text-white border-senat-primary' : 'bg-white text-senat-body border-senat-border hover:border-senat-primary'" class="rounded-md border px-2.5 py-1 text-[11px] font-semibold transition">16:9 (Utama)</button>
                                    <button type="button" x-on:click="setAspect('4:3')" x-bind:class="aspect === '4:3' ? 'bg-senat-primary text-white border-senat-primary' : 'bg-white text-senat-body border-senat-border hover:border-senat-primary'" class="rounded-md border px-2.5 py-1 text-[11px] font-semibold transition">4:3 (Galeri)</button>
                                    <button type="button" x-on:click="setAspect('1:1')" x-bind:class="aspect === '1:1' ? 'bg-senat-primary text-white border-senat-primary' : 'bg-white text-senat-body border-senat-border hover:border-senat-primary'" class="rounded-md border px-2.5 py-1 text-[11px] font-semibold transition">1:1 (Persegi)</button>
                                    <button type="button" x-on:click="setAspect('free')" x-bind:class="aspect === 'free' ? 'bg-senat-primary text-white border-senat-primary' : 'bg-white text-senat-body border-senat-border hover:border-senat-primary'" class="rounded-md border px-2.5 py-1 text-[11px] font-semibold transition">Asli</button>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" x-on:click="rotateBy(-90)" title="Putar 90° kiri" class="rounded-md border border-senat-border bg-white px-2.5 py-1 text-[11px] font-semibold text-senat-ink hover:border-senat-primary">↺ 90°</button>
                                    <button type="button" x-on:click="rotateBy(90)" title="Putar 90° kanan" class="rounded-md border border-senat-border bg-white px-2.5 py-1 text-[11px] font-semibold text-senat-ink hover:border-senat-primary">↻ 90°</button>
                                    <button type="button" x-on:click="toggleFlipX()" x-bind:class="flipX === -1 ? 'border-senat-primary bg-blue-50 text-senat-primary' : 'border-senat-border bg-white text-senat-ink hover:border-senat-primary'" class="rounded-md border px-2.5 py-1 text-[11px] font-semibold transition">Balik</button>
                                    <button type="button" x-on:click="resetPosition()" class="rounded-md border border-senat-border bg-white px-2.5 py-1 text-[11px] font-semibold text-senat-ink hover:border-senat-primary">Reset</button>
                                </div>
                            </div>

                            {{-- Area Frame Crop Interaktif --}}
                            <div class="flex justify-center rounded-xl border border-senat-border bg-slate-900/95 p-3 sm:p-4">
                                <div x-on:pointerdown="startDrag($event)"
                                     x-on:pointermove="onDrag($event)"
                                     x-on:pointerup="endDrag()"
                                     x-on:pointercancel="endDrag()"
                                     x-bind:style="`width:${frameW}px;height:${frameH}px;touch-action:none;`"
                                     class="relative cursor-grab overflow-hidden rounded-lg border-2 border-white/80 bg-slate-800 shadow-inner active:cursor-grabbing select-none">
                                    <img x-bind:src="imageUrl"
                                         alt="Pratinjau edit foto"
                                         draggable="false"
                                         x-bind:style="imgStyle()"
                                         class="pointer-events-none absolute select-none">
                                    {{-- Garis Bantu Rule-of-Thirds --}}
                                    <div class="pointer-events-none absolute inset-0 grid grid-cols-3 grid-rows-3 opacity-35">
                                        <div class="border-r border-b border-white/60"></div>
                                        <div class="border-r border-b border-white/60"></div>
                                        <div class="border-b border-white/60"></div>
                                        <div class="border-r border-b border-white/60"></div>
                                        <div class="border-r border-b border-white/60"></div>
                                        <div class="border-b border-white/60"></div>
                                        <div class="border-r border-white/60"></div>
                                        <div class="border-r border-white/60"></div>
                                        <div></div>
                                    </div>
                                </div>
                            </div>

                            {{-- Kontrol Zoom --}}
                            <div class="flex items-center gap-3 rounded-lg border border-senat-border bg-senat-surface px-3.5 py-2.5">
                                <span class="text-[11px] font-bold text-senat-ink">Zoom</span>
                                <input type="range"
                                       min="1"
                                       max="3"
                                       step="0.05"
                                       x-model="zoom"
                                       x-on:input="clampOffsets()"
                                       class="flex-1 accent-senat-primary cursor-pointer">
                                <span class="w-11 text-right font-mono text-[11px] font-bold text-senat-primary" x-text="parseFloat(zoom).toFixed(2) + 'x'"></span>
                            </div>
                        </div>

                        <footer class="flex shrink-0 items-center justify-between gap-3 border-t border-senat-sidebarLine bg-[#f8fafc] px-4 py-3 sm:px-6">
                            <span class="text-[11px] text-senat-muted">Tip: Seret foto di dalam bingkai untuk memposisikan objek.</span>
                            <div class="flex items-center gap-2">
                                <button type="button" x-on:click="closeModal()" class="rounded-lg border border-senat-border bg-white px-4 py-2 text-[12px] font-semibold text-senat-body hover:bg-slate-50">Batal</button>
                                <button type="button"
                                        x-on:click="applyCrop()"
                                        x-bind:disabled="saving || !natW"
                                        class="rounded-lg bg-senat-primary px-4 py-2 text-[12px] font-semibold text-white hover:bg-senat-primaryHover disabled:opacity-50">
                                    <span x-show="!saving">Terapkan &amp; Simpan Foto</span>
                                    <span x-show="saving">Menyimpan...</span>
                                </button>
                            </div>
                        </footer>
                    </section>
                </div>
