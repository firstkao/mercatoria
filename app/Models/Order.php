<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $user_id
 * @property string $no_order
 * @property string|null $invoice_number
 * @property string $status
 * @property string $scheme
 * @property string $platform
 * @property string $payment_method
 * @property float $subtotal
 * @property string|null $discount_type
 * @property float $discount_amount Satuan Rupiah beku (snapshot; D6 — diskon produk RMB sudah dikonversi saat checkout)
 * @property int $coin_spent
 * @property int|null $user_voucher_id
 * @property float $total
 * @property float $fee_qris
 * @property float $tagihan_web
 * @property float|null $estimasi_co_marketplace
 * @property float|null $fee_co_marketplace
 * @property string|null $customer_note
 * @property string|null $bonus_note PRD §52: catatan bonusan PO dari Sócio
 * @property string|null $shipping_address
 * @property string|null $shipping_phone
 * @property string|null $shipping_province
 * @property string|null $shipping_city
 * @property string|null $shipping_district
 * @property string|null $shipping_postal_code
 * @property string|null $cancel_reason
 * @property Carbon|null $tier_counted_at
 * @property float|null $tier_counted_amount
 * @property float|null $penalty_amount
 * @property float|null $penalty_per_day
 * @property int|null $penalty_days
 * @property Carbon|null $penalty_deadline_at
 * @property Carbon|null $penalty_paid_at
 * @property Carbon|null $penalty_unlocked_at
 * @property Carbon|null $hangus_at
 * @property Carbon|null $hangus_permanent_at
 * @property Carbon|null $payment_deadline_at
 * @property Carbon|null $pickup_deadline_at
 *
 * Alias kolom yang dihitung runtime (ReportController, withSum payments):
 * @property-read float|null $paid_amount
 */
class Order extends Model
{
    use HasFactory;

    /**
     * PRD 23: nomor invoice = {prefix}-{kode random + sequence} dari no_order.
     * Ikut kode random no_order supaya unik (tidak tabrakan antar order hari yang sama).
     */
    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (! $order->invoice_number && $order->no_order) {
                $order->invoice_number = setting('invoice_prefix', 'INV-MER').'-'.substr($order->no_order, 4);
            }
        });
    }

    public const SCHEME_FP = 'fp';

    public const SCHEME_DP = 'dp';

    public const PLATFORM_TOCO = 'toco';

    public const PLATFORM_SHOPEE = 'shopee';

    /**
     * Kurir manual (JNE dsb): bukan marketplace, jadi fee CO nol dan ongkir
     * dihitung terpisah. Disimpan di kolom platform yang sama supaya laporan
     * lama tetap membaca satu kolom; nama kuriirnya di `courier`.
     */
    public const PLATFORM_MANUAL = 'manual';

    public const COURIER_JNE = 'jne';

    public const DISCOUNT_COIN = 'coin';

    public const DISCOUNT_VOUCHER = 'voucher';

    public const CANCEL_SLOT_SOLD = 'slot_sold';

    protected $fillable = [
        'user_id',
        'no_order',
        'invoice_number',
        'status',
        'scheme',
        'platform',
        'payment_method',
        'subtotal',
        'discount_type',
        'discount_amount',
        'coin_spent',
        'user_voucher_id',
        'total',
        'fee_qris',
        'tagihan_web',
        'estimasi_co_marketplace',
        'fee_co_marketplace',
        'customer_note',
        'bonus_note',
        'shipping_address',
        'shipping_phone',
        'shipping_province',
        'shipping_city',
        'shipping_district',
        'shipping_postal_code',
        'weight_gram',
        // Berat yang dikirim ke kurir (setelah faktor btm→jkt + pembulatan kg).
        'billable_weight_gram',
        'destination_id',
        'courier',
        'courier_service',
        'shipping_etd',
        'shipping_cost',
        // Premis asuransi disimpan terpisah dari ongkir supaya laporan bisa
        // memisahkan pendapatan kurir dan premi, dan persentase yang dipakai
        // saat order dibekukan (setting bisa berubah kapan saja).
        'insurance_cost',
        'insurance_percent',
        'tracking_number',
        'shipped_at',
        'cancel_reason',
        'tier_counted_at',
        'tier_counted_amount',
        'penalty_amount',
        'penalty_per_day',
        'penalty_days',
        'penalty_deadline_at',
        'penalty_paid_at',
        'penalty_unlocked_at',
        'hangus_at',
        'hangus_permanent_at',
        'pickup_deadline_at',
        'payment_deadline_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'coin_spent' => 'integer',
            'total' => 'decimal:2',
            'weight_gram' => 'integer',
            'billable_weight_gram' => 'integer',
            'destination_id' => 'integer',
            'shipping_cost' => 'decimal:2',
            'insurance_cost' => 'decimal:2',
            'insurance_percent' => 'decimal:2',
            'shipped_at' => 'datetime',
            'fee_qris' => 'decimal:2',
            'tagihan_web' => 'decimal:2',
            'estimasi_co_marketplace' => 'decimal:2',
            'fee_co_marketplace' => 'decimal:2',
            'hangus_at' => 'datetime',
            'hangus_permanent_at' => 'datetime',
            'pickup_deadline_at' => 'datetime',
            'payment_deadline_at' => 'datetime',
            'tier_counted_at' => 'datetime',
            'tier_counted_amount' => 'decimal:2',
            'penalty_amount' => 'decimal:2',
            'penalty_per_day' => 'decimal:2',
            'penalty_days' => 'integer',
            'penalty_deadline_at' => 'datetime',
            'penalty_paid_at' => 'datetime',
            'penalty_unlocked_at' => 'datetime',
        ];
    }

    /**
     * Harga barang saja: subtotal dikurangi diskon, TANPA ongkir dan premi
     * asuransi.
     *
     * Jangan tertukar dengan kolom `total`, yang nilainya sudah termasuk ongkir
     * dan asuransi (lihat ShippingCalculatorService::calculateCheckoutTotal —
     * kurir harus dibayar penuh, jadi keduanya masuk dasar DP dan fee QRIS).
     * `total` tetap dipakai untuk semua hitungan uang: sisa pelunasan, refund,
     * laporan, dan stempel lunas.
     *
     * Pakai method ini untuk baris yang BERNIAT menampilkan harga barang,
     * misalnya "Total Harga Barang" di halaman pesanan dan email konfirmasi.
     */
    public function totalBarang(): float
    {
        return max(0.0, (float) $this->subtotal - (float) $this->discount_amount);
    }

    /**
     * Pesanan yang dikirim lewat kurir (bukan marketplace). Order seperti ini
     * TIDAK punya baris "Bayar di CO" — ongkirnya ditagih terpisah.
     */
    public function isManualShipment(): bool
    {
        return $this->platform === self::PLATFORM_MANUAL;
    }

    /**
     * Label pengiriman/platform untuk layar & dokumen. Marketplace memakai
     * nama platform; kurir manual memakai nama kurirnya (JNE), sehingga
     * dokumen tidak pernah menulis "Bayar di CO Manual".
     */
    public function platformLabel(): string
    {
        if ($this->isManualShipment()) {
            return strtoupper((string) ($this->courier ?: 'Kurir'));
        }

        return ucfirst((string) $this->platform);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return BelongsTo<UserVoucher, $this> */
    public function userVoucher(): BelongsTo
    {
        return $this->belongsTo(UserVoucher::class);
    }

    /** @return HasMany<CoinTransaction, $this> */
    public function coinTransactions(): HasMany
    {
        return $this->hasMany(CoinTransaction::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Keputusan desain: estimasi tiba barang preorder.
     *
     * Dihitung sejak pesanan PERTAMA kali masuk "Sedang Diproses" — artinya barang
     * BARU diorder dari official/Taobao, jadi tungguannya masih total: masa pre-order
     * official ± 200 hari + kirim CN→ID ± 45 hari (default 245, setting
     * `preorder_eta_hari`). Tidak pakai kolom DB — momen status sudah tercatat di
     * order_status_logs. Null bila belum pernah diproses / estimasi dimatikan (0).
     */
    public function estimatedArrival(): ?array
    {
        $days = (int) setting('preorder_eta_hari', 245);
        if ($days <= 0) {
            return null;
        }

        $log = $this->statusLogs()
            ->where('kind', 'status')
            ->where('status', OrderStatus::SedangDiproses->value)
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();

        // Pesanan INJECT menulis status LANGSUNG tanpa log (guard: tanpa efek samping).
        // Fallback: bila statusnya memang sedang diproses, pakai tanggal order —
        // inject boleh membawa tanggal historis (PRD 48.2) — sebagai titik hitung.
        if ($log === null) {
            if ($this->status !== OrderStatus::SedangDiproses->value) {
                return null;
            }

            return [
                'since' => $this->created_at,
                'arrival' => $this->created_at->copy()->addDays($days),
                'days' => $days,
            ];
        }

        return [
            'since' => $log->created_at,
            'arrival' => $log->created_at->copy()->addDays($days),
            'days' => $days,
        ];
    }
}
