<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(): View
    {
        return view('admin.vouchers.index', [
            'vouchers' => Voucher::withCount('userVouchers')->orderByDesc('id')->get(),
            // Kartu hasil, bukan cuma penerbitan: terpakai di checkout, klaim aktif
            // yang mau kedaluwarsa, dan klaim yang sudah hangus.
            'voucherTerpakai' => UserVoucher::where('status', UserVoucher::STATUS_USED_AT_CHECKOUT)->count(),
            'voucherSegeraBerakhir' => UserVoucher::where('status', UserVoucher::STATUS_ACTIVE)
                ->whereBetween('expires_at', [now(), now()->addDays(7)])->count(),
            'voucherKedaluwarsa' => UserVoucher::where('status', UserVoucher::STATUS_EXPIRED)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateVoucher($request);
        $data['is_active'] = $request->boolean('is_active');

        // Umpan pemilik 5 Des (UX): distribusi = satu pilihan, bukan checkbox
        // terpisah + hint "kosongin kalau...". pelanggan = issue langsung via
        // picker; publik = rak klaim; nanti = template saja.
        $distribusi = $request->validate(['distribusi' => ['nullable', 'in:pelanggan,publik,nanti']])['distribusi'] ?? 'nanti';
        $data['is_public'] = $distribusi === 'publik';

        if ($distribusi === 'pelanggan') {
            $request->validate(['email' => ['required', 'string', 'max:2000']], [
                'email.required' => 'Pilih minimal satu pelanggan penerimanya.',
            ]);
        } else {
            $request->validate(['email' => ['nullable', 'string', 'max:2000']]);
        }

        $voucher = Voucher::create($data);
        AdminLog::record($request->user(), 'create', 'Voucher', $voucher->id, null, $data, 'Buat voucher template');

        $pesan = 'Voucher template dibuat.';
        $pesanIssue = $this->issueToEmails($voucher, $request->input('email'), $request->user());
        if ($pesanIssue) {
            $pesan .= ' '.$pesanIssue;
        }

        return redirect()->route('office.vouchers.index')->with('status', $pesan);
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $data = $this->validateVoucher($request, $voucher);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_public'] = $request->boolean('is_public');

        [$old, $new] = AdminLog::diff($voucher, array_keys($data), $data);
        $voucher->update($data);
        AdminLog::record($request->user(), 'update', 'Voucher', $voucher->id, $old, $new, 'Ubah voucher template');

        return redirect()->route('office.vouchers.index')->with('status', 'Voucher template diperbarui.');
    }

    public function destroy(Request $request, Voucher $voucher): RedirectResponse
    {
        AdminLog::record($request->user(), 'delete', 'Voucher', $voucher->id, $voucher->only(['code', 'name', 'nominal']), null, 'Hapus voucher template');
        $voucher->delete();

        return redirect()->route('office.vouchers.index')->with('status', 'Voucher template dihapus.');
    }

    /**
     * Umpan pemilik 5 Des: picker penerima voucher — dropdown yang bisa diketik
     * nama/email, bisa pilih beberapa pelanggan (chips).
     */
    public function recipients(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['users' => []]);
        }

        $users = \App\Models\User::query()
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            })
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'name', 'email'])
            ->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])
            ->values();

        return response()->json(['users' => $users]);
    }

    /**
     * PRD 22.6: buat user_voucher dari template — masa berlaku dari valid_days.
     * Umpan pemilik 5 Des: input email pelanggan (bukan ID angka) — bisa lebih dari
     * satu, dipisah koma/spasi. Email yang tidak terdaftar dilewati dan dilaporkan.
     */
    public function issue(Request $request, Voucher $voucher): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:2000'],
        ]);

        return redirect()->route('office.vouchers.index')
            ->with('status', $this->issueToEmails($voucher, $data['email'], $request->user()) ?? 'Tidak ada pelanggan yang diterbitkan voucher.');
    }

    /**
     * Terbitkan voucher ke daftar email (koma/spasi/baris). Email tak terdaftar
     * dilewati & dilaporkan — tidak ada voucher terbuang setengah.
     */
    private function issueToEmails(Voucher $voucher, ?string $raw, ?User $actor): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $emails = collect(preg_split('/[,;\s]+/u', $raw) ?: [])
            ->map(fn ($e) => mb_strtolower(trim($e)))
            ->filter()->unique()->values();

        if ($emails->isEmpty()) {
            return null;
        }

        $users = \App\Models\User::query()
            ->whereIn('email', $emails->all())
            ->get(['id', 'email'])
            ->keyBy(fn ($u) => mb_strtolower($u->email));

        $issued = [];
        $missing = [];

        foreach ($emails as $email) {
            $user = $users->get($email);

            if (! $user) {
                $missing[] = $email;

                continue;
            }

            $userVoucher = UserVoucher::create([
                'user_id' => $user->id,
                'voucher_id' => $voucher->id,
                'status' => UserVoucher::STATUS_ACTIVE,
                // Kalender (umpan pemilik 5 Des): berakhir = batas pakai voucher
                // (endOfDay supaya tanggal terakhir masih bisa dipakai). Voucher
                // lama tanpa kalender tetap pakai valid_days.
                'expires_at' => $voucher->valid_until
                    ? $voucher->valid_until->copy()->endOfDay()
                    : ($voucher->valid_days ? now()->addDays($voucher->valid_days) : null),
            ]);

            AdminLog::record($actor, 'create', 'UserVoucher', $userVoucher->id, null, [
                'user_id' => $user->id,
                'email' => $user->email,
                'voucher_id' => $voucher->id,
                'expires_at' => (string) $userVoucher->expires_at,
            ], 'Issue voucher '.$voucher->code);

            $issued[] = $user->email;
        }

        $pesan = $issued !== []
            ? 'Voucher diterbitkan ke '.count($issued).' pelanggan: '.implode(', ', $issued).'.'
            : 'Tidak ada pelanggan yang diterbitkan voucher.';

        if ($missing !== []) {
            $pesan .= ' Email tidak ditemukan: '.implode(', ', $missing).'.';
        }

        return $pesan;
    }

    /**
     * Cabut voucher dari user — hanya untuk voucher yang BELUM dipakai di order
     * (keputusan pemilik 28 Nov: ala "restrict" WooCommerce; voucher yang sudah
     * dipakai tidak punya apa-apa untuk dicabut, dan barisnya harus tetap ada
     * supaya refund FP bisa mengembalikannya + riwayat tidak hilang).
     */
    public function revoke(Request $request, UserVoucher $userVoucher): RedirectResponse
    {
        if ($userVoucher->order_id !== null) {
            return back()->with('error', 'Voucher ini sudah dipakai di order dan tidak bisa dicabut.');
        }

        AdminLog::record($request->user(), 'delete', 'UserVoucher', $userVoucher->id, $userVoucher->only(['user_id', 'voucher_id', 'status']), null, 'Cabut user_voucher');
        $userVoucher->delete();

        return redirect()->route('office.vouchers.index')->with('status', 'User voucher dicabut.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVoucher(Request $request, ?Voucher $voucher = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:40', $voucher ? 'unique:vouchers,code,'.$voucher->id : 'unique:vouchers,code'],
            // Umpan pemilik 5 Des: kolom Nama dihapus — kode voucher cukup.
            'type' => ['nullable', 'string', 'max:20'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'min_belanja' => ['nullable', 'numeric', 'min:0'],
            // Kalender masa berlaku (umpan pemilik 5 Des). Voucher lama masih
            // boleh kirim valid_days (fallback), form baru tidak memakainya.
            'valid_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', function ($attribute, $value, $fail) use ($request) {
                $from = $request->input('valid_from');
                if ($from && strtotime((string) $value) < strtotime((string) $from)) {
                    $fail('Tanggal berakhir harus sama dengan atau setelah tanggal mulai.');
                }
            }],
            'is_public' => ['nullable', 'boolean'],
        ]);
    }
}
