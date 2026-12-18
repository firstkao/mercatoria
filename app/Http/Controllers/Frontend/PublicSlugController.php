<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Middleware\DetectBotCrawler;
use App\Models\Game;
use App\Models\Page;
use App\Models\PreorderPage;
use App\Services\Seo\Ga4EventService;
use App\Services\Seo\SeoMetaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSlugController extends Controller
{
    public function __construct(
        private SeoMetaService $seo,
        private CatalogController $catalog,
        private DetectBotCrawler $crawler,
    ) {}

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        // Gerbang halaman publik: katalog, game, dan halaman CMS wajib akun —
        // manusia tanpa login dipantulkan ke login; bot terverifikasi tetap boleh
        // membaca untuk SEO (PRD 7.2/8.8). Pengecualian: halaman preorder
        // (/preorder-baru dan slug preorder-* individual) boleh dibaca guest.
        $preorderPage = $slug === 'preorder-baru'
            ? null
            : PreorderPage::where('slug', $slug)->first();
        $isPublicPreorder = $slug === 'preorder-baru' || $preorderPage !== null;

        if (! $request->user() && ! $this->crawler->mayReadCatalog($request) && ! $isPublicPreorder) {
            app(Ga4EventService::class)->track('guest_redirected_to_login', [
                'url_path' => '/'.$slug,
            ]);

            return redirect()->guest(route('login'));
        }

        $page = Page::where('slug', $slug)->first();

        if ($page) {
            if ($page->status !== 'publish') {
                abort(404);
            }

            return view('frontend.page.show', [
                'page' => $page,
                'seo' => $this->seo->meta($page->title, $page->meta_description),
            ]);
        }

        // Halaman preorder publik: SEMUA entri banner (masing-masing entri
        // tersimpan sendiri di admin) yang terbit dan dalam masa preorder
        // ditampilkan jadi satu halaman, diurut dari tanggal berakhir terdekat.
        if ($slug === 'preorder-baru') {
            $rows = PreorderPage::query()->orderBy('id')->get();
            $blocks = [];
            $legacyRow = null;

            foreach ($rows as $row) {
                if ($row->status !== 'publish') {
                    continue;
                }

                $block = $row->block();
                if ($block !== null) {
                    if ($row->statusOf($block) === 'active') {
                        $blocks[] = $block;
                    }
                } elseif (is_string($row->content) && str_starts_with(trim($row->content), '<')) {
                    // Konten era GrapesJS (HTML): tidak bisa digabung — tampil
                    // sendiri selama belum ada blok banner modern.
                    $legacyRow = $row;
                }
            }

            if ($legacyRow !== null && $blocks === []) {
                return view('frontend.preorder.show', [
                    'title' => $legacyRow->title,
                    'blocks' => [],
                    'legacyHtml' => $legacyRow->content,
                    'seo' => $this->seo->meta($legacyRow->title, $legacyRow->meta_description),
                ]);
            }

            if ($blocks === []) {
                return view('coming-soon');
            }

            usort($blocks, fn ($a, $b) => ((string) ($a['end'] ?? '9999-12-31')) <=> ((string) ($b['end'] ?? '9999-12-31')));

            return view('frontend.preorder.show', [
                'title' => $rows->first()->title,
                'blocks' => $blocks,
                'legacyHtml' => null,
                'seo' => $this->seo->meta('Pre-order Baru', $rows->first()->meta_description),
            ]);
        }

        if ($preorderPage) {
            // Draft, atau blok lewat end = hilang dari publik.
            // Cron preorder:expire menghapus entri lewat end beserta fotonya.
            if (! $preorderPage->isLive()) {
                abort(404);
            }

            return view('frontend.preorder.show', [
                'title' => $preorderPage->title,
                'blocks' => $preorderPage->activeBlocks(),
                'legacyHtml' => is_string($preorderPage->content) && str_starts_with(trim($preorderPage->content), '<')
                    ? $preorderPage->content
                    : null,
                'seo' => $this->seo->meta($preorderPage->title, $preorderPage->meta_description),
            ]);
        }

        if (in_array($slug, ['tentang-kami', 'faq', 'cara-belanja', 'tnc', 'kebijakan-privasi', 'preorder-baru'], true)) {
            return view('coming-soon');
        }

        // Bot tanpa bukti DNS = manusia (PRD 8.8) — sudah tersaring di gerbang atas.
        $game = Game::where('slug', $slug)->firstOrFail();

        return $this->catalog->game($request, $game);
    }
}
