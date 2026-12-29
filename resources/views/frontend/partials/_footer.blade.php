<footer id="footer" class="bg-[#1E1E2D] text-white">
    <style>
        /* Di mobile, footer disembunyikan — info & sosmed sudah ada di burger sheet. */
        @media (max-width: 1023px) {
            #footer { display: none; }
        }
        /* Chevron accordion footer: tertutup tunjuk bawah, terbuka tunjuk atas (mobile/tab saja). */
        @media (max-width: 1023px) {
            #footer details .f-chev { rotate: 180deg; transition: rotate .2s; }
            #footer details[open] .f-chev { rotate: 0deg; }

            /* Tautan footer tingginya cuma 14-21px karena mewarisi leading teks
               12px. Di ponsel itu jauh di bawah ambang 44px dan tautannya
               berdempet vertikal, jadi mudah salah tap ke game di baris sebelah.
               Tinggi dinaikkan tanpa menggeser teks: padding kiri dikompensasi
               margin negatif supaya kolomnya tetap rata dengan judul di atasnya. */
            #footer details ul a {
                display: flex;
                align-items: center;
                min-height: 44px;
                padding: 0 8px;
                margin: 0 -8px;
            }
            /* Daftar produk: tautan judul berada di samping thumbnail 48px, jadi
               tanpa aturan ini judulnya tetap cuma 21px. Jangan diberi padding
               negatif — teksnya harus rata dengan harga di bawahnya. */
            #footer details ul li.flex a { min-height: 44px; padding: 0; margin: 0; }
            #footer details ul.mt-3\.5 > li { margin-bottom: 2px; }
        }
    </style>
    <div class="mx-auto max-w-[1300px] px-4 py-10 sm:px-8 lg:py-14">
        <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">
            <div class="flex flex-col items-center">
                <a href="{{ route('home') }}" class="inline-flex flex-col items-center no-underline">
                    <img src="{{ asset('logo.png') }}" alt="Mercatoria" class="h-12 w-auto lg:h-14" width="1608" height="494">
                </a>
                {{-- Ikon sosmed & tombol marketplace: hanya dirender bila setting-nya
                     berisi URL sungguhan (default "#" = tautan mati). --}}
                @php
                    $socialIcons = array_filter([
                        'url_instagram' => ['instagram', 'Instagram'],
                        'url_facebook' => ['facebook', 'Facebook'],
                        'url_x' => ['twitter-x', 'X'],
                        'url_threads' => ['threads', 'Threads'],
                    ], fn ($key) => social_link($key) !== null, ARRAY_FILTER_USE_KEY);
                    $marketplaces = array_filter([
                        'url_toco' => 'TOCO',
                        'url_shopee' => 'SHOPEE',
                    ], fn ($key) => social_link($key) !== null, ARRAY_FILTER_USE_KEY);
                @endphp
                @if ($socialIcons || wa_link())
                    <div class="mt-6 flex items-center justify-center gap-4">
                        {{-- Nudge a11y (audit rond 4): hit area ≥24px — ikon 18px + padding 3px. --}}
                        @foreach ($socialIcons as $key => [$icon, $label])
                            <a href="{{ social_link($key) }}" target="_blank" rel="noopener" style="padding:3px" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]" aria-label="{{ $label }}"><x-dynamic-component :component="'icons.'.$icon" width="18" height="18" /></a>
                        @endforeach
                        @if ($waIcon = wa_link())
                            <a href="{{ $waIcon }}" target="_blank" rel="noopener" style="padding:3px" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]" aria-label="WhatsApp"><x-icons.whatsapp width="18" height="18" /></a>
                        @endif
                    </div>
                @endif
                @if ($marketplaces)
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        @foreach ($marketplaces as $key => $label)
                            <a href="{{ social_link($key) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-[20px] border border-white/25 px-4 py-1.5 text-[11px] font-bold text-white transition-colors hover:border-white/50">{{ $label }} <x-icons.arrow-right width="12" height="12" /></a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Footer Game --}}
            <details class="group border-b border-white/10 lg:border-0" open>
                <summary class="flex cursor-pointer list-none items-center justify-between py-3 text-[14px] font-bold text-white marker:hidden lg:pointer-events-none lg:cursor-default lg:py-0">
                    Game
                    <span class="f-chev text-[#B0B3C5] lg:hidden"><x-icons.chevron-up width="14" height="14" /></span>
                </summary>
                <ul class="mt-3.5 text-[12px] leading-[1.8]">
                    @forelse (($footerGames ?? collect()) as $game)
                        <li><a href="{{ route('catalog.game', $game->slug) }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">{{ $game->name }}</a></li>
                    @empty
                        <li class="text-[#9A9AA8]">Belum ada game</li>
                    @endforelse
                </ul>
            </details>

            <div class="space-y-3 lg:space-y-8">
                {{-- Footer Developer --}}
                <details class="group border-b border-white/10 lg:border-0" open>
                    <summary class="flex cursor-pointer list-none items-center justify-between py-3 text-[14px] font-bold text-white marker:hidden lg:pointer-events-none lg:cursor-default lg:py-0">
                        Developer
                        <span class="f-chev text-[#B0B3C5] lg:hidden"><x-icons.chevron-up width="14" height="14" /></span>
                    </summary>
                    <ul class="mt-3.5 text-[12px] leading-[1.8]">
                        @forelse (($footerDevelopers ?? collect()) as $dev)
                            <li><a href="{{ route('catalog.developer', $dev->slug) }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">{{ $dev->name }}</a></li>
                        @empty
                            <li class="text-[#9A9AA8]">Belum ada developer</li>
                        @endforelse
                    </ul>
                </details>

                {{-- Footer Jelajahi --}}
                <details class="group border-b border-white/10 lg:border-0" open>
                    <summary class="flex cursor-pointer list-none items-center justify-between py-3 text-[14px] font-bold text-white marker:hidden lg:pointer-events-none lg:cursor-default lg:py-0">
                        Jelajahi
                        <span class="f-chev text-[#B0B3C5] lg:hidden"><x-icons.chevron-up width="14" height="14" /></span>
                    </summary>
                    <ul class="mt-3.5 text-[12px] leading-[1.8]">
                        @php
                            // Footer “Jelajahi” membaca daftar halaman dari CMS (Page::STATIC_SLUGS)
                            // biar otomatis ikut saat halaman ditambah/dinonaktifkan. Label pakai
                            // judul halaman (override khusus faq), halaman tanpa row CMS
                            // (blacklist — masih “Menyusul”) tetap tampil dengan label tetap.
                            $footerPageTitles = \App\Models\Page::whereIn('slug', \App\Models\Page::STATIC_SLUGS)
                                ->where('status', 'publish')
                                ->pluck('title', 'slug');
                            $footerLabelFallback = ['blacklist' => 'Blacklist'];
                            $footerLinks = collect(\App\Models\Page::STATIC_SLUGS)
                                ->map(function (string $slug) use ($footerPageTitles, $footerLabelFallback) {
                                    $label = $footerPageTitles[$slug] ?? $footerLabelFallback[$slug] ?? null;
                                    if (! $label) {
                                        return null; // draft/non-publish: sembunyikan dari footer
                                    }

                                    return ['label' => $slug === 'faq' ? 'Tanya Jawab Umum' : $label, 'href' => route('page.'.$slug)];
                                })
                                ->filter()
                                // PRD §52 v4.20: Sócio cukup di header (navbar + menu mobile);
                                // tidak diulang di kolom Jelajahi footer.
                                ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
                                ->values();
                        @endphp
                        @foreach ($footerLinks as $link)
                            <li><a href="{{ $link['href'] }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">{{ $link['label'] }}</a></li>
                        @endforeach
                    </ul>
                </details>
            </div>

            {{-- Footer Produk Terpopuler --}}
            <details class="group border-b border-white/10 lg:border-0" open>
                <summary class="flex cursor-pointer list-none items-center justify-between py-3 text-[14px] font-bold text-white marker:hidden lg:pointer-events-none lg:cursor-default lg:py-0">
                    Produk Terpopuler
                    <span class="f-chev text-[#B0B3C5] lg:hidden"><x-icons.chevron-up width="14" height="14" /></span>
                </summary>
                <ul class="mt-3.5 space-y-2 text-[12px]">
                    @isset($footerTopProducts)
                        @foreach ($footerTopProducts as $product)
                            <li class="flex items-center gap-2.5 border-b border-white/10 pb-2">
                                <x-product-image :path="data_get($product, 'image_path')" alt=""
                                    class="h-12 w-12 shrink-0 rounded object-cover" />
                                <div class="min-w-0">
                                    <a href="{{ data_get($product, 'url') ?? '#' }}" class="block truncate text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">
                                        {{ data_get($product, 'name') }}
                                    </a>
                                    @if (data_get($product, 'price') !== null)
                                        <span class="text-white">{{ format_rp(data_get($product, 'price')) }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    @endisset
                </ul>
            </details>
        </div>
    </div>

    <div class="border-t border-white/[0.08]">
        <div class="mx-auto flex max-w-[1300px] flex-col items-center gap-2 px-4 py-4 text-[11px] text-[#9A9AA8] sm:flex-row sm:justify-between sm:gap-3 sm:px-8 sm:py-[18px]">
            <p>&copy; 2022 MERCATORIA</p>
            <p>Powered by MERCATORIA</p>
        </div>
    </div>

    <script>
        (function () {
            // Accordion footer: di desktop (lg) tetap terbuka permanen; di mobile/tab bisa dilipat.
            var mql = window.matchMedia('(min-width: 1024px)');
            var dds = document.querySelectorAll('#footer details');
            function apply() { dds.forEach(function (d) { d.open = mql.matches; }); }
            apply();
            if (mql.addEventListener) mql.addEventListener('change', apply); else mql.addListener(apply);
        })();
    </script>
</footer>
