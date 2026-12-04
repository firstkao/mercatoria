<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Middleware\DetectBotCrawler;
use App\Models\Game;
use App\Models\Page;
use App\Models\PreorderPage;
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

        $preorderPage = PreorderPage::where('slug', $slug)->first();

        if ($preorderPage) {
            // Lewat tanggal selesai preorder = otomatis hilang dari publik (PRD owner:
            // end date memutus halaman, cron preorder:expire membersihkan file).
            if ($preorderPage->status !== 'publish' || $preorderPage->isExpired()) {
                abort(404);
            }

            return view('frontend.preorder.show', [
                'page' => $preorderPage,
                'seo' => $this->seo->meta($preorderPage->title, $preorderPage->meta_description),
            ]);
        }

        if (in_array($slug, ['tentang-kami', 'faq', 'cara-belanja', 'tnc', 'kebijakan-privasi', 'preorder-baru'], true)) {
            return view('coming-soon');
        }

        // Manusia wajib login; crawler tetap boleh membaca katalog untuk SEO.
        // Kebijakan satu pintu (PRD 8.8): crawler pencarian wajib terverifikasi
        // DNS — UA `Googlebot` palsu tidak boleh membaca halaman game anonim.
        if (! $request->user() && ! $this->crawler->mayReadCatalog($request)) {
            return redirect()->guest(route('login'));
        }

        $game = Game::where('slug', $slug)->firstOrFail();

        return $this->catalog->game($request, $game);
    }
}
