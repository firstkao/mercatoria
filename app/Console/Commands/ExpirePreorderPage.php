<?php

namespace App\Console\Commands;

use App\Models\PreorderPage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ExpirePreorderPage extends Command
{
    /**
     * Umpan pemilik 5 Des: tiap banner = entri sendiri dengan periode sendiri.
     * Entri yang lewat tanggal selesai dihapus dari sistem BESERTA fotonya —
     * kecuali fotonya masih dipakai entri lain. File di direktori preorder/
     * yang tak dirujuk entri mana pun (lupa di-upload ke konten) ikut disapu:
     * tidak ada orphan.
     */
    protected $signature = 'preorder:expire';

    protected $description = 'Hapus entri banner preorder yang lewat tanggal selesai beserta fotonya (anti orphan)';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $removedRows = 0;
        $removedFiles = 0;

        foreach (PreorderPage::query()->orderBy('id')->get() as $page) {
            $block = $page->block();

            if ($block === null) {
                continue; // konten HTML legacy / kosong — bukan ranah cron ini
            }

            if ($page->statusOf($block) !== 'ended') {
                continue;
            }

            // Foto entri ini hanya dihapus bila tak dipakai entri lain.
            $referencedElsewhere = PreorderPage::query()
                ->where('id', '!=', $page->id)
                ->get()
                ->flatMap(fn (PreorderPage $p) => $p->referencedFiles())
                ->all();

            foreach (array_diff($page->referencedFiles(), $referencedElsewhere) as $file) {
                $disk->delete($file);
                $removedFiles++;
            }

            $page->delete();
            $removedRows++;
        }

        // Sapu orphan: file preorder/ yang tak dirujuk konten mana pun.
        $referenced = PreorderPage::query()->get()->flatMap(fn (PreorderPage $p) => $p->referencedFiles())->all();
        foreach ($disk->files('preorder') as $file) {
            if (! in_array($file, $referenced, true)) {
                $disk->delete($file);
                $removedFiles++;
            }
        }

        if ($removedRows > 0 || $removedFiles > 0) {
            $this->info("Preorder: {$removedRows} entri lewat end dihapus, {$removedFiles} file dibersihkan.");
        }

        return self::SUCCESS;
    }
}
