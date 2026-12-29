@extends('layouts.app')

@section('title', $product->name.' — MERCATORIA')

@section('content')
    @php
        $mainPath = $variant?->image_path ?? $product->image_path;
        $mainDisplay = $mainPath ? \App\Services\Image\ImageOptimizerService::displayPath($mainPath, 'thumb') : null;
        $mainExists = $mainDisplay && \Illuminate\Support\Facades\Storage::disk('local')->exists($mainDisplay);
        $mainImageUrl = $mainExists
            ? \App\Services\Image\ImageOptimizerService::fullUrl($mainPath)
            : asset('img/placeholder/placeholder-produk-800x800.png');
        // PRD §52.3 / v4.21: Sócio tidak bisa memakai share link — fitur share
        // (dan +koin-nya) adalah benefit buyer; blok share disembunyikan + POST
        // /share ditolak di ShareController.
        $isSocio = auth()->check() && \App\Models\Customer::query()
            ->where('user_id', auth()->id())
            ->where('reseller_status', '!=', 'none')
            ->exists();
        $shareUrl = request()->getSchemeAndHttpHost().'/'.$game->slug.'/'.$product->slug
            .(auth()->check() && ! $isSocio ? '?ref='.auth()->user()->referral_code : '');
        $thumbs = collect();
        if ($product->image_path) {
            $thumbs->push(['path' => $product->image_path, 'label' => 'Produk']);
        }
        foreach ($product->variants as $v) {
            if ($v->image_path && $v->image_path !== $product->image_path) {
                $thumbs->push(['path' => $v->image_path, 'label' => $v->name]);
            }
        }
        $flagTag = $product->tags->first();
        $flagClass = $flagTag ? match ($flagTag->slug) {
            'presale' => 'is-presale',
            'new' => 'is-new',
            'limited' => 'is-limited',
            'last-stock' => 'is-last-stock',
            default => ''
        } : '';
        $coins = $pricing['coins'] ?? intdiv((int) $pricing['final_price_bersih'], 100);

        if (($seo['title'] ?? null) === config('app.name', 'MERCATORIA')) {
            $productUrl = url('/'.$game->slug.'/'.$product->slug);
            $seo = array_merge($seo ?? [], [
                'title'       => $product->name.' — MERCATORIA',
                'description' => 'Beli '.$product->name.' ('.$game->name.') di MERCATORIA. Harga '.format_rp($pricing['final_price_bersih']).', sudah termasuk ongkir CN-ID & bea.',
                'url'         => $productUrl,
                'canonical'   => $productUrl,
                'image'       => $mainPath ? url(Storage::url($mainPath)) : '',
            ]);
        }
    @endphp

    <div class="pp-wrap">
        @if (session('error'))
            <div style="margin:0 0 16px;padding:12px 16px;border:1px solid rgba(158,43,37,.4);background:#fff;font-size:14px;line-height:21px;color:#9E2B25;">{{ session('error') }}</div>
        @endif

        {{-- Banner sisa kuota: 'grace' ikut dibatasi (VIEW_LIMITED) dan angka
             sisa dihitung dengan clamp 0, supaya tidak pernah tampil negatif. --}}
        @if (in_array($userState ?? '', ['crush', 'ex', 'ons', 'grace']) && isset($kuotaViewTotal))
            <div style="width:min(1300px, calc(100vw - 48px));margin:16px auto 0;padding:10px 16px;border:1px solid #fcd34d;background:#fffbeb;font-size:13px;color:#78350f;">
                Kuota jelajah katalog kamu tersisa {{ max(0, (int) $kuotaViewTotal - (int) ($kuotaViewUsed ?? 0)) }} dari {{ $kuotaViewTotal }} kunjungan produk.
            </div>
        @endif

        <div class="pp-box">

            <div class="pp-top">

                {{-- KIRI: Gallery --}}
                <div>
                    <div class="pp-gallery" id="pp-gallery">
                        @if ($flagTag)
                            <span class="pp-flag {{ $flagClass }}">{{ $flagTag->name }}</span>
                        @endif
                        @if ($mainExists)
                            <img id="product-main-img" class="pp-img"
                                 src="{{ \App\Services\Image\ImageOptimizerService::fullUrl($mainPath) }}"
                                 data-full="{{ \App\Services\Image\ImageOptimizerService::fullUrl($mainPath) }}"
                                 alt="{{ $product->name }}"
                                 onclick="document.getElementById('product-lightbox').showModal()">
                            <div class="pp-zoom-lens">
                                <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/></svg>
                            </div>
                        @else
                            <img id="product-main-img" class="pp-img" src="{{ $mainImageUrl }}" alt="Foto produk belum tersedia: {{ $product->name }}" style="object-fit:contain;background:#eff1f3">
                        @endif
                    </div>

                    @if ($thumbs->count() > 1)
                        <div class="pp-thumbs">
                            @foreach ($thumbs as $thumb)
                                <button type="button" class="{{ $mainPath === $thumb['path'] ? 'is-on' : '' }}" title="{{ $thumb['label'] }}"
                                        data-full="{{ \App\Services\Image\ImageOptimizerService::fullUrl($thumb['path']) }}"
                                        onclick="var u=this.dataset.full;var m=document.getElementById('product-main-img');if(m){m.src=u;m.dataset.full=u;}var l=document.getElementById('lightbox-img');if(l){l.src=u;}">
                                    <x-product-image :path="$thumb['path']" :alt="$thumb['label']" />
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- Lightbox --}}
                    @if ($mainExists)
                        <dialog id="product-lightbox" class="m-0 h-full w-full max-h-none max-w-none bg-transparent p-0">
                            <div class="fixed inset-0 flex items-center justify-center bg-black/85 p-4"
                                 onclick="if(event.target===this)this.closest('dialog').close()">
                                <div class="pp-lightbox-hint">Klik ✕ atau di area gelap untuk menutup</div>
                                <button type="button" class="pp-lightbox-close"
                                        onclick="document.getElementById('product-lightbox').close()"
                                        aria-label="Tutup">
                                    ✕
                                </button>
                                <img id="lightbox-img" src="{{ Storage::url($mainPath) }}"
                                     alt="{{ $product->name }}" class="max-h-full max-w-full object-contain">
                            </div>
                        </dialog>
                    @endif
                </div>

                {{-- KANAN: Info --}}
                <div>
                    <nav class="pp-crumb pp-crumb--mobile-hide">
                        <a href="/">Beranda</a> / <a href="/{{ $game->slug }}">{{ $game->name }}</a> / {{ $product->name }}
                    </nav>

                    <h1 class="pp-title">{{ $product->name }}</h1>

                    <p class="pp-price" id="pp-price">
                        @if ($tanpaHargaVarian ?? false)
                            <span style="color:#9E9E9E;">Harga menyusul</span>
                        @elseif (($variant?->hasActiveDiscount() ?? false) || $product->hasActiveDiscount())
                            <s>{{ format_rp($pricing['base_price_bersih']) }}</s>
                        @endif
                        {{-- Produk variable tanpa varian dipilih: harga awal = harga termurah,
                             atau range bila harga antar varian berbeda. Prefix dihapus JS
                             begitu varian dipilih supaya tidak misleading. --}}
                        {{-- Produk variable tanpa varian dipilih: harga awal = harga termurah,
                             atau range bila harga antar varian berbeda. Prefix dihapus JS
                             begitu varian dipilih supaya tidak misleading. --}}
                        @unless ($tanpaHargaVarian ?? false)
                        @if ($product->isVariable() && ! $variant && $product->variants->isNotEmpty())
                            <span class="pp-price-from">Mulai dari</span>
                            @if ($priceRange)
                                {{ format_rp($priceRange[0]) }}
                                <span class="pp-price-to">– {{ format_rp($priceRange[1]) }}</span>
                            @else
                                {{ format_rp($pricing['final_price_bersih']) }}
                            @endif
                        @else
                            {{ format_rp($pricing['final_price_bersih']) }}
                        @endif
                        @endunless
                    </p>

                    @if ($coins > 0)
                        <p class="pp-coins">Dapatkan <b id="pp-coins-b">{{ number_format($coins, 0, ',', '.') }}</b> Koin dari produk ini.</p>
                    @endif

                    <div class="pp-meta">
                        <div class="pp-meta-item">
                            <span class="pp-meta-label">SKU:</span> <span id="pp-sku">{{ $variant?->sku ?? $product->sku }}</span>
                        </div>
                        <div class="pp-meta-item">
                            <span class="pp-meta-label">Game:</span> <a href="/{{ $game->slug }}">{{ $game->name }}</a>
                        </div>
                        @if ($product->tags->isNotEmpty())
                            <div class="pp-meta-item">
                                <span class="pp-meta-label">Tag:</span>
                                @foreach ($product->tags as $tag)
                                    <a href="{{ route('catalog.all', ['tag' => $tag->slug]) }}">{{ $tag->name }}</a>{{ $loop->last ? '' : ', ' }}
                                @endforeach
                            </div>
                        @endif
                        @if ($product->developer)
                            <div class="pp-meta-item">
                                <span class="pp-meta-label">Developer:</span> <a href="{{ route('catalog.developer', $product->developer) }}">{{ $product->developer->name }}</a>
                            </div>
                        @endif
                    </div>

                    <hr class="pp-hr">

                    @if ($product->is_split_box && $product->splitBox && ! $isSocio)
                        <div style="margin-top:4px"><livewire:split-box-picker :product="$product" /></div>
                    @elseif ($product->isVariable() && $product->attributes->isNotEmpty())
                        @php
                            // Nilai dianggap habis bila TIDAK ADA varian tersedia yang memuatnya (keputusan desain).
                            $buyableValueIds = $product->variants
                                ->filter(fn ($v) => $v->availability === 'tersedia')
                                ->flatMap(fn ($v) => $v->attributeValues->pluck('id'));
                        @endphp
                        <div class="pp-attrs" style="margin-top:16px;">
                            @foreach ($product->attributes as $attr)
                                <div class="pp-attr">
                                    <p class="pp-attr-label">{{ $attr->name }}</p>
                                    <div class="pp-chips">
                                        @foreach ($attr->values as $val)
                                            @php
                                                $isSelected = $variant && $variant->attributeValues->contains('id', $val->id);
                                                $isOut = $buyableValueIds->doesntContain($val->id);
                                                $modifierLabel = $val->modifier > 0 ? ' +'.$val->modifier : '';
                                            @endphp
                                            <button type="button"
                                                    class="pp-chip {{ $isSelected ? 'is-on' : '' }} {{ $isOut ? 'is-out' : '' }}"
                                                    data-attr="{{ $attr->id }}"
                                                    data-value="{{ $val->id }}"
                                                    data-modifier="{{ $val->modifier }}"
                                                    @if ($isOut) title="Stok varian ini habis" @endif>
                                                {{ $val->value }}{{ $modifierLabel }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if (! $buyable)
                        <p class="pp-soldout">Stok Habis</p>
                    @endif

                    @unless ($product->is_split_box && $product->splitBox && ! $isSocio)
                        @php
                            // Keputusan desain: keadaan awal tombol mengikuti stok —
                            // belum pilih varian → “Pilih Varian”; varian awal habis → “Stok Habis”.
                            $needPick = $product->isVariable() && $product->attributes->isNotEmpty() && $variant === null;
                            $defaultKosong = $variant !== null && $variant->availability !== 'tersedia';
                        @endphp
                        <form method="POST" action="{{ route('cart.store') }}" class="pp-buy" id="pp-cart-form"
                              data-buyable="{{ $buyable ? '1' : '0' }}"
                              data-stock="{{ ($buyable && ! $needPick && ! $defaultKosong) ? '1' : '0' }}">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <input type="hidden" name="variant_id" id="selected-variant-id" value="{{ $variant?->id }}">
                            <div class="pp-buy-row">
                                <div class="pp-qty">
                                    <button type="button" data-qty="-1" aria-label="Kurangi">-</button>
                                    <input type="number" name="qty" id="qty" value="1" min="1" max="999">
                                    <button type="button" data-qty="1" aria-label="Tambah">+</button>
                                </div>
                                @if ($needPick || $defaultKosong)
                                    <x-button type="submit" class="pp-add" id="pp-add-btn" disabled>
                                        {{ $defaultKosong ? 'Stok Habis' : 'Pilih Varian' }}
                                    </x-button>
                                @else
                                    <x-button type="submit" class="pp-add" id="pp-add-btn">Tambah ke Keranjang</x-button>
                                @endif
                            </div>
                            <div class="pp-tnc">
                                <i class="bi bi-info-circle-fill"></i>
                                <span>Bacalah <a href="{{ url('/faq') }}" target="_blank">Syarat dan Ketentuan Pembelian</a> sebelum memesan.</span>
                            </div>
                        </form>
                        <p id="pp-combo-msg" class="text-sm mt-2" style="display:{{ $needPick ? 'block' : 'none' }};color:#9E2B25;">{{ $needPick ? 'Pilih varian terlebih dahulu untuk menambahkan ke keranjang.' : 'Kombinasi tidak tersedia' }}</p>
                    @endunless

                    <hr class="pp-hr is-2">

                    @if (! $isSocio)
                    <div class="pp-share">
                        <p class="pp-share-title">Bagikan Produk Ini</p>
                        @auth
                            <p class="pp-share-note">Bagikan &amp; dapatkan <strong>+5 koin</strong> per IP Indonesia unik saat link dibuka.</p>
                        @else
                            <p class="pp-share-note">
                                <a href="{{ route('login') }}">Masuk</a> untuk membagikan link referral dan mendapat koin.
                            </p>
                        @endauth
                        <div class="pp-share-btns">
                            <button type="button" data-copy="{{ $shareUrl }}" class="pp-sbtn" title="Salin link" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'copy' })">
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><path d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1h1a1 1 0 0 1 1 1V14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1h1z"/><path d="M9.5 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5zm-3-1A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0z"/></svg>
                                <span data-label>Salin Link</span>
                            </button>
                            <a href="https://wa.me/?text={{ urlencode($product->name . ' — ' . $shareUrl) }}" target="_blank" rel="noopener" class="pp-sbtn" title="WhatsApp" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'whatsapp' })">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                WhatsApp
                            </a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener" class="pp-sbtn" title="Facebook" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'facebook' })">
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor"><path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"/></svg>
                                Facebook
                            </a>
                            <a href="https://twitter.com/intent/tweet?url={{ urlencode($shareUrl) }}&text={{ urlencode($product->name) }}" target="_blank" rel="noopener" class="pp-sbtn" title="X / Twitter" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'x' })">
                                <svg width="13" height="13" viewBox="0 0 16 16" fill="currentColor"><path d="M12.6.75h2.454l-5.36 6.142L16 15.25h-4.937l-3.867-5.07-4.425 5.07H.316l5.733-6.57L0 .75h5.063l3.495 4.633L12.601.75Zm-.86 13.028h1.36L4.323 2.145H2.865z"/></svg>
                                X
                            </a>
                            <a href="https://www.threads.net/intent/post?text={{ urlencode($product->name . ' — ' . $shareUrl) }}" target="_blank" rel="noopener" class="pp-sbtn" title="Threads" onclick="window.mtGa4 && mtGa4('share_product', { product: @js($product->slug), channel: 'threads' })">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.59 12c.025 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.96-.065-1.18.408-2.265 1.33-3.064.88-.76 2.119-1.207 3.583-1.291a13.6 13.6 0 0 1 3.02.142c-.126-.742-.375-1.332-.743-1.757-.51-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32L7.734 7.847c.98-1.454 2.568-2.256 4.478-2.256h.044c3.194.02 5.097 1.975 5.287 5.388.108.046.216.094.321.142 1.49.7 2.58 1.761 3.154 3.07.797 1.82.871 4.79-1.548 7.158-1.85 1.81-4.094 2.628-7.277 2.65Zm1.003-11.69c-.242 0-.487.007-.739.021-1.836.093-2.98.947-2.916 2.143.067 1.256 1.452 1.839 2.784 1.791 1.224-.045 2.818-.553 3.086-3.71a10.5 10.5 0 0 0-2.215-.245z"/></svg>
                                Threads
                            </a>
                        </div>
                    </div>
                    @endif

                    <div class="pp-pay">
                        <b>Jaminan Pembayaran Aman</b>
                        <div class="pp-pay-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg"
                                 alt="Bank BCA" loading="lazy">
                        </div>
                        <div class="pp-pay-logo">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/e/e0/QRIS_Logo.svg"
                                 alt="QRIS" loading="lazy">
                        </div>
                        <div class="pp-pay-logo">
                            <img src="https://shopeepay.com/static/media/shopeePayLogo.e0c80b4be312ff7fc6bd1220fd56142d.svg"
                                 alt="ShopeePay" loading="lazy">
                        </div>
                    </div>

                    {{-- Trust badges — kotak sejajar, border tipis seperti Jaminan Pembayaran --}}
                    <div class="pp-trust">
                        <span class="pp-trust-item">
                            <i class="bi bi-patch-check-fill" style="color:#26222F;"></i>
                            <span>Berlisensi Resmi</span>
                        </span>
                        <span class="pp-trust-item">
                            <i class="bi bi-truck" style="color:#26222F;"></i>
                            <span>Tracking Transparan</span>
                        </span>
                        <span class="pp-trust-item">
                            <i class="bi bi-lock-fill" style="color:#26222F;"></i>
                            <span>Privasi Terlindungi</span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="pp-tabs"><span class="pp-tab">Deskripsi</span></div>

            @if ($product->description_image_path)
                {{-- Foto deskripsi bisa hilang dari disk (produk hasil impor lama).
                     Komponen ini mengecek file dulu, jadi yang tampil placeholder —
                     bukan ikon gambar rusak. --}}
                <x-product-image :path="$product->description_image_path" size="compressed"
                    class="pp-desc" loading="lazy" :alt="'Deskripsi '.$product->name" />
            @endif

            @if ($related->isNotEmpty())
                <h2 class="pp-rel-h">Produk Terkait</h2>
                <div class="pp-rel">
                    @foreach ($related as $relatedProduct)
                        <x-product-card :product="$relatedProduct" :shipping="$shipping" />
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="pp-modal-overlay" id="pp-cart-modal">
        <div class="pp-modal">
            <div class="pp-modal-icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </div>
            <h3>Berhasil Ditambahkan!</h3>
            <p>Produk sudah masuk ke keranjang belanja kamu.</p>

            <div class="pp-modal-product">
                <x-product-image :path="$mainPath" :alt="$product->name" />
                <div class="pp-modal-pinfo">
                    <div class="pp-modal-pname">{{ $product->name }}</div>
                    <div class="pp-modal-pprice" id="pp-modal-price">{{ format_rp($pricing['final_price_bersih']) }}</div>
                </div>
                <div class="pp-modal-pqty" id="pp-modal-qty">×1</div>
            </div>

            <div class="pp-modal-btns">
                <button type="button" class="pp-btn-continue" id="pp-modal-close">Lanjut Belanja</button>
                <a href="{{ route('cart.index') }}" class="pp-btn-cart">Lihat Keranjang</a>
            </div>
        </div>
    </div>

    {{-- Modal pesan beli: pengganti alert() browser — keputusan desain --}}
    <div class="pp-modal-overlay" id="pp-error-modal">
        <div class="pp-modal">
            <div class="pp-modal-icon pp-modal-icon--error">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="15" y1="9" x2="9" y2="15"/>
                    <line x1="9" y1="9" x2="15" y2="15"/>
                </svg>
            </div>
            <h3>Belum Bisa Dipesan</h3>
            <p id="pp-error-msg"></p>
            <div class="pp-modal-btns">
                <button type="button" class="pp-btn-continue" id="pp-error-close">Tutup</button>
            </div>
        </div>
    </div>

    @if (\Illuminate\Support\Facades\Route::has('protected-images.show'))
        @vite('resources/js/image-protection.js')
    @endif

    <script>
        (function () {
            var qty = document.getElementById('qty');

            document.querySelectorAll('[data-qty]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!qty) return;
                    var n = (parseInt(qty.value, 10) || 1) + parseInt(btn.getAttribute('data-qty'), 10);
                    qty.value = Math.min(999, Math.max(1, n));
                });
            });

            document.querySelectorAll('[data-copy]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!(navigator.clipboard && navigator.clipboard.writeText)) return;
                    navigator.clipboard.writeText(btn.getAttribute('data-copy'));
                    var l = btn.querySelector('[data-label]');
                    if (!l) return;
                    l.textContent = 'Tersalin!';
                    setTimeout(function () { l.textContent = 'Salin Link'; }, 2000);
                });
            });

            var gallery = document.getElementById('pp-gallery');
            var mainImg = document.getElementById('product-main-img');
            if (gallery && mainImg) {
                gallery.addEventListener('mousemove', function (e) {
                    var rect = gallery.getBoundingClientRect();
                    var x = ((e.clientX - rect.left) / rect.width * 100);
                    var y = ((e.clientY - rect.top) / rect.height * 100);
                    mainImg.style.transformOrigin = x + '% ' + y + '%';
                });
                gallery.addEventListener('mouseleave', function () {
                    mainImg.style.transformOrigin = 'center center';
                });
            }

            // Attribute selection
            var attrButtons = document.querySelectorAll('[data-attr]');
            if (attrButtons.length) {
                var variants = @json($variantOptions);
 
                var selected = {};
 
                attrButtons.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var attrId = btn.getAttribute('data-attr');
                        var valueId = parseInt(btn.getAttribute('data-value'), 10);
 
                        document.querySelectorAll('[data-attr="' + attrId + '"]').forEach(function (b) {
                            b.classList.remove('is-on');
                        });
                        btn.classList.add('is-on');
                        selected[attrId] = valueId;
 
                        var selectedIds = Object.values(selected);
                        var match = variants.find(function (v) {
                            return selectedIds.length === v.values.length &&
                                   selectedIds.every(function (id) { return v.values.indexOf(id) !== -1; });
                        });
 
                        var hidden = document.getElementById('selected-variant-id');
                        var skuEl = document.getElementById('pp-sku');
                        var addBtn = document.getElementById('pp-add-btn');
                        var comboMsg = document.getElementById('pp-combo-msg');

                        if (match && hidden) {
                            hidden.value = match.id;
                            if (skuEl) skuEl.textContent = match.sku;

                            var priceEl = document.getElementById('pp-price');
                            if (priceEl) {
                                var fromEl = priceEl.querySelector('.pp-price-from');
                                if (fromEl) fromEl.remove();
                                priceEl.innerHTML = match.has_discount
                                    ? '<s>' + match.base_price + '</s> ' + match.final_price
                                    : match.final_price;
                            }

                            // Koin ikut harga varian yang dipilih (1% harga final).
                            var coinsEl = document.querySelector('#pp-coins-b, .pp-coins b');
                            if (coinsEl && match.coins) coinsEl.textContent = match.coins;

                            var modalPrice = document.getElementById('pp-modal-price');
                            if (modalPrice) modalPrice.textContent = match.final_price;

                            // Varian kosong: tombol mati di tempat + label jelas — tanpa popup browser
                            // (keputusan desain).
                            var kosong = match.availability !== 'tersedia';
                            if (tncForm) tncForm.dataset.stock = kosong ? '0' : '1';
                            if (addBtn) {
                                addBtn.disabled = kosong;
                                addBtn.textContent = kosong ? 'Stok Habis' : ctaLabel;
                            }

                            if (match.image) {
                                var mainImgEl = document.getElementById('product-main-img');
                                if (mainImgEl) {
                                    mainImgEl.src = match.image;
                                    mainImgEl.dataset.full = match.image;
                                }
                                var lightboxImg = document.getElementById('lightbox-img');
                                if (lightboxImg) lightboxImg.src = match.image;
                            }

                            if (comboMsg) comboMsg.style.display = 'none';
                        } else {
                            // Kombinasi tidak ada / belum semua atribut dipilih.
                            if (hidden) hidden.value = '';
                            if (tncForm) tncForm.dataset.stock = '0';
                            if (addBtn) {
                                addBtn.disabled = true;
                                addBtn.textContent = 'Pilih Varian';
                            }
                            if (comboMsg) {
                                comboMsg.textContent = 'Pilih varian terlebih dahulu untuk menambahkan ke keranjang.';
                                comboMsg.style.display = '';
                            }
                        }
                    });
                });
            }

            // Keputusan desain: tidak ada lagi alert() browser — semua pesan
            // pembelian tampil sebagai modal aplikasi; tombol mengikuti keadaan varian.
            var tncForm = document.getElementById('pp-cart-form');
            var addBtn = document.getElementById('pp-add-btn');
            var ctaLabel = 'Tambah ke Keranjang';
            var errorModal = document.getElementById('pp-error-modal');

            function showBuyError(pesan) {
                var msg = document.getElementById('pp-error-msg');
                if (msg) msg.textContent = pesan;
                if (!errorModal) { return; }
                errorModal.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            }

            function closeBuyError() {
                if (!errorModal) return;
                errorModal.classList.remove('is-open');
                document.body.style.overflow = '';
            }

            var errorClose = document.getElementById('pp-error-close');
            if (errorClose) errorClose.addEventListener('click', closeBuyError);
            if (errorModal) {
                errorModal.addEventListener('click', function (e) {
                    if (e.target === errorModal) closeBuyError();
                });
            }

            if (tncForm) {
                tncForm.addEventListener('submit', function (e) {
                    var pesan = null;

                    if (tncForm.dataset.buyable !== '1') {
                        pesan = 'Stok produk ini sedang habis.';
                    } else if (tncForm.dataset.stock !== '1') {
                        pesan = 'Kombinasi varian tidak tersedia.';
                    }

                    if (!pesan) return;

                    e.preventDefault();
                    e.stopImmediatePropagation();
                    showBuyError(pesan);
                }, true);
            }
            var cartForm = document.getElementById('pp-cart-form');
            var modal = document.getElementById('pp-cart-modal');
            var modalClose = document.getElementById('pp-modal-close');
            var modalQty = document.getElementById('pp-modal-qty');

            if (cartForm && modal) {
                cartForm.addEventListener('submit', function (e) {
                    e.preventDefault();

                    var btn = document.getElementById('pp-add-btn');
                    var originalText = btn.textContent;
                    btn.textContent = 'Menambahkan...';
                    btn.disabled = true;

                    var formData = new FormData(cartForm);

                    fetch(cartForm.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(function (res) {
                        if (res.status === 401) { window.location.href = '{{ route('login') }}'; return null; }
                        if (res.ok) return res.json();

                        // 422 validasi (mis. varian belum dipilih): pesan inline di halaman,
                        // jangan reload tanpa pesan — tanpa popup browser.
                        return res.json().then(function (err) {
                            var first = err && err.errors ? Object.values(err.errors)[0] : null;
                            showBuyError((first && first[0]) || (err && err.message) || 'Gagal menambahkan ke keranjang.');
                            return null;
                        });
                    })
                    .then(function (data) {
                        if (!data) return;

                        document.querySelectorAll('[data-cart-total]').forEach(function (el) {
                            el.textContent = data.total_formatted;
                            el.style.display = '';
                        });
                        document.querySelectorAll('[data-cart-count]').forEach(function (el) {
                            el.textContent = data.count;
                            el.style.display = '';
                        });

                        if (modalQty) {
                            modalQty.textContent = '×' + (parseInt(qty.value, 10) || 1);
                        }
                        modal.classList.add('is-open');
                        document.body.style.overflow = 'hidden';
                    })
                    .catch(function () {
                        cartForm.submit();
                    })
                    .finally(function () {
                        btn.textContent = originalText;
                        btn.disabled = false;
                    });
                });

                function closeModal() {
                    modal.classList.remove('is-open');
                    document.body.style.overflow = '';
                }

                if (modalClose) {
                    modalClose.addEventListener('click', closeModal);
                }

                modal.addEventListener('click', function (e) {
                    if (e.target === modal) closeModal();
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                        closeModal();
                    }
                });
            }
        })();
    </script>
@endsection