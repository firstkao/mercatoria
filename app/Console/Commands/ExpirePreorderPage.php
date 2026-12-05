<?php

namespace App\Console\Commands;

use App\Models\PreorderPage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ExpirePreorderPage extends Command
{
    /**
     * Umpan pemilik 5 Des: pre-order satu halaman berisi BANYAK blok banner;
     * tiap blok punya periode sendiri. Blok yang lewat end dihapus dari konten,
     * foto-fotonya ikut terhapus KECUALI masih dipakai blok lain. Sisa file di
     * direktori preorder/ yang tak dirujuk konten mana pun juga disapu —
     * tidak ada orphan.
     */
    protected $signature = 'preorder:expire';

    protected $description = 'Hapus blok banner preorder yang lewat tanggal selesai beserta fotonya (anti orphan)';

    public function handle(): int
    {
        $page = PreorderPage::query()->first();

        if (! $page || $page->content === null) {
            return self::SUCCESS;
        }

        $before = $page->referencedFiles();
        $kept = array_values(array_filter(
            $page->blocks(),
            fn ($b) => $page->statusOf($b) !== 'ended'
        ));

        if (count($kept) === count($page->blocks())) {
            return self::SUCCESS; // belum ada blok yang lewat end
        }

        $removed = count($page->blocks()) - count($kept);

        if ($kept === []) {
            // Tidak ada blok tersisa: konten dikosongkan; halaman 404 di publik.
            $page->forceFill(['content' => null, 'status' => 'draft'])->save();
        } else {
            $page->forceFill(['content' => (string) json_encode(['v' => 4, 'blocks' => $kept], JSON_UNESCAPED_SLASHES)])->save();
        }

        // Sapu file: tak dirujuk konten tersisa (atau konten kosong) = hapus.
        $referenced = $page->fresh()->referencedFiles();
        $disk = Storage::disk('local');
        $deleted = 0;
        foreach ($disk->files('preorder') as $file) {
            if (! in_array($file, $referenced, true)) {
                $disk->delete($file);
                $deleted++;
            }
        }

        $this->info("Preorder {$page->slug}: {$removed} blok lewat end dihapus, {$deleted} file dibersihkan.");

        return self::SUCCESS;
    }
}
