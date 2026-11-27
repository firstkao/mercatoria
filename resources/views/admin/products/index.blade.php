@extends('admin.layouts.admin')

@section('title', 'Semua Produk')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Semua Produk</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Kelola daftar produk</p>
        </div>
        <a href="{{ route('office.products.create') }}"
           style="display:inline-flex; align-items:center; gap:8px; background:#111827; color:#fff; padding:10px 16px; border-radius:12px; font-size:14px; font-weight:600; text-decoration:none;">
            + Tambah Produk
        </a>
    </div>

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
    <div style="display:flex; gap:4px; flex-wrap:wrap; margin-bottom:16px; border-bottom:1px solid #E5E7EB;">
        @foreach ($statusTabs as $tab)
            @php
                $isActive = (string) $activeStatus === (string) $tab['key'];
                $tabUrl = route('office.products.index', array_filter(
                    array_merge(request()->except(['status', 'page']), ['status' => $tab['key']]),
                    fn ($v) => $v !== null && $v !== ''
                ));
            @endphp
            <a href="{{ $tabUrl }}"
               style="display:inline-flex; align-items:center; gap:6px; padding:10px 14px; font-size:13px; text-decoration:none; border-bottom:2px solid {{ $isActive ? '#4F46E5' : 'transparent' }}; color:{{ $isActive ? '#4F46E5' : '#6B7280' }}; font-weight:{{ $isActive ? '600' : '500' }}; margin-bottom:-1px;">
                {{ $tab['label'] }}
                <span style="display:inline-block; min-width:20px; text-align:center; background:{{ $isActive ? '#EEF2FF' : '#F3F4F6' }}; color:{{ $isActive ? '#4F46E5' : '#6B7280' }}; font-size:11px; font-weight:600; padding:1px 6px; border-radius:9999px;">
                    {{ number_format($tab['count'], 0, ',', '.') }}
                </span>
            </a>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET" style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:16px; margin-bottom:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <input type="hidden" name="status" value="{{ request('status') }}">

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:12px;">
            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#6B7280; margin-bottom:6px;">Game</label>
                <select name="game_id" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Game</option>
                    @foreach (($games ?? collect()) as $g)
                        <option value="{{ $g->id }}" @selected(request('game_id') == $g->id)>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#6B7280; margin-bottom:6px;">Developer</label>
                <select name="developer_id" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Developer</option>
                    @foreach (($developers ?? collect()) as $dev)
                        <option value="{{ $dev->id }}" @selected(request('developer_id') == $dev->id)>{{ $dev->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#6B7280; margin-bottom:6px;">Tipe</label>
                <select name="type" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Tipe</option>
                    <option value="single" @selected(request('type') === 'single')>Simple</option>
                    <option value="variable" @selected(request('type') === 'variable')>Variable</option>
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#6B7280; margin-bottom:6px;">Stok</label>
                <select name="availability" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Stok</option>
                    <option value="tersedia" @selected(request('availability') === 'tersedia')>Tersedia</option>
                    <option value="kosong" @selected(request('availability') === 'kosong')>Kosong</option>
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#6B7280; margin-bottom:6px;">Tag</label>
                <select name="tag" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Semua Tag</option>
                    @foreach (($tags ?? collect()) as $tg)
                        <option value="{{ $tg->id }}" @selected(request('tag') == $tg->id)>{{ $tg->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display:block; font-size:12px; font-weight:500; color:#6B7280; margin-bottom:6px;">Urutkan</label>
                <select name="sort" style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
                    <option value="">Terbaru</option>
                    <option value="terlama" @selected(request('sort') === 'terlama')>Terlama</option>
                    <option value="nama_asc" @selected(request('sort') === 'nama_asc')>Nama A–Z</option>
                    <option value="nama_desc" @selected(request('sort') === 'nama_desc')>Nama Z–A</option>
                    <option value="harga_asc" @selected(request('sort') === 'harga_asc')>Harga RMB terendah</option>
                    <option value="harga_desc" @selected(request('sort') === 'harga_desc')>Harga RMB tertinggi</option>
                </select>
            </div>

            <div style="grid-column:span 2;">
                <label style="display:block; font-size:12px; font-weight:500; color:#6B7280; margin-bottom:6px;">Cari</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Nama / SKU..."
                       style="width:100%; border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:flex; align-items:center; gap:8px; margin-top:14px;">
            <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:14px; font-weight:600; cursor:pointer;">
                Terapkan
            </button>
            @if (request()->hasAny(['game_id', 'developer_id', 'type', 'availability', 'tag', 'sort', 'q']))
                <a href="{{ route('office.products.index', request('status') ? ['status' => request('status')] : []) }}"
                   style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 16px; font-size:14px; text-decoration:none;">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Bulk Form + Table --}}
    <form method="POST" action="{{ route('office.products.bulk') }}" data-confirm-dynamic onsubmit="return confirmBulkAction(this)">
        @csrf

        {{-- Bulk Action (di atas tabel) --}}
        <div style="margin-bottom:16px; background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px;">
                <span style="font-size:13px; font-weight:600; color:#6B7280;">Aksi Massal</span>
                <select name="action" id="bulk-action-select" style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; color:#374151; background:#fff; cursor:pointer;">
                    <option value="publikasikan">Publikasikan</option>
                    <option value="draf">Draf</option>
                    <option value="sembunyikan">Sembunyikan</option>
                    <option value="ubah_tag">Ubah Tag</option>
                    <option value="hapus">Hapus Permanen</option>
                </select>
                <button type="submit" style="margin-left:auto; background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:14px; font-weight:600; cursor:pointer;">
                    Terapkan
                </button>
            </div>

            <div id="bulk-tag-wrap" hidden style="margin-top:12px; padding-top:12px; border-top:1px solid #F3F4F6;">
                <p style="margin:0 0 8px; font-size:12px; color:#6B7280;">Pilih tag (boleh lebih dari satu). Tag lama akan diganti.</p>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    @forelse (($tags ?? collect()) as $tag)
                        <label style="display:inline-flex; align-items:center; gap:6px; border:1px solid #E5E7EB; border-radius:9999px; padding:6px 12px; font-size:13px; color:#374151; cursor:pointer; background:#fff;">
                            <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" style="accent-color:#4F46E5;">
                            {{ $tag->name }}
                        </label>
                    @empty
                        <span style="font-size:13px; color:#9CA3AF;">Belum ada tag.</span>
                    @endforelse
                </div>
            </div>
        </div>

        <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:14px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                            <th style="padding:12px 16px; width:40px;">
                                <input type="checkbox" id="check-all-products" style="width:16px; height:16px;">
                            </th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; width:56px;">Gambar</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Nama</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">SKU</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Game</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Developer</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; white-space:nowrap;">Tag</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; white-space:nowrap;">Stok</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Harga</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Status</th>
                            <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase; white-space:nowrap;">Tanggal</th>
                            <th style="padding:12px 16px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr style="border-bottom:1px solid #F3F4F6;">
                                <td style="padding:12px 16px;">
                                    <input type="checkbox" name="ids[]" value="{{ $product->id }}" style="width:16px; height:16px;">
                                </td>
                                <td style="padding:12px 16px;">
                                    @if ($product->image_path)
                                        <img src="{{ asset('storage/' . $product->image_path) }}" alt=""
                                             style="width:40px; height:40px; border-radius:8px; object-fit:cover; border:1px solid #E5E7EB; display:block;">
                                    @else
                                        <div style="width:40px; height:40px; border-radius:8px; border:1px solid #E5E7EB; background:#F9FAFB; display:flex; align-items:center; justify-content:center;">
                                            <i class="bi bi-image" style="color:#9CA3AF;"></i>
                                        </div>
                                    @endif
                                </td>
                                <td style="padding:12px 16px;">
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <span style="font-weight:500; color:#111827;">{{ $product->name }}</span>
                                        @if ($product->is_split_box)
                                            <span style="background:#EFF6FF; color:#1D4ED8; font-size:10px; font-weight:600; padding:2px 6px; border-radius:4px;">
                                                Split Box
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding:12px 16px; font-size:12px; color:#6B7280;">{{ $product->sku }}</td>
                                <td style="padding:12px 16px; color:#4B5563;">{{ $product->game->name ?? '—' }}</td>
                                <td style="padding:12px 16px; color:#4B5563;">{{ $product->developer->name ?? '—' }}</td>
                                <td style="padding:12px 16px;">@forelse ($product->tags->take(3) as $tag)<span style="display:inline-block; margin:0 4px 2px 0; background:#EEF2FF; color:#4338CA; font-size:10px; font-weight:600; padding:2px 6px; border-radius:4px; white-space:nowrap;">{{ $tag->name }}</span>@empty<span style="color:#9CA3AF;">-</span>@endforelse@if ($product->tags->count() > 3)<span style="font-size:10px; color:#6B7280;">+{{ $product->tags->count() - 3 }}</span>@endif</td>
                                <td style="padding:12px 16px; white-space:nowrap;">@if ($product->isVariable() ? $product->hasBuyableVariant() : $product->availability === 'tersedia')<span style="display:inline-flex; align-items:center; gap:6px; background:#fff; border:1px solid #A7F3D0; color:#047857; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Tersedia</span>@else<span style="display:inline-flex; align-items:center; gap:6px; background:#fff; border:1px solid #FECACA; color:#B91C1C; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Kosong</span>@endif</td>
                                <td style="padding:12px 16px; color:#111827; white-space:nowrap;">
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
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#ECFDF5; color:#047857; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                                            <span style="width:6px; height:6px; border-radius:50%; background:#10B981;"></span>
                                            Published
                                        </span>
                                    @elseif ($product->status === \App\Models\Product::STATUS_HIDDEN)
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#F3F4F6; color:#4B5563; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                                            <span style="width:6px; height:6px; border-radius:50%; background:#9CA3AF;"></span>
                                            Hidden
                                        </span>
                                        @if ($product->isVariable() ? ! $product->hasBuyableVariant() : $product->availability === \App\Models\Product::AVAIL_KOSONG)
                                            <div style="margin-top:4px; font-size:10px; color:#9CA3AF;">Otomatis: stok kosong</div>
                                        @endif
                                    @else
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#FFFBEB; color:#B45309; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">
                                            <span style="width:6px; height:6px; border-radius:50%; background:#F59E0B;"></span>
                                            Draft
                                        </span>
                                    @endif
                                </td>
                                <td style="padding:12px 16px; color:#6B7280; font-size:12px; white-space:nowrap;">{{ $product->created_at?->format('d/m/Y') ?? '-' }}</td>
                                <td style="padding:12px 16px; text-align:right; white-space:nowrap;">
                                    <a href="{{ route('office.products.edit', $product) }}"
                                       style="display:inline-flex; align-items:center; gap:6px; border:1px solid #E5E7EB; padding:6px 12px; border-radius:8px; font-size:12px; color:#374151; text-decoration:none;">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    @if (\Illuminate\Support\Facades\Route::has('office.products.preview'))
                                        <a href="{{ route('office.products.preview', $product) }}" target="_blank"
                                           title="Lihat di toko"
                                           style="display:inline-flex; align-items:center; gap:6px; border:1px solid #E5E7EB; padding:6px 12px; border-radius:8px; font-size:12px; color:#374151; text-decoration:none; margin-left:6px;">
                                            <i class="bi bi-box-arrow-up-right"></i> Preview
                                        </a>
                                    @endif
                                    <button type="submit" form="product-dup-{{ $product->id }}"
                                            title="Salin produk ini"
                                            style="display:inline-flex; align-items:center; gap:6px; border:1px solid #E5E7EB; padding:6px 12px; border-radius:8px; font-size:12px; color:#374151; background:#fff; cursor:pointer; margin-left:6px;">
                                        <i class="bi bi-files"></i> Duplikat
                                    </button>
                                    @php($orderCount = (int) ($product->order_items_count ?? 0))
                                    @php($delMsg = 'Hapus produk '.$product->name.'? Tindakan ini tidak bisa dibatalkan.'.($orderCount > 0 ? ' PERHATIAN: '.$orderCount.' order memakai produk ini (invoice & snapshot tetap aman).' : ' Belum ada order yang memakai produk ini.'))
                                    <button type="submit" form="product-del-{{ $product->id }}"
                                            title="{{ $delMsg }}" style="display:inline-flex; align-items:center; gap:6px; border:1px solid #FEE2E2; padding:6px 12px; border-radius:8px; font-size:12px; color:#DC2626; background:#fff; cursor:pointer; margin-left:6px;">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="padding:48px 16px; text-align:center; color:#9CA3AF;">
                                    <i class="bi bi-box-seam" style="font-size:40px; display:block; margin-bottom:8px;"></i>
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

    <div style="margin-top:20px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px;">
        <p style="margin:0; font-size:13px; color:#6B7280;">
            Menampilkan <strong style="color:#111827;">{{ $products->count() }}</strong> dari
            <strong style="color:#111827;">{{ $products->total() }}</strong> produk
        </p>
        <div>{{ $products->withQueryString()->links() }}</div>
    </div>

</div>

<script>
document.getElementById('check-all-products')?.addEventListener('change', function () {
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => {
        cb.checked = this.checked;
    });
});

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