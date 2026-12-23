<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Impor CSV berisi baris varian yang `sku_induk`-nya tidak ada di berkas
 * maupun di database.
 *
 * Kenapa impor dibatalkan total (bukan sekadar melewati barisnya)?
 * Impor bersifat INJEKTIF — setiap kali dijalankan ia MENAMBAH produk baru
 * (katalog 5 produk diimpor dua kali jadi 10). Kalau sebagian baris dilewati,
 * pemilik akan membetulkan CSV lalu mengimpor ulang, dan seluruh baris yang
 * tadi berhasil masuk TERBUAAT LAGI sebagai duplikat dengan SKU bersufiks
 * -2, -3, … Membersihkannya harus manual satu per satu.
 *
 * Pesan berisi daftar baris bermasalah (nomor baris + SKU) supaya bisa
 * langsung dibetulkan dari dalam berkas.
 */
class OrphanVariantImportException extends RuntimeException
{
    /**
     * @param  list<string>  $details  satu entri per baris bermasalah
     */
    public function __construct(private readonly array $details)
    {
        parent::__construct(
            'Impor dibatalkan — tidak ada produk yang ditambahkan. '
            .count($details).' baris varian menunjuk induk yang tidak ada '
            .'di berkas maupun di katalog.'
        );
    }

    /**
     * Rincian baris bermasalah, siap ditampilkan ke pemilik.
     *
     * @return list<string>
     */
    public function details(): array
    {
        return $this->details;
    }
}
