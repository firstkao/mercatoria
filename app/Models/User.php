<?php

namespace App\Models;

use App\Notifications\VerifyEmailNotification;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $role
 * @property Carbon|null $tgl_lahir
 * @property string $no_hp
 * @property string $provinsi
 * @property int|null $provinsi_id
 * @property string $kota
 * @property int|null $kota_id
 * @property string $kecamatan
 * @property int|null $kecamatan_id
 * @property string $alamat
 * @property string $kode_pos
 * @property string $referral_code
 * @property int|null $referred_by
 * @property bool $has_seen_tour
 * @property \Illuminate\Support\Carbon|null $social_follow_seen_at
 * @property bool $is_migrated
 * @property Carbon|null $last_login
 * @property string|null $remember_token
 *
 * Alias kolom join dari CustomerRankController::query() (export CSV):
 * @property string|null $current_state
 * @property string|null $tier
 * @property float|null $total_belanja
 * @property int|null $total_orders
 * @property float|null $aov
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLE_CRUSH = 'crush';

    public const ROLE_CUSTOMER = 'customer';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ASSISTANT = 'assistant';

    /** Panjang minimal alamat jalan — samakan dengan validasi ProfileController::update(). */
    public const MIN_ALAMAT = 15;

    protected $fillable = [
        'name',
        'email',
        'password',
        'tgl_lahir',
        'no_hp',
        'provinsi',
        'provinsi_id',
        'kota',
        'kota_id',
        'kecamatan',
        'kecamatan_id',
        'alamat',
        'kode_pos',
        'referral_code',
        'referred_by',
        'has_seen_tour',
        'is_migrated',
        'last_login',
        'view_quota_period',
        'view_quota_reset_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tgl_lahir' => 'date',
            'has_seen_tour' => 'boolean',
            'is_migrated' => 'boolean',
            'last_login' => 'datetime',
            'view_quota_reset_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (blank($user->referral_code)) {
                $user->referral_code = generate_referral_code();
            }
        });
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN], true);
    }

    /**
     * Verifikasi email bukan urusan admin & super admin — mereka pengelola
     * back-office, bukan pelanggan. Override ini membebaskan mereka dari
     * gerbang verifikasi (checkout, cek-in, reseller) sekaligus banner
     * "kirim ulang link verifikasi".
     */
    public function hasVerifiedEmail(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->email_verified_at !== null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAssistant(): bool
    {
        return $this->role === self::ROLE_ASSISTANT;
    }

    /**
     * Semua akun back-office (admin + super_admin).
     *
     * @param  Builder<User>  $query
     */
    public function scopeAdmins(Builder $query): void
    {
        $query->whereIn('role', [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN]);
    }

    public function isMigrated(): bool
    {
        return $this->is_migrated === true;
    }

    /**
     * Satu sumber kebenaran "profil belum lengkap" — dipakai gerbang
     * EnsureProfileComplete (jelajah & transaksi) sekaligus halaman profil.
     *
     * Sumbernya aturan validasi ProfileController::update(), jadi selama
     * method ini bilang "belum lengkap", submit form profil MUSTAHIL ditolak
     * validasi karena alasan yang sama. tgl_lahir sudah ikut (dulu hanya
     * digerbang di checkout lewat hasCompletedProfile, sehingga akun inject
     * bisa menjelajah tanpa tanggal lahir dan gerbangnya terasa mati).
     *
     * @return array<string, string> label field → pesan pemicu (kosong = lengkap)
     */
    public function profileGaps(): array
    {
        // Admin & super admin tidak digerbang kelengkapan data — mereka
        // pengelola back-office, bukan pelanggan.
        if ($this->isAdmin()) {
            return [];
        }

        $gaps = [];

        if (! filled($this->no_hp)) {
            $gaps['no_hp'] = 'Nomor HP belum diisi.';
        }

        // Placeholder arsip dari import: provinsi/kota 'n/a' berarti datanya
        // memang tidak ada (kolom DB-nya NOT NULL, import menulis 'n/a').
        $terisi = fn (mixed $v): bool => filled($v) && ! preg_match('/^n\/?a$/i', trim((string) $v));
        $regionLengkap = $terisi($this->provinsi) && $terisi($this->kota) && filled($this->kecamatan);
        if (! $regionLengkap) {
            $gaps['provinsi'] = 'Provinsi, kota/kabupaten, dan kecamatan belum lengkap.';
        }

        // Alamat dzahir dari arsip WooCommerce sering cuma "n/a" atau nama kota
        // ("Bekasi") — bukan alamat kirim. Perlu nama jalan + nomor.
        $alamat = trim((string) $this->alamat);
        if (mb_strlen($alamat) < self::MIN_ALAMAT || preg_match('/^n\/?a$/i', $alamat)) {
            $gaps['alamat'] = 'Alamat belum diisi lengkap (minimal '.self::MIN_ALAMAT.' karakter, sertakan nama jalan).';
        }

        if (! preg_match('/^[0-9]{5}$/', (string) $this->kode_pos)) {
            $gaps['kode_pos'] = 'Kode pos belum diisi (5 angka).';
        }

        if ($this->tgl_lahir === null) {
            $gaps['tgl_lahir'] = 'Tanggal lahir belum diisi (terkunci permanen setelah disimpan).';
        }

        return $gaps;
    }

    /**
     * PRD 48.5: SIAPA PUN yang mau berbelanja wajib melengkapi profil dulu —
     * lihat profileGaps() untuk daftar syaratnya. Keputusan pemilik 24 Des 2026:
     * gerbang tidak lagi hanya untuk akun arsip (is_migrated). Alasannya
     * operasional — alamat kirim dipakai untuk tarif ongkir & resi, jadi data
     * bolong bikin pesanan tidak bisa dikirim.
     *
     * Cakupan area: katalog, detail produk, dan seluruh alur keranjang/checkout
     * (lihat routes/web.php). Dashboard & halaman profil tetap terbuka supaya
     * user punya jalan keluar dari gerbang.
     *
     * Admin/super admin selalu lolos karena profileGaps() mengembalikan []
     * untuk mereka.
     */
    public function needsProfileUpdate(): bool
    {
        return $this->profileGaps() !== [];
    }

    /**
     * PRD 7.21: modal edukasi 1x seumur hidup — setelah verifikasi email pertama.
     */
    public function shouldSeeTour(): bool
    {
        return $this->hasVerifiedEmail() && ! $this->has_seen_tour;
    }

    /**
     * Keputusan desain: modal ajakan follow sosmed — tampil selama belum
     * dituntaskan (flag null) dan masih ada platform yang belum diklaim.
     * Muncul HANYA untuk email terverifikasi (parade sama dengan modal tour).
     */
    public function shouldSeeSocialFollowPrompt(): bool
    {
        return $this->hasVerifiedEmail()
            && $this->social_follow_seen_at === null
            && count($this->socialFollowUnclaimed()) > 0;
    }

    /** Platform sosmed untuk ajakan follow: key => [label, setting link]. */
    public const SOCIAL_PLATFORMS = [
        'instagram' => ['Instagram', 'url_instagram'],
        'x' => ['X (Twitter)', 'url_x'],
        'threads' => ['Threads', 'url_threads'],
        'facebook' => ['Facebook', 'url_facebook'],
        'wa_channel' => ['Channel WhatsApp', 'url_wa_channel'],
    ];

    /** Platform yang BELUM diklaim koinnya (transaksi tipe+note belum ada). */
    public function socialFollowUnclaimed(): array
    {
        $claimedNotes = CoinTransaction::query()
            ->where('user_id', $this->id)
            ->where('type', CoinTransaction::TYPE_EARNED_SOCIAL_FOLLOW)
            ->pluck('note')
            ->all();

        $unclaimed = [];
        foreach (self::SOCIAL_PLATFORMS as $key => [$label, $settingKey]) {
            if (! in_array('Follow '.$label, $claimedNotes, true)) {
                $unclaimed[$key] = ['label' => $label, 'url' => (string) setting($settingKey, '#')];
            }
        }

        return $unclaimed;
    }

    public function hasCompletedProfile(): bool
    {
        return $this->tgl_lahir !== null;
    }

    /**
     * PRD 48.4 / Skema DB 16.2: gate sebelum Buat Pesanan & Konfirmasi Pembayaran.
     */
    public function canOrderOrConfirmPayment(): bool
    {
        return $this->hasVerifiedEmail() && $this->hasCompletedProfile();
    }

    /** @return HasOne<Crush, $this> */
    public function crush(): HasOne
    {
        return $this->hasOne(Crush::class);
    }

    /** @return HasOne<Customer, $this> */
    /** @return HasOne<Customer, $this> */
    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    /** @return HasMany<User, $this> */
    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
