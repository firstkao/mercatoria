<?php

namespace App\Models;

/**
 * Status order (PRD 18) — 11 normal + 5 gagal/refund/denda.
 * Nilai snake_case mengikuti Skema DB §18 ("menunggu_denda", "hangus_permanen").
 */
enum OrderStatus: string
{
    case MenungguPembayaran = 'menunggu_pembayaran';

    case Ditahan = 'ditahan';

    case PembayaranDiterima = 'pembayaran_diterima';

    case SedangDiproses = 'sedang_diproses';

    case SampaiWhChina = 'sampai_wh_china';

    case DikirimKeIndonesia = 'dikirim_ke_indonesia';

    case BeaCukai = 'bea_cukai';

    case SampaiWhIndonesia = 'sampai_wh_indonesia';

    case MenungguPelunasanPengambilan = 'menunggu_pelunasan_pengambilan';

    case SedangDikemas = 'sedang_dikemas';

    case SedangDikirim = 'sedang_dikirim';

    case Selesai = 'selesai';

    case PembayaranGagal = 'pembayaran_gagal';

    case DanaDikembalikan = 'dana_dikembalikan';

    case Hangus = 'hangus';

    case MenungguDenda = 'menunggu_denda';

    case HangusPermanen = 'hangus_permanen';

    /**
     * Urutan proses normal, dari paling awal sampai selesai (PRD 18).
     * Dipakai untuk menentukan status global = status terendah antar item.
     */
    public const LIFECYCLE = [
        'menunggu_pembayaran',
        'ditahan',
        'pembayaran_diterima',
        'sedang_diproses',
        'sampai_wh_china',
        'dikirim_ke_indonesia',
        'bea_cukai',
        'sampai_wh_indonesia',
        'menunggu_pelunasan_pengambilan',
        'sedang_dikemas',
        'selesai',
    ];

    /** Status yang menghentikan proses — diabaikan saat menghitung status global. */
    public const TERMINAL = [
        'pembayaran_gagal',
        'dana_dikembalikan',
        'hangus',
        'menunggu_denda',
        'hangus_permanen',
    ];

    /** Posisi status dalam alur proses (terminal = paling akhir). */
    public function rank(): int
    {
        $index = array_search($this->value, self::LIFECYCLE, true);

        return $index === false ? PHP_INT_MAX : $index;
    }

    public function isTerminal(): bool
    {
        return in_array($this->value, self::TERMINAL, true);
    }

    /**
     * Status global = status proses paling awal di antara item.
     * Item terminal (gagal/refund/hangus) diabaikan, kecuali SEMUA item terminal.
     *
     * @param  array<int, string|null>  $statuses
     */
    public static function lowestOf(array $statuses): string
    {
        $values = array_values(array_filter(
            array_map(fn ($s) => is_string($s) ? $s : null, $statuses),
            fn (?string $s) => $s !== null && self::tryFrom($s) !== null
        ));

        if ($values === []) {
            return self::MenungguPembayaran->value;
        }

        $aktif = array_values(array_filter($values, fn (string $s) => ! self::from($s)->isTerminal()));
        $pool = $aktif !== [] ? $aktif : $values;

        usort($pool, fn (string $a, string $b) => self::from($a)->rank() <=> self::from($b)->rank());

        return $pool[0];
    }

    /**
     * Transisi yang diizinkan (dari → daftar tujuan).
     *
     * Transisi denda (Hangus → Menunggu Denda → …) diaktifkan di bagian (h).
     *
     * @return array<string, array<int, string>>
     */
    public static function transitions(): array
    {
        return [
            self::MenungguPembayaran->value => [
                self::Ditahan->value,
                self::PembayaranGagal->value,
            ],
            // Uang bisa sudah masuk saat order gagal: slot Split Box diambil user lain tepat
            // sebelum bukti transfer diunggah. Satu-satunya jalan keluar adalah mengembalikan
            // dananya — tanpa ini uang pelanggan menggantung di luar sistem.
            self::PembayaranGagal->value => [
                self::DanaDikembalikan->value,
            ],
            self::Ditahan->value => [
                self::PembayaranDiterima->value,
                self::MenungguPembayaran->value,
                self::PembayaranGagal->value,
                self::DanaDikembalikan->value,
            ],
            self::PembayaranDiterima->value => [
                self::SedangDiproses->value,
                self::DanaDikembalikan->value,
            ],
            self::SedangDiproses->value => [
                self::SampaiWhChina->value,
                self::DanaDikembalikan->value,
            ],
            self::SampaiWhChina->value => [
                self::DikirimKeIndonesia->value,
            ],
            self::DikirimKeIndonesia->value => [
                self::BeaCukai->value,
            ],
            self::BeaCukai->value => [
                self::SampaiWhIndonesia->value,
            ],
            self::SampaiWhIndonesia->value => [
                self::MenungguPelunasanPengambilan->value,
            ],
            self::MenungguPelunasanPengambilan->value => [
                self::SedangDikemas->value,
                self::Selesai->value,
                self::Hangus->value,
            ],
            self::SedangDikemas->value => [
                self::SedangDikirim->value,
            ],
            self::SedangDikirim->value => [
                self::Selesai->value,
            ],
            self::Hangus->value => [
                self::MenungguDenda->value,
                self::HangusPermanen->value,
            ],
            self::MenungguDenda->value => [
                self::MenungguPelunasanPengambilan->value,
                self::Hangus->value,
                self::HangusPermanen->value,
            ],
        ];
    }

    public function canTransitionTo(self|string $to): bool
    {
        $to = $to instanceof self ? $to->value : $to;

        return in_array($to, self::transitions()[$this->value] ?? [], true);
    }

    public function label(): string
    {
        return order_status_label($this->value);
    }
}
