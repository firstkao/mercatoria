<?php

namespace App\Console\Commands;

use App\Services\Seo\SeoMetaService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Update public/sitemap.xml dari route dinamis (PRD 37.3)';

    public function handle(SeoMetaService $seo): int
    {
        $entries = $seo->sitemapUrls();
        $sitemap = Sitemap::create();

        foreach ($entries as $entry) {
            $url = Url::create(url($entry['path']));
            if (! empty($entry['lastmod'])) {
                $url->setLastModificationDate(Carbon::parse($entry['lastmod']));
            }
            $sitemap->add($url);
        }

        $sitemap->writeToFile(public_path('sitemap.xml'));

        $this->info('public/sitemap.xml diperbarui ('.count($entries).' URL).');

        return self::SUCCESS;
    }
}
