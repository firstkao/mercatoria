<footer id="footer" class="bg-[#1E1E2D] text-white">
    <style>
        /* Chevron accordion footer: tertutup tunjuk bawah, terbuka tunjuk atas (mobile/tab saja). */
        @media (max-width: 1023px) {
            #footer details .f-chev { rotate: 180deg; transition: rotate .2s; }
            #footer details[open] .f-chev { rotate: 0deg; }
        }
    </style>
    <div class="mx-auto max-w-[1300px] px-4 py-10 sm:px-8 lg:py-14">
        <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">
            <div class="flex flex-col items-center">
                <a href="{{ route('home') }}" class="inline-flex flex-col items-center no-underline">
                    <img src="{{ asset('logo.png') }}" alt="Mercatoria" class="h-12 w-auto lg:h-14" width="1608" height="494">
                </a>
                <div class="mt-6 flex items-center justify-center gap-4">
                    <a href="{{ setting('url_instagram', '#') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]" aria-label="Instagram"><x-icons.instagram width="18" height="18" /></a>
                    <a href="{{ setting('url_facebook', '#') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]" aria-label="Facebook"><x-icons.facebook width="18" height="18" /></a>
                    <a href="{{ setting('url_x', '#') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]" aria-label="X"><x-icons.twitter-x width="18" height="18" /></a>
                    <a href="{{ setting('url_threads', '#') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]" aria-label="Threads"><x-icons.threads width="18" height="18" /></a>
                    <a href="{{ setting('url_whatsapp', '#') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]" aria-label="WhatsApp"><x-icons.whatsapp width="18" height="18" /></a>
                </div>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ setting('url_toco', '#') }}" class="inline-flex items-center gap-1.5 rounded-[20px] border border-white/25 px-4 py-1.5 text-[11px] font-bold text-white transition-colors hover:border-white/50">TOCO <x-icons.arrow-right width="12" height="12" /></a>
                    <a href="{{ setting('url_shopee', '#') }}" class="inline-flex items-center gap-1.5 rounded-[20px] border border-white/25 px-4 py-1.5 text-[11px] font-bold text-white transition-colors hover:border-white/50">SHOPEE <x-icons.arrow-right width="12" height="12" /></a>
                </div>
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
                        <li class="text-[#757575]">Belum ada game</li>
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
                            <li class="text-[#757575]">Belum ada developer</li>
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
                        <li><a href="{{ route('page.blacklist') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">Blacklist</a></li>
                        <li><a href="{{ route('page.cara-belanja') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">Cara Belanja</a></li>
                        <li><a href="{{ route('page.kebijakan-privasi') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">Kebijakan Privasi</a></li>
                        <li><a href="{{ route('page.reseller') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">Reseller</a></li>
                        <li><a href="{{ route('page.faq') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">Tanya Jawab Umum</a></li>
                        <li><a href="{{ route('page.tentang-kami') }}" class="text-[#B0B3C5] transition-colors hover:text-[#4FC3F7]">Tentang Kami</a></li>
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
                                @if (data_get($product, 'image'))
                                    <img src="{{ data_get($product, 'image') }}" alt="" class="h-12 w-12 shrink-0 rounded object-cover">
                                @endif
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
        <div class="mx-auto flex max-w-[1300px] flex-col items-center gap-2 px-4 py-4 text-[11px] text-[#757575] sm:flex-row sm:justify-between sm:gap-3 sm:px-8 sm:py-[18px]">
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
