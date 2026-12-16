@extends('admin.layouts.admin')

@section('title', 'Semua Produk')

@section('content')
<style>
    /* Chip tag tabel produk — hue flag frontend (product-card): presale biru, limited merah. */
    .ptag { display:inline-block; margin:0 4px 2px 0; padding:2px 6px; border-radius:4px; font-size:10px; font-weight:600; white-space:nowrap; background:#F1F0F4; color:#26222f; }
    .ptag-presale { background:#E1F5FE; color:#0277BD; }
    .ptag-limited { background:#FFF5F5; color:#9E2B25; }
    .ptag-last-stock { background:#FEF3C7; color:#92400E; }
</style>
<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Semua Produk</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kelola daftar produk.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            {{-- Export mengikuti filter yang sedang aktif (Game, status, tag, …). --}}
            <a href="{{ route('office.products.export', request()->except('page')) }}"
               style="display:inline-flex; align-items:center; gap:8px; background:#fff; color:#26222f; border:1px solid #ddd; padding:10px 20px; border-radius:9999px; font-size:14px; font-weight:600; text-decoration:none;">
                <i class="bi bi-download"></i>Ekspor CSV
            </a>
            <button type="button" onclick="document.getElementById('import-csv-input').click()"
                    style="display:inline-flex; align-items:center; gap:8px; background:#fff; color:#26222f; border:1px solid #ddd; padding:10px 20px; border-radius:9999px; font-size:14px; font-weight:600; cursor:pointer;">
                <i class="bi bi-upload"></i>Impor CSV
            </button>
            {{-- Panduan format sebagai MODAL: impor jauh lebih sering salah
                 daripada ekspor, tapi tidak perlu halaman/route sendiri. --}}
            <button type="button" id="import-csv-guide"
                    title="Bentuk CSV yang benar + berkas contoh yang tinggal diisi"
                    style="display:inline-flex; align-items:center; gap:6px; background:#fff; color:#555; border:1px solid #ddd; padding:10px 16px; border-radius:9999px; font-size:13px; font-weight:600; cursor:pointer;">
                <i class="bi bi-question-circle"></i>Panduan
            </button>
            <a href="{{ route('office.products.create') }}"
               style="display:inline-flex; align-items:center; gap:8px; background:#26222f; color:#fff; border:1px solid #26222f; padding:10px 20px; border-radius:9999px; font-size:14px; font-weight:600; text-decoration:none;">
                <i class="bi bi-plus-lg"></i> Tambah Produk
            </a>
        </div>
    </div>

    {{-- Form impor tersembunyi: di luar form filter/bulk supaya tidak nested (HTML invalid).
         Impor selalu menambah/memperbarui sesuai SKU — tidak pernah menghapus produk lama,
         jadi tanpa dialog apa pun: pilih berkas, langsung diproses. --}}
    <form id="import-csv-form" method="POST" action="{{ route('office.products.import') }}" enctype="multipart/form-data" style="display:none;">
        @csrf
        <input type="file" name="file" id="import-csv-input" accept=".csv,text/csv" required onchange="if (this.files.length) this.form.submit();">
    </form>

    {{-- Indikator proses: berkas besar butuh beberapa detik (gambar diunduh,
         watermark). Tanpa ini tombol terasa mati dan pemilik mengklik ulang. --}}
    <div id="import-csv-progress" hidden
         style="display:flex; align-items:center; gap:10px; margin-bottom:16px; padding:12px 16px; border:1px solid #ddd; border-radius:12px; background:#F9FAFB; font-size:13px; color:#555;">
        <i class="bi bi-hourglass-split"></i>
        <span>Mengimpor berkas — jangan tutup halaman ini. Atribut &amp; varian sedang ditautkan…</span>
    </div>

    {{-- Panduan format (modal). Disiapkan di controller: cukup sekali query. --}}
    @include('admin.products.partials.import-guide-modal', ['guideAdaVarianTanpaAtribut' => $importGuideWarning ?? false])

    {{-- Tab Status --}}
    @php
        $activeStatus = request('status');
        $statusTabs = [
            ['key' => null, 'label' => 'Semua', 'count' => $statusCounts['semua'] ?? 0],
            ['key' => \App\Models\Product::STATUS_PUBLISHED, 'label' => 'Terbit', 'count' => $statusCounts[\App\Models\Product::STATUS_PUBLISHED] ?? 0],
            ['key' => \App\Models\Product::STATUS_DRAFT, 'label' => 'Draf', 'count' => $statusCounts[\App\Models\Product::STATUS_DRAFT] ?? 0],
            ['key' => \App\Models\Product::STATUS_HIDDEN, 'label' => 'Sembunyikan', 'count' => $statusCounts[\App\Models\Product::STATUS_HIDDEN] ?? 0],
        ];
    @endphp
    <div style="display:flex; gap:4px; flex-wrap:wrap; margin-bottom:16px; border-bottom:1px solid #ddd;">
        @foreach ($statusTabs as $tab)
            @php
                $isActive = (string) $activeStatus === (string) $tab['key'];
                $tabUrl = route('office.products.index', array_filter(
                    array_merge(request()->except(['status', 'page']), ['status' => $tab['key']]),
                    fn ($v) => $v !== null && $v !== ''
                ));
            @endphp
            <a href="{{ $tabUrl }}"
               style="display:inline-flex; align-items:center; gap:6px; padding:10px 14px; font-size:13px; text-decoration:none; border-bottom:2px solid {{ $isActive ? '#26222f' : 'transparent' }}; color:{{ $isActive ? '#26222f' : '#757575' }}; font-weight:{{ $isActive ? '600' : '500' }}; margin-bottom:-1px;">
                {{ $tab['label'] }}
                <span style="display:inline-block; min-width:20px; text-align:center; background:{{ $isActive ? '#F1F0F4' : '#F9FAFB' }}; color:{{ $isActive ? '#26222f' : '#757575' }}; font-size:11px; font-weight:600; padding:1px 6px; border-radius:9999px;">
                    {{ number_format($tab['count'], 0, ',', '.') }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET" style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:16px; margin-bottom:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <input type="hidden" name="status" value="{{ request('status') }}">

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:12px;">
            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Game</label>
                <select name="game_id" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Game</option>
                    @foreach (($games ?? collect()) as $g)
                        <option value="{{ $g->id }}" @selected(request('game_id') == $g->id)>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Developer</label>
                <select name="developer_id" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Developer</option>
                    @foreach (($developers ?? collect()) as $dev)
                        <option value="{{ $dev->id }}" @selected(request('developer_id') == $dev->id)>{{ $dev->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Tipe</label>
                <select name="type" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Tipe</option>
                    <option value="single" @selected(request('type') === 'single')>Simple</option>
                    <option value="variable" @selected(request('type') === 'variable')>Variable</option>
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Stok</label>
                <select name="availability" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Stok</option>
                    <option value="tersedia" @selected(request('availability') === 'tersedia')>Tersedia</option>
                    <option value="kosong" @selected(request('availability') === 'kosong')>Kosong</option>
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Tag</label>
                <select name="tag" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Tag</option>
                    @foreach (($tags ?? collect()) as $tg)
                        <option value="{{ $tg->id }}" @selected(request('tag') == $tg->id)>{{ $tg->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Urutkan</label>
                <select name="sort" style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Terbaru</option>
                    <option value="terlama" @selected(request('sort') === 'terlama')>Terlama</option>
                    <option value="nama_asc" @selected(request('sort') === 'nama_asc')>Nama A–Z</option>
                    <option value="nama_desc" @selected(request('sort') === 'nama_desc')>Nama Z–A</option>
                    <option value="harga_asc" @selected(request('sort') === 'harga_asc')>Harga RMB terendah</option>
                    <option value="harga_desc" @selected(request('sort') === 'harga_desc')>Harga RMB tertinggi</option>
                </select>
            </div>

            <div style="grid-column:span 2;">
                <label style="display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px;">Cari</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Nama / SKU..."
                       style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:flex; align-items:center; gap:8px; margin-top:14px;">
            <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                Terapkan
            </button>
            @if (request()->hasAny(['game_id', 'developer_id', 'type', 'availability', 'tag', 'sort', 'q']))
                <a href="{{ route('office.products.index', request('status') ? ['status' => request('status')] : []) }}"
                   style="border:1px solid #ddd; background:#fff; color:#555; border-radius:9999px; padding:8px 16px; font-size:14px; font-weight:500; text-decoration:none;">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Bulk Form + Table --}}
    <form method="POST" action="{{ route('office.products.bulk') }}" data-confirm-dynamic onsubmit="return confirmBulkAction(this)">
        @csrf

        {{-- Bulk Action (di atas tabel) --}}
        <div style="margin-bottom:16px; background:#fff; border:1px solid #ddd; border-radius:16px; padding:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px;">
                <span style="font-size:13px; font-weight:600; color:#757575;">Aksi Massal</span>
                <select name="action" id="bulk-action-select" style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; color:#555; background:#fff; cursor:pointer;">
                    <option value="publikasikan">Publikasikan</option>
                    <option value="draf">Draf</option>
                    <option value="sembunyikan">Sembunyikan</option>
                    <option value="ubah_tag">Ubah Tag</option>
                    <option value="hapus">Hapus Permanen</option>
                </select>
                <button type="submit" style="margin-left:auto; background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                    Terapkan
                </button>
            </div>

            <div id="bulk-tag-wrap" hidden style="margin-top:12px; padding-top:12px; border-top:1px solid #F9FAFB;">
                <p style="margin:0 0 8px; font-size:12px; color:#757575;">Pilih tag (boleh lebih dari satu). Tag lama akan diganti.</p>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    @forelse (($tags ?? collect()) as $tag)
                        <label style="display:inline-flex; align-items:center; gap:6px; border:1px solid #ddd; border-radius:9999px; padding:6px 12px; font-size:13px; color:#555; cursor:pointer; background:#fff;">
                            <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" style="accent-color:#26222f;">
                            {{ $tag->name }}
                        </label>
                    @empty
                        <span style="font-size:13px; color:#757575;">Belum ada tag.</span>
                    @endforelse
                </div>
            </div>
        </div>

        <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                            <th style="padding:12px 16px; width:40px;">
                                <input type="checkbox" id="check-all-products" style="width:16px; height:16px;">
                            </th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; width:56px;">Gambar</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">SKU</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Game</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Developer</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; white-space:nowrap;">Tag</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Harga</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Status</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em; white-space:nowrap;">Tanggal</th>
                            <th style="padding:12px 16px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr style="border-bottom:1px solid #F9FAFB;">
                                <td style="padding:12px 16px;">
                                    <input type="checkbox" name="ids[]" value="{{ $product->id }}" style="width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    @if ($product->image_path)
                                        <img src="{{ asset('storage/' . $product->image_path) }}" alt=""
                                             style="width:40px; height:40px; border-radius:8px; object-fit:cover; border:1px solid #ddd; display:block;">
                                    @else
                                        <div style="width:40px; height:40px; border-radius:8px; border:1px solid #ddd; background:#F9FAFB; display:flex; align-items:center; justify-content:center;">
                                            <i class="bi bi-image" style="color:#757575;"></i>
                                        </div>
                                    @endif
                                </td>
                                <td style="padding:12px 16px;">
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <span style="font-weight:500; color:#26222f;">{{ $product->name }}</span>
                                        @if ($product->is_split_box)
                                            <span style="background:#E8F5FA; color:#0C6FA6; font-size:10px; font-weight:600; padding:2px 6px; border-radius:4px;">
                                                Split Box
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding:12px 16px; font-size:12px; color:#757575;">{{ $product->sku }}</td>
                                <td style="padding:12px 16px; color:#555;">{{ $product->game->name ?? '—' }}</td>
                                <td style="padding:12px 16px; color:#555;">{{ $product->developer->name ?? '—' }}</td>
                                <td style="padding:12px 16px;">@forelse ($product->tags->take(3) as $tag)<span class="ptag {{ $tag->slug === 'presale' ? 'ptag-presale' : ($tag->slug === 'limited' ? 'ptag-limited' : ($tag->slug === 'last-stock' ? 'ptag-last-stock' : '')) }}">{{ $tag->name }}</span>@empty<span style="color:#757575;">-</span>@endforelse@if ($product->tags->count() > 3)<span style="font-size:10px; color:#757575;">+{{ $product->tags->count() - 3 }}</span>@endif</td>
                                <td style="padding:12px 16px; color:#26222f; white-space:nowrap;">
                                    @php($range = $priceRanges[$product->id] ?? null)
                                    @if ($range && $range['min'] !== null)
                                        @if ($range['min'] != $range['max'])
                                            {{ format_rp($range['min']).' - '.format_rp($range['max']) }}
                                        @else
                                            {{ format_rp($range['min']) }}
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td style="padding:12px 16px;">
                                    @if ($product->status === \App\Models\Product::STATUS_PUBLISHED)
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                                            <span style="width:6px; height:6px; border-radius:50%; background:#167A3D;"></span>
                                            Terbit
                                        </span>
                                    @elseif ($product->status === \App\Models\Product::STATUS_HIDDEN)
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#F9FAFB; color:#555; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                                            <span style="width:6px; height:6px; border-radius:50%; background:#757575;"></span>
                                            Sembunyikan
                                        </span>
                                        @if ($product->isVariable() ? ! $product->hasBuyableVariant() : $product->availability === \App\Models\Product::AVAIL_KOSONG)
                                            <div style="margin-top:4px; font-size:10px; color:#757575;">Otomatis: stok kosong</div>
                                        @endif
                                    @else
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#FEF3C7; color:#92400E; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                                            <span style="width:6px; height:6px; border-radius:50%; background:#92400E;"></span>
                                            Draf
                                        </span>
                                    @endif
                                </td>
                                <td style="padding:12px 16px; color:#757575; font-size:12px; white-space:nowrap;">{{ $product->created_at?->translatedFormat('d M Y') ?? '-' }}</td>
                                <td style="padding:12px 16px; text-align:right; white-space:nowrap;">
                                    <a href="{{ route('office.products.edit', $product) }}"
                                       style="display:inline-flex; align-items:center; gap:6px; border:1px solid #ddd; padding:6px 12px; border-radius:9999px; font-size:12px; font-weight:500; color:#555; background:#fff; text-decoration:none;">
                                        <i class="bi bi-pencil"></i> Sunting
                                    </a>
                                    @if (\Illuminate\Support\Facades\Route::has('office.products.preview'))
                                        <a href="{{ route('office.products.preview', $product) }}" target="_blank"
                                           title="Lihat di toko"
                                           style="display:inline-flex; align-items:center; gap:6px; border:1px solid #ddd; padding:6px 12px; border-radius:8px; font-size:12px; color:#555; text-decoration:none; margin-left:6px;">
                                            <i class="bi bi-box-arrow-up-right"></i> Pratinjau
                                        </a>
                                    @endif
                                    <button type="submit" form="product-dup-{{ $product->id }}"
                                            title="Salin produk ini"
                                            style="display:inline-flex; align-items:center; gap:6px; border:1px solid #ddd; padding:6px 12px; border-radius:8px; font-size:12px; color:#555; background:#fff; cursor:pointer; margin-left:6px;">
                                        <i class="bi bi-files"></i> Duplikat
                                    </button>
                                    @php($orderCount = (int) ($product->order_items_count ?? 0))
                                    @php($delMsg = 'Hapus produk '.$product->name.'? Tindakan ini tidak bisa dibatalkan.'.($orderCount > 0 ? ' PERHATIAN: '.$orderCount.' order memakai produk ini (invoice & snapshot tetap aman).' : ' Belum ada order yang memakai produk ini.'))
                                    <button type="submit" form="product-del-{{ $product->id }}"
                                            title="{{ $delMsg }}" style="display:inline-flex; align-items:center; gap:6px; border:1px solid #F3C4C4; padding:6px 12px; border-radius:9999px; font-size:12px; font-weight:500; color:#9E2B25; background:#FFF5F5; cursor:pointer; margin-left:6px;">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="padding:48px 16px; text-align:center; color:#757575;">
                                    <i class="bi bi-box-seam" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                                    Tidak ada produk ditemukan
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    {{-- Hidden forms per baris (di luar bulk form: hindari nested form) --}}
    @foreach ($products as $product)
        <form id="product-del-{{ $product->id }}" method="POST" action="{{ route('office.products.destroy', $product) }}"
              data-confirm="{{ $delMsg ?? ('Hapus produk '.$product->name.'?') }}" style="display:none;">
            @csrf
            @method('DELETE')
        </form>
        <form id="product-dup-{{ $product->id }}" method="POST" action="{{ route('office.products.duplicate', $product) }}" style="display:none;">
            @csrf
        </form>
    @endforeach

    {{-- Count "Menampilkan X sampai Y dari Z hasil" disediakan view pagination bawaan (lang/id.json) — jangan dobel di sini. --}}
    <div style="margin-top:20px; text-align:right;">{{ $products->withQueryString()->links('pagination::admin-pager') }}</div>

</div>

<script>
document.getElementById('check-all-products')?.addEventListener('change', function () {
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => {
        cb.checked = this.checked;
    });
});

// Tampilkan indikator + matikan tombol selama berkas diproses (impor bisa
// lama: gambar diunduh & diberi watermark). Submit ada di onchange input.
document.getElementById('import-csv-input')?.addEventListener('change', function () {
    if (!this.files.length) return;

    const progress = document.getElementById('import-csv-progress');
    if (progress) progress.hidden = false;

    document.querySelectorAll('button, a').forEach(function (el) {
        const label = (el.textContent || '').trim();
        if (label.includes('Impor CSV') || label.includes('Ekspor CSV') || label === 'Panduan') {
            el.style.pointerEvents = 'none';
            el.style.opacity = '.6';
        }
    });
});

// Panduan impor: modal (bukan halaman) — isinya bentuk CSV + berkas contoh.
(function () {
    const openBtn = document.getElementById('import-csv-guide');
    const modal = document.getElementById('import-guide-modal');
    if (!openBtn || !modal) return;

    const panel = modal.firstElementChild;

    function buka() {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        modal.querySelector('[data-import-guide-close]')?.focus();
    }

    function tutup() {
        modal.style.display = 'none';
        document.body.style.overflow = '';
        openBtn.focus();
    }

    openBtn.addEventListener('click', function (e) {
        e.preventDefault();
        buka();
    });

    modal.querySelectorAll('[data-import-guide-close]').forEach(el => el.addEventListener('click', tutup));
    modal.addEventListener('click', function (e) {
        if (!panel.contains(e.target)) tutup();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.style.display === 'flex') tutup();
    });

    // "Sudah siap" → tutup modal & langsung buka pemilih berkas.
    modal.querySelector('[data-import-guide-pick]')?.addEventListener('click', function () {
        tutup();
        document.getElementById('import-csv-input')?.click();
    });
})();

const bulkActionSelect = document.getElementById('bulk-action-select');
const bulkTagWrap = document.getElementById('bulk-tag-wrap');

bulkActionSelect?.addEventListener('change', function () {
    if (bulkTagWrap) bulkTagWrap.hidden = this.value !== 'ubah_tag';
});

function confirmBulkAction(form) {
    const action = form.querySelector('select[name="action"]').value;
    const count = form.querySelectorAll('input[name="ids[]"]:checked').length;

    if (count === 0) {
        window.adminAlert('Pilih minimal 1 produk.');
        return false;
    }

    if (action === 'ubah_tag' && form.querySelectorAll('input[name="tag_ids[]"]:checked').length === 0) {
        window.adminAlert('Pilih minimal 1 tag untuk diterapkan.');
        return false;
    }

    const msg = action === 'hapus'
        ? `Hapus PERMANEN ${count} produk? Tidak bisa dibatalkan!`
        : action === 'ubah_tag'
            ? `Ganti tag ${count} produk dengan ${bulkTagSelect.selectedOptions.length} tag terpilih?`
            : `Terapkan "${action}" ke ${count} produk?`;

    // PRD 30: kirim ke modal konfirmasi global (tanpa confirm() browser).
    window.dispatchEvent(new CustomEvent('admin-confirm', {
        detail: { text: msg, danger: action === 'hapus', form: form },
    }));

    return false; // submit lanjut dari modal (dataset.confirmed)
}
</script>
@endsection