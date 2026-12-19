<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\Customer;
use App\Models\IndonesiaRegion;
use App\Models\ShareClick;
use App\Models\Spammer;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Services\Seo\Ga4EventService;
use App\Services\User\CheckInService;
use App\Services\User\CoinWalletService;
use App\Services\User\ResellerService;
use App\Services\User\UserStateService;
use App\Services\User\UserTierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Status order yang dianggap "di jalan" untuk ringkasan dashboard Sócio:
     * sudah dibayar dan sedang bergerak ke tangan pembeli. Tagihan & order
     * selesai punya seksi sendiri, jadi tidak diduplikasi di sini.
     */
    private const STATUS_BERJALAN = [
        'ditahan',
        'pembayaran_diterima',
        'sedang_diproses',
        'sampai_wh_china',
        'dikirim_ke_indonesia',
        'bea_cukai',
        'sampai_wh_indonesia',
        'sedang_dikemas',
        'sedang_dikirim',
    ];

    /**
     * Dashboard user (PRD 7.16 / Design Spec 10.1): header + 4 stats + tab + Tagihan Menunggu (18.4).
     */
    public function show(Request $request): View
    {
        $user = $request->user();
        $customer = $user->customer;

        // Revisi v4.21: Sócio tidak memakai koin, voucher, atau referral.
        $isReseller = $this->isReseller($customer);

        // DS 10.1: blok Crush/Ex/ONS — Kuota View · Countdown State · WA (tidak tampil untuk MVP).
        $state = app(UserStateService::class);
        $userState = $state->stateName($user);
        $viewLimited = $state->isViewLimited($user);
        $viewUsage = $viewLimited ? $state->viewUsage($user) : null;

        // PRD 7.20: pesan WA prefill sesuai state (PR UI).
        // Keputusan pemilik 19 Des 2026: reset kuota view hanya 1x per bulan
        // kalender, jadi tombol minta reset HILANG begitu jatah bulan ini
        // dipakai — tidak ada gunanya menawarkan chat yang pasti ditolak.
        $quotaHabis = $viewLimited && $state->remainingViews($user) <= 0;
        $bolehMintaReset = $quotaHabis && $state->canRequestReset($user);

        $waMessage = match (true) {
            $bolehMintaReset => 'Halo Admin, saya mau minta reset view produk.',
            $userState === 'blocked' => 'Halo Admin, saya mau minta unblock akun.',
            default => null,
        };
        $waUrl = setting('url_whatsapp');
        $waUrlPrefill = $waMessage && $waUrl
            ? $waUrl.(str_contains((string) $waUrl, '?') ? '&' : '?').'text='.rawurlencode($waMessage)
            : null;

        // PRD 9.2/9.6: banner ulang tahun — reward (koin + voucher) dikirim otomatis via user:birthday-bonus.
        $isBirthday = ! $isReseller && $user->tgl_lahir !== null && $user->tgl_lahir->isBirthday();

        // Absen harian: modal muncul di dashboard sesuai login, hanya jika belum absen hari ini
        // dan belum pernah ditawarkan di sesi ini (biar tidak nagging kalau ditutup).
        $checkin = app(CheckInService::class)->status($user);
        $showCheckinModal = ! $isReseller && ! $checkin['checked_in_today'] && ! $request->session()->has('checkin_prompted');
        if ($showCheckinModal) {
            $request->session()->put('checkin_prompted', true);
        }

        return view('frontend.profile.show', [
            'user' => $user,
            'isReseller' => $isReseller,
            // Badge state: state pelanggan; akun staf (tanpa customer) tampil sebagai badge
            // role berlabel rapi — bukan teks mentah bermember-garis bawah seperti “Super_admin”.
            'stateBadge' => optional($customer)->current_state
                ?? [User::ROLE_SUPER_ADMIN => 'Super Admin', User::ROLE_ADMIN => 'Admin', User::ROLE_CRUSH => 'Crush', User::ROLE_CUSTOMER => 'Customer'][$user->role]
                ?? ucfirst($user->role),
            'userState' => $userState,
            'kuotaViewUsed' => $viewUsage['used'] ?? null,
            'kuotaViewTotal' => $viewUsage['total'] ?? null,
            'kuotaHabis' => $quotaHabis,
            'resetBulanIni' => $viewLimited && ! $state->canRequestReset($user),
            'countdownState' => $viewLimited ? $state->countdownLabel($user) : null,
            'waUrl' => $bolehMintaReset ? setting('url_whatsapp') : null,
            'waUrlPrefill' => $waUrlPrefill,
            // PRD 7.7 + AMANDEMEN v4.19: badge tier none bila tidak ada belanja dalam window.
            'tierBadge' => $customer && app(UserTierService::class)->windowSum($customer) > 0
                ? 'MVP '.ucfirst($customer->tier)
                : null,
            // PRD 50 (AMANDEMEN v4.19): progress rail berbasis window bergulir —
            // progress() memasok semua angka (belanja window, threshold, drop date).
            'tierProgress' => $customer
                ? app(UserTierService::class)->progress($customer)
                : [
                    'current_tier' => null, 'next_tier' => 'classic', 'progress_pct' => 0.0,
                    'belanja_sisa' => null, 'belanja' => 0.0,
                    'silver' => (float) setting('tier_silver_threshold', 1000000),
                    'gold' => (float) setting('tier_gold_threshold', 2000000),
                    'platinum' => (float) setting('tier_platinum_threshold', 5000000),
                    'window_months' => max(1, (int) setting('tier_window_months', 12)),
                    'drop_date' => null, 'drop_deficit' => null,
                ],
            'tagihan' => $user->orders()
                ->whereIn('status', ['menunggu_pembayaran', 'menunggu_pelunasan_pengambilan', 'menunggu_denda'])
                ->orderByDesc('id')
                ->get(),
            // Revisi v4.21: dashboard Sócio bicara soal harga & barang, bukan benefit pembeli.
            // null = bukan Sócio → rail tier MVP yang lama tetap dipakai.
            'reseller' => $isReseller && $customer ? app(ResellerService::class)->progress($customer) : null,
            'pesananBerjalan' => $isReseller
                ? $user->orders()->whereIn('status', self::STATUS_BERJALAN)->orderByDesc('id')->limit(5)->get()
                : collect(),
            'jumlahBerjalan' => $isReseller
                ? $user->orders()->whereIn('status', self::STATUS_BERJALAN)->count()
                : 0,
            'jumlahSelesai' => $isReseller
                ? $user->orders()->where('status', 'selesai')->count()
                : 0,
            'totalOrders' => $user->orders()->count(),
            'totalBelanja' => (float) $user->orders()->where('status', 'selesai')->sum('total'),
            'coinBalance' => (int) Coin::where('user_id', $user->id)->value('balance'),
            'checkin' => $checkin,
            'showCheckinModal' => $showCheckinModal,
            'isBirthday' => $isBirthday,
            // PRD 50.1 (AMANDEMEN v4.19): banner ultah tier-aware — voucher reward
            // hanya untuk Gold/Platinum; Silver baseline = kado koin saja.
            'birthdayGift' => (fn () => [
                'coins' => (int) setting('coin_birthday_bonus', 5000),
                // PRD 50.1 v4.19: kado ultah tier-aware — Classic baseline = koin saja.
                'voucher' => ($customer && in_array($customer->tier, ['silver', 'gold', 'platinum'], true))
                    ? (float) setting('reward_birthday_'.$customer->tier, match ($customer->tier) {
                        'silver' => 15000, 'gold' => 25000, default => 50000,
                    })
                    : null,
                'min_belanja' => ($customer && in_array($customer->tier, ['silver', 'gold', 'platinum'], true))
                    ? (float) setting('reward_min_belanja_'.$customer->tier, match ($customer->tier) {
                        'silver' => 100000, 'gold' => 200000, default => 300000,
                    })
                    : null,
                'expiry_days' => max(1, (int) setting('reward_expiry_days', 60)),
            ])(),
            'referralCount' => $user->referrals()->count(),
            // "Berhasil" = referee yang sudah menyelesaikan order pertama (PRD 9.10).
            'undangBerhasil' => $user->referrals()
                ->whereHas('orders', fn ($q) => $q->where('status', 'selesai'))
                ->count(),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('frontend.profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email,'.$user->id],
            'no_hp' => ['required', 'regex:/^(?:\+?62|0)8[1-9][0-9]{6,11}$/'],
            'provinsi' => ['required', 'string', 'max:100'],
            'provinsi_id' => ['nullable', 'integer'],
            'kota' => ['required', 'string', 'max:100'],
            'kota_id' => ['nullable', 'integer'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kecamatan_id' => ['nullable', 'integer'],
            'alamat' => ['required', 'string', 'min:'.User::MIN_ALAMAT, 'max:500'],
            'kode_pos' => ['required', 'string', 'regex:/^[0-9]{5}$/'],
            // Tanggal lahir boleh ikut di form ini SELAMA belum pernah diisi
            // (PRD 48: terkunci permanen setelah disimpan). Tanpa ini akun inject
            // harus pindah halaman ke /profile/complete padahal /profile/edit
            // sudah bilang "tanggal lahir belum diisi".
            'tgl_lahir' => [
                Rule::prohibitedIf($user->tgl_lahir !== null),
                'nullable',
                'date',
                'before:today',
                'after:1900-01-01',
            ],
        ], [
            'alamat.min' => 'Alamat terlalu singkat, mohon isi nama jalan dan detail lainnya.',
        ]);

        // Akun arsip yang baru melengkapi profil: tanggal lahir WAJIB ikut di
        // form ini supaya gerbang bisa dilepas dari satu halaman (dulu harus
        // pindah ke /profile/complete dulu).
        if ($user->tgl_lahir === null && $user->needsProfileUpdate() && blank($data['tgl_lahir'] ?? null)) {
            throw ValidationException::withMessages([
                'tgl_lahir' => 'Tanggal lahir wajib diisi untuk melengkapi profil (terkunci permanen setelah disimpan).',
            ]);
        }

        // Tanggal lahir terkunci: request yang mencoba MENIMPA nilai lama ditolak
        // (Rule::prohibitedIf hanya melihat nilai yang dikirim, termasuk string
        // kosong dari form), bukan diam-diam diabaikan.
        if ($user->tgl_lahir !== null && filled($data['tgl_lahir'] ?? null)) {
            throw ValidationException::withMessages([
                'tgl_lahir' => 'Tanggal lahir sudah tersimpan dan tidak dapat diubah.',
            ]);
        }

        // PRD 7.3: No HP boleh diubah dengan cek tabel spammer.
        if (normalize_phone($data['no_hp']) !== $user->no_hp
            && Spammer::query()->where('status', Spammer::STATUS_BLOCKED)->where('no_hp', normalize_phone($data['no_hp']))->exists()) {
            throw ValidationException::withMessages(['no_hp' => 'Nomor HP ini tidak dapat digunakan.']);
        }

        // Dropdown berantai alamat: rantai provinsi -> kota -> kecamatan harus valid.
        $chainErrors = IndonesiaRegion::chainErrors(
            $data['provinsi_id'] ?? null,
            $data['kota_id'] ?? null,
            $data['kecamatan_id'] ?? null
        );
        if ($chainErrors !== []) {
            throw ValidationException::withMessages($chainErrors);
        }

        // Nama wilayah diisi dari tabel bila id dikirim (dropdown berantai).
        $regionNames = IndonesiaRegion::namesFor(
            $data['provinsi_id'] ?? null,
            $data['kota_id'] ?? null,
            $data['kecamatan_id'] ?? null
        );

        $emailChanged = $data['email'] !== $user->email;

        // tgl_lahir & kode undangan terkunci permanen (PRD 7.6) — tanggal lahir
        // hanya boleh diisi sekali, saat masih kosong.
        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => normalize_phone($data['no_hp']),
            'provinsi' => $regionNames['provinsi'] ?? $data['provinsi'],
            'provinsi_id' => $data['provinsi_id'] ?? null,
            'kota' => $regionNames['kota'] ?? $data['kota'],
            'kota_id' => $data['kota_id'] ?? null,
            'kecamatan' => $regionNames['kecamatan'] ?? $data['kecamatan'],
            'kecamatan_id' => $data['kecamatan_id'] ?? null,
            'alamat' => $data['alamat'],
            'kode_pos' => $data['kode_pos'],
        ]);

        if ($user->tgl_lahir === null && filled($data['tgl_lahir'] ?? null)) {
            $user->update(['tgl_lahir' => $data['tgl_lahir']]);
        }

        ActivityLog::record('edit_profile', 'Ubah profil', ['fields' => array_keys($data)]);

        // Email baru wajib diverifikasi ulang.
        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null])->save();
            $user->sendEmailVerificationNotification();

            return redirect()->route('profile.edit')->with('status', 'Profil diperbarui. Email baru perlu diverifikasi — cek inbox Anda.');
        }

        // PRD 48.5: gerbang EnsureProfileComplete melempar akun arsip ke halaman
        // profil; begitu datanya lengkap (termasuk tanggal lahir & email
        // terverifikasi), tidak perlu menekan menu lain untuk keluar dari gerbang
        // — langsung ke dashboard.
        if (! $user->needsProfileUpdate()) {
            return redirect()->route('dashboard')->with('status', 'Profil diperbarui. Selamat berbelanja!');
        }

        return redirect()->route('profile.edit')->with('status', 'Profil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // Paritas dengan flow reset (ResetPasswordController): password baru tidak
        // boleh sama dengan yang lama, supaya dua jalur ganti password aturannya seragam.
        if (Hash::check($request->input('password'), $request->user()->getAuthPassword())) {
            throw ValidationException::withMessages([
                'password' => 'Password baru tidak boleh sama dengan password lama.',
            ]);
        }

        $request->user()->update([
            'password' => Hash::make($request->input('password')),
        ]);

        // Sesi perangkat lain (termasuk cookie remember-me) matik saat password diganti.
        // butuh middleware auth.session — semua route login memang memakainya.
        Auth::logoutOtherDevices((string) $request->input('password'));

        ActivityLog::record('change_password', 'Ubah kata sandi');

        return redirect()->route('profile.edit')->with('status', 'Kata sandi diganti.');
    }

    public function complete(Request $request): View
    {
        return view('frontend.profile.complete', ['user' => $request->user()]);
    }

    public function storeComplete(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tgl_lahir' => ['required', 'date', 'before:today', 'after:1900-01-01'],
        ]);

        // PRD 48: Tanggal Lahir locked, 1x set seumur hidup.
        // Kirim balik ke /profile/edit kalau masih ada data lain yang kurang —
        // supaya user menyelesaikan semuanya di satu halaman.
        if ($request->user()->tgl_lahir !== null) {
            return $request->user()->needsProfileUpdate()
                ? redirect()->route('profile.edit')->with('status', 'Tanggal lahir sudah tersimpan.')
                : redirect()->route('dashboard');
        }

        $request->user()->update(['tgl_lahir' => $data['tgl_lahir']]);

        if ($request->user()->needsProfileUpdate()) {
            return redirect()->route('profile.edit')
                ->with('status', 'Tanggal lahir tersimpan. Lengkapi sisa data profilmu.');
        }

        return redirect()->route('dashboard')->with('status', 'Profil dilengkapi.');
    }

    public function coins(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->denyResellerFeature($request)) {
            return $redirect;
        }

        $user = $request->user();

        return view('frontend.profile.coins', [
            'user' => $user,
            'balance' => (int) Coin::where('user_id', $user->id)->value('balance'),
            'transactions' => CoinTransaction::where('user_id', $user->id)->orderByDesc('id')->paginate(30),
        ]);
    }

    public function wallet(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->denyResellerFeature($request)) {
            return $redirect;
        }

        $user = $request->user();
        $claimedIds = UserVoucher::where('user_id', $user->id)->pluck('voucher_id');

        return view('frontend.profile.wallet', [
            'vouchers' => UserVoucher::with('voucher')
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->get(),
            'claimable' => Voucher::query()
                ->where('is_public', true)
                ->where('is_active', true)
                ->orderByDesc('id')
                ->get()
                ->map(fn (Voucher $v) => [
                    'voucher' => $v,
                    'claimed' => $claimedIds->contains($v->id),
                ]),
        ]);
    }

    /**
     * Klaim voucher publik (Shopee-style) — buat user_voucher aktif dengan masa
     * berlaku dari valid_days template.
     *
     * Guard idempotensi serentak: cek exists dilakukan SETELAH lockForUpdate
     * row user, jadi dobel-klik/klik ganda tab yang masuk bareng tetap
     * menghasilkan satu user_voucher (tabel user_vouchers tidak punya unique
     * (user_id, voucher_id) karena admin boleh meng-issue voucher yang sama
     * lebih dari sekali lewat gift).
     */
    public function claimVoucher(Request $request, Voucher $voucher): RedirectResponse
    {
        if ($redirect = $this->denyResellerFeature($request)) {
            return $redirect;
        }

        $user = $request->user();

        if (! $voucher->is_public || ! $voucher->is_active) {
            return back()->with('error', 'Voucher tidak tersedia untuk diklaim.');
        }

        $claimed = DB::transaction(function () use ($user, $voucher): bool {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (UserVoucher::query()->where('user_id', $user->id)->where('voucher_id', $voucher->id)->exists()) {
                return false;
            }

            UserVoucher::create([
                'user_id' => $user->id,
                'voucher_id' => $voucher->id,
                'status' => UserVoucher::STATUS_ACTIVE,
                // Kalender (keputusan desain): berakhir = batas pakai voucher
                // (endOfDay supaya tanggal terakhir masih bisa dipakai).
                'expires_at' => $voucher->valid_until
                    ? $voucher->valid_until->copy()->endOfDay()
                    : ($voucher->valid_days ? now()->addDays($voucher->valid_days) : null),
            ]);

            return true;
        });

        if (! $claimed) {
            return back()->with('error', 'Voucher ini sudah kamu klaim.');
        }

        return back()->with('status', 'Voucher '.$voucher->code.' berhasil diklaim.');
    }

    public function referral(Request $request): View|RedirectResponse
    {
        if ($redirect = $this->denyResellerFeature($request)) {
            return $redirect;
        }

        $user = $request->user();
        $referrals = $user->referrals()->orderByDesc('id')->get();

        // DS 10.3: "Berhasil" = referee yang sudah menyelesaikan order pertama (PRD 9.10).
        $berhasil = $user->referrals()
            ->whereHas('orders', fn ($q) => $q->where('status', 'selesai'))
            ->count();

        return view('frontend.profile.referral', [
            'user' => $user,
            'referrals' => $referrals,
            'referralStats' => [
                'total_diundang' => $referrals->count(),
                'berhasil' => $berhasil,
                'menunggu_order' => $referrals->count() - $berhasil,
                'koin_didapat' => (int) CoinTransaction::where('user_id', $user->id)
                    ->where('type', CoinTransaction::TYPE_EARNED_REFERRAL_REFERRER)
                    ->sum('amount'),
            ],
            'shareStats' => [
                'opens' => ShareClick::where('user_id', $user->id)->count(),
                'coins' => (int) CoinTransaction::where('user_id', $user->id)
                    ->where('type', CoinTransaction::TYPE_EARNED_SHARE)
                    ->sum('amount'),
            ],
        ]);
    }

    /**
     * PRD 7.21: modal edukasi ditandai sudah dilihat (1x seumur hidup).
     */
    public function markTourSeen(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['has_seen_tour' => true])->save();

        return back();
    }

    /**
     * Keputusan desain: klaim +1 koin follow sosmed (per platform, sekali).
     * Gak ada cara memvalidasi follow sungguhan — hadiahi kliknya, koin 1 kecil.
     * Guard anti-double: transaksi koin dengan note 'Follow <Platform>' boleh
     * hanya sekali; modal yang ditutup (skip) ditandai flag terpisah.
     */
    public function claimSocialFollow(Request $request, string $platform): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! array_key_exists($platform, User::SOCIAL_PLATFORMS)) {
            return $this->socialFollowResponse($request, 'Platform tidak dikenal.');
        }

        if ($user->social_follow_seen_at !== null) {
            return $this->socialFollowResponse($request, 'Ajakan follow sudah ditutup.');
        }

        [$label, $settingKey] = User::SOCIAL_PLATFORMS[$platform];
        $note = 'Follow '.$label;

        $already = CoinTransaction::query()
            ->where('user_id', $user->id)
            ->where('type', CoinTransaction::TYPE_EARNED_SOCIAL_FOLLOW)
            ->where('note', $note)
            ->exists();

        if (! $already) {
            app(CoinWalletService::class)->credit($user, 1, null, CoinTransaction::TYPE_EARNED_SOCIAL_FOLLOW, $note);
        }

        return $this->socialFollowResponse($request, null, $note);
    }

    /**
     * Modal ditutup (Lewati/X) — gak muncul lagi, tanpa koin.
     */
    public function dismissSocialFollow(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['social_follow_seen_at' => now()])->save();

        return back();
    }

    private function socialFollowResponse(Request $request, ?string $error, ?string $note = null): JsonResponse|RedirectResponse
    {
        if ($request->boolean('ajax') || $request->expectsJson()) {
            return response()->json(['ok' => $error === null, 'error' => $error, 'note' => $note]);
        }

        return back()->with($error === null ? 'status' : 'error', $error ?? 'Terima kasih! Koin follow sosmed masuk.');
    }

    /**
     * PRD 43.6: halaman semua notifikasi (20/halaman).
     */
    public function notifications(Request $request): View
    {
        return view('frontend.profile.notifications', [
            'notifications' => UserNotification::where('user_id', $request->user()->id)
                ->orderByDesc('id')
                ->paginate((int) setting('bell_per_page', 20)),
        ]);
    }

    /**
     * PRD 43.8: polling badge bell real-time.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => UserNotification::where('user_id', $request->user()->id)
                ->where('is_read', false)
                ->count(),
        ]);
    }

    public function readNotification(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->update(['is_read' => true]);

        // PRD 38: item bell user diklik.
        app(Ga4EventService::class)->track('user_notification_clicked', [
            'type' => $notification->type ?? '',
        ]);

        return $notification->target_url ? redirect($notification->target_url) : redirect()->back();
    }

    public function readAllNotifications(Request $request): RedirectResponse
    {
        UserNotification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        // PRD 38: tandai semua dibaca dari bell.
        app(Ga4EventService::class)->track('user_notification_mark_all_read');

        return redirect()->back();
    }

    /**
     * Akun Sócio (pending/aktif/ditangguhkan) tidak memakai fitur koin,
     * voucher, dan referral — fokus benefit harga khusus.
     */
    private function isReseller(?Customer $customer): bool
    {
        return $customer !== null && ! in_array($customer->reseller_status, [null, 'none'], true);
    }

    private function denyResellerFeature(Request $request): ?RedirectResponse
    {
        if (! $this->isReseller($request->user()?->customer)) {
            return null;
        }

        return redirect()->route('dashboard')
            ->with('error', 'Fitur koin, voucher, dan undang teman tidak tersedia untuk akun Sócio.');
    }
}
