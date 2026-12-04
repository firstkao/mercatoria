<?php

namespace App\Console\Commands;

use App\Models\PreorderPage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ExpirePreorderPage extends Command
{
    /**
     * Halaman preorder tunggal lewat tanggal selesai: konten dikosongkan dan
     * SEMUA file di direktori preorder/ dihapus — tidak ada foto orphan
     * (umpan pemilik 4 Des: "kalo sudah end maka auto kehapus dr sistem").
     * Halaman juga sudah 404 di publik sejak lewat end (PublicSlugController).
     */
    protected $signature = 'preorder:expire';

    protected $description = 'Hapus konten & foto halaman preorder yang sudah lewat tanggal selesai (anti orphan)';

    public function handle(): int
    {
        $page = PreorderPage::query()->first();

        if (! $page || $page->content === null || ! $page->isExpired()) {
            return self::SUCCESS;
        }

        // Satu halaman tunggal = seluruh isi disk preorder/ milik preorder ini.
        // Wipe penuh menjamin foto yang di-upload tapi tidak terpakai pun terhapus.
        $disk = Storage::disk('local');
        $deleted = 0;
        foreach ($disk->files('preorder') as $file) {
            $disk->delete($file);
            $deleted++;
        }

        $page->forceFill(['content' => null, 'status' => 'draft'])->save();

        $this->info("Preorder {$page->slug} expired: {$deleted} file dihapus, konten dikosongkan.");

        return self::SUCCESS;
    }
}
