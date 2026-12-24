<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Berkas impor punya baris varian yang tidak bisa dipasangkan ke produk induk
 * yang sah. Ada dua sebabnya:
 *
 *  1. Produk induknya TIDAK ADA — tidak di berkas yang sama, dan tidak di
 *     katalog. Contoh: ada baris "variation, Phainon, REOG-001-PH, REOG-001",
 *     padahal tidak ada satu pun baris produk dengan SKU REOG-001. Biasanya ini
 *     terjadi karena berkasnya diambil dari sistem lain lalu nama/SKU induknya
 *     ikut berubah, sehingga baris varian kehilangan pasangannya.
 *  2. Produk induknya ada, tetapi bertipe SIMPLE. Varian hanya boleh menempel ke
 *     produk bertipe variable: produk simple menyimpan harga & beratnya sendiri
 *     di baris produk, jadi baris varian di bawahnya tidak punya tempat.
 *
 * Mengapa seluruh berkas ditolak, bukan hanya baris itu yang dilewati?
 * Karena impor selalu MENAMBAH data baru — mengimpor berkas yang sama dua kali
 * menghasilkan dua salinan. Kalau sebagian baris tetap masuk lalu berkas yang
 * sudah diperbaiki diimpor lagi, baris yang tadi sudah masuk akan dibuat ulang
 * dan katalog berisi salinan ganda. Dengan menolak seluruh berkas sejak awal,
 * katalog tetap bersih dan berkas yang sudah diperbaiki cukup diimpor sekali.
 *
 * Pesan galat menyebut nomor baris dan SKU-nya, jadi bisa langsung dicari di
 * Excel (nomor baris dihitung termasuk baris judul) untuk diperbaiki.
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
            .count($details).' baris varian tidak bisa dipasangkan ke produk induk '
            .'yang sah:'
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
