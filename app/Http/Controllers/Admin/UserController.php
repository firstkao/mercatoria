<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AdminLog;
use App\Models\Spammer;
use App\Models\User;
use App\Models\VisitorTracking;
use App\Services\User\ResellerService;
use App\Services\User\UserNotificationService;
use App\Services\User\UserStateService;
use App\Services\UsersImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = (string) $request->query('q', '');

        $users = User::query()
            ->with('customer:user_id,current_state,tier')
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(fn ($sub) => $sub->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('no_hp', 'like', $like));
            })
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $blocked = Spammer::query()
            ->where('status', Spammer::STATUS_BLOCKED)
            ->where(fn ($query) => $query->whereIn('email', $users->pluck('email'))
                ->orWhereIn('no_hp', $users->pluck('no_hp')->filter()))
            ->get(['email', 'no_hp']);

        $blockedUserIds = $users
            ->filter(fn (User $user) => $blocked->contains(fn (Spammer $spammer) => $spammer->email === $user->email
                || ($user->no_hp !== null && $spammer->no_hp === $user->no_hp)))
            ->pluck('id')
            ->all();

        return view('admin.users.index', [
            'users' => $users,
            'q' => $q,
            'blockedUserIds' => $blockedUserIds,
        ]);
    }

    /**
     * Ekspor CSV arsip customer — header bahasa Indonesia yang sama dengan
     * format impor WooCommerce, jadi hasil ekspor bisa diimpor ulang
     * langsung. Mengikuti kata kunci pencarian yang sedang aktif.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $q = (string) $request->query('q', '');

        AdminLog::record($request->user(), 'read', 'User', null, null, ['q' => $q], 'Ekspor arsip customer (CSV)');

        return response()->streamDownload(function () use ($q): void {
            $out = fopen('php://output', 'w');

            // BOM UTF-8: tanpa ini Excel Windows merusak huruf beraksen.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['nama', 'email', 'mendaftar', 'nomor telepon penagihan', 'provinsi', 'kota', 'kode pos']);

            User::query()
                ->orderBy('id')
                ->when($q !== '', function ($query) use ($q) {
                    $like = '%'.$q.'%';
                    $query->where(fn ($sub) => $sub->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('no_hp', 'like', $like));
                })
                ->chunk(200, function ($users) use ($out): void {
                    foreach ($users as $user) {
                        fputcsv($out, [
                            $user->name,
                            $user->email,
                            optional($user->email_verified_at)->format('Y-m-d H:i:s'),
                            (string) $user->no_hp,
                            (string) $user->provinsi,
                            (string) $user->kota,
                            (string) $user->kode_pos,
                        ]);
                    }
                });

            fclose($out);
        }, 'pengguna-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Impor arsip customer via UI (CSV export WooCommerce) — logika sama dengan
     * perintah `users:import`, tinggal di UsersImportService. Pilih berkas,
     * langsung diproses: idempoten by email, tanpa menghapus siapa pun.
     */
    public function importCsv(Request $request, UsersImportService $service): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:8192'],
        ]);

        $rows = $service->readCsv($request->file('file')->getRealPath());
        if ($rows === []) {
            return back()->with('error', 'CSV kosong atau header tidak dikenali.');
        }

        $result = $service->importRows($rows);

        AdminLog::record($request->user(), 'create', 'User', null, null, $result['stats'], 'Impor arsip customer (CSV)');

        return redirect()->route('office.users.index')->with('status', $result['pesan']);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        // PRD 48.3: inject user lama — password & tgl lahir boleh kosong.
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['nullable', 'string', PasswordRule::defaults()],
            // Role saat CREATE: super_admin boleh memilih (keputusan desain — sebelumnya
            // dropdown create cuma Customer walau yang membuka super_admin); admin lain hanya customer.
            'role' => ['nullable', 'in:'.(auth()->user()->isSuperAdmin() ? 'crush,customer,admin,super_admin,assistant' : 'customer')],
            'tgl_lahir' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'no_hp' => ['required', 'regex:/^(?:\+?62|0)8[1-9][0-9]{6,11}$/'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kota' => ['required', 'string', 'max:100'],
            'kecamatan' => ['required', 'string', 'max:100'],
            // ID region ikut dari dropdown berantai (UX Edit Profil); null saat fallback input manual.
            'provinsi_id' => ['nullable', 'integer'],
            'kota_id' => ['nullable', 'integer'],
            'kecamatan_id' => ['nullable', 'integer'],
            'alamat' => ['required', 'string', 'max:500'],
            'kode_pos' => ['required', 'string', 'max:10'],
        ]);

        $data['no_hp'] = normalize_phone($data['no_hp']);
        $data['role'] = $data['role'] ?? User::ROLE_CUSTOMER;
        $role = $data['role'];
        // Password kosong → hash acak tak terpakai; user set via "Lupa Password" (PRD 48.4).
        $data['password'] = Hash::make($data['password'] ?? Str::random(40));
        $data['is_migrated'] = true;

        // role di luar $fillable — set eksplisit lewat forceFill.
        $user = User::create(Arr::except($data, 'role'));
        $user->forceFill(['role' => $role])->save();
        AdminLog::record($request->user(), 'create', 'User', $user->id, null, collect($data)->except('password')->all(), 'Tambah user (inject)');

        return redirect()->route('office.users.index')->with('status', 'User dibuat.');
    }

    /**
     * EPIC-03-22: kirim link reset password manual ke email user yang stuck.
     */
    public function forceResetPassword(Request $request, User $user): RedirectResponse
    {
        Password::sendResetLink(['email' => $user->email]);
        AdminLog::record($request->user(), 'force_reset_password', 'User', $user->id, null, null, 'Kirim link reset password manual');

        return redirect()->route('office.users.index')->with('status', 'Link reset password dikirim ke email user.');
    }

    /**
     * Keputusan pemilik 19 Des 2026: kuota view (Crush/Ex/ONS/Grace) bisa
     * dibuka kembali oleh admin, maksimal SEKALI per bulan kalender per akun.
     * Penjaga bulanan ada di UserStateService agar permintaan kedua ditolak.
     */
    public function resetViewQuota(Request $request, User $user, UserStateService $states): RedirectResponse
    {
        $back = $request->headers->get('referer') ?? route('office.users.edit', $user);

        $done = $states->resetQuota($user);

        if (! $done) {
            $period = $states->currentPeriod();

            return redirect()->to($back)
                ->with('error', "Kuota view {$user->name} sudah direset bulan ini ({$period}). Reset berikutnya baru bisa dilakukan bulan depan.");
        }

        AdminLog::record(
            $request->user(),
            'view_counter_reset',
            'User',
            $user->id,
            null,
            ['view_quota_period' => $states->currentPeriod()],
            'Reset kuota view produk (maks. 1x per bulan)'
        );

        app(UserNotificationService::class)->notify(
            $user,
            'view_quota_reset',
            'Kuota view produk kamu sudah direset',
            '/dashboard',
            'Kuota jelajah katalog kamu kembali penuh. Reset berikutnya baru bisa diminta bulan depan.'
        );

        return redirect()->to($back)
            ->with('status', "Kuota view {$user->name} berhasil direset.");
    }

    /**
     * EPIC-03-22: verifikasi email manual untuk user yang tidak bisa akses email.
     */
    public function forceVerifyEmail(Request $request, User $user): RedirectResponse
    {
        $user->forceFill(['email_verified_at' => now()])->save();

        // PRD §52.1 v4.21: verifikasi email adalah gerbang aktivasi Sócio —
        // jalur admin wajib sama dengan jalur user verifikasi sendiri
        // (temuan audit run-3: sebelumnya Sócio pending diam terus).
        $activated = app(ResellerService::class)->activateOnVerifiedEmail($user);
        if ($activated) {
            app(UserNotificationService::class)->notify(
                $user, 'reseller_status', 'Akun Sócio kamu aktif!', '/reseller',
                'Email terverifikasi — harga khusus Sócio sudah otomatis berlaku.'
            );
        }

        AdminLog::record($request->user(), 'force_verify_email', 'User', $user->id, ['email_verified_at' => null], ['email_verified_at' => (string) $user->email_verified_at], 'Verifikasi email manual');

        return redirect()->route('office.users.index')->with('status', 'Email user diverifikasi.');
    }

    /**
     * Hapus massal dari halaman Pengguna. Guard sama dengan destroy():
     * akun sendiri, super_admin, dan user berriwayat order dilewati (bukan menggagalkan semuanya).
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $deleted = 0;
        $skipped = [];
        $users = User::whereIn('id', $data['ids'])->get(['id', 'name', 'email', 'role']);

        foreach ($users as $user) {
            if ($user->is($request->user())) {
                $skipped[] = ['name' => $user->name, 'reason' => 'Akun Anda sendiri'];

                continue;
            }

            if ($user->isSuperAdmin()) {
                $skipped[] = ['name' => $user->name, 'reason' => 'Akun super_admin'];

                continue;
            }

            if ($user->orders()->exists()) {
                $skipped[] = ['name' => $user->name, 'reason' => 'Punya riwayat order'];

                continue;
            }

            AdminLog::record($request->user(), 'delete', 'User', $user->id, $user->only(['name', 'email', 'role']), null, 'Hapus massal pengguna');
            $user->delete();
            $deleted++;
        }

        return response()->json(['deleted' => $deleted, 'skipped' => $skipped]);
    }

    /**
     * PRD 22.6/7.10: hard delete akun — permanen, koin ikut terhapus, tidak bisa restore.
     * Ditolak bila user punya order (riwayat finansial tidak boleh lenyap, orders FK cascade).
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['delete' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($user->isSuperAdmin()) {
            return back()->withErrors(['delete' => 'Akun super_admin tidak dapat dihapus.']);
        }

        if ($user->orders()->exists()) {
            return back()->withErrors(['delete' => 'User memiliki riwayat order dan tidak dapat dihapus.']);
        }

        AdminLog::record($request->user(), 'delete', 'User', $user->id, $user->only(['name', 'email', 'role']), null, 'Hard delete user');
        $user->delete();

        return redirect()->route('office.users.index')->with('status', 'User dihapus permanen.');
    }

    /**
     * PRD 10.6: Forever Delete — HANYA user di spammer list.
     * Konfirmasi keras = email user; data spammers tetap aktif selamanya.
     */
    public function foreverDelete(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'confirmation' => ['required', 'string'],
        ]);

        if (! (bool) setting('forever_delete_enabled', true)) {
            return back()->withErrors(['confirmation' => 'Forever Delete sedang dinonaktifkan.']);
        }

        if ($user->isSuperAdmin() || $user->is($request->user())) {
            return back()->withErrors(['confirmation' => 'Akun super_admin atau akun Anda sendiri tidak dapat dihapus.']);
        }

        // Hanya identitas yang BENAR-BENAR terblokir (bukan baris watchlist —
        // audit ronde 8: strike purge Sócio membuat baris watchlist yang tidak
        // memblokir apa pun, jadi bukan dasar Forever Delete).
        $inSpammerList = Spammer::where('email', $user->email)
            ->where('status', Spammer::STATUS_BLOCKED)
            ->exists();

        if (! $inSpammerList) {
            return back()->withErrors(['confirmation' => 'Forever Delete hanya untuk user di spammer list.']);
        }

        if ($data['confirmation'] !== $user->email) {
            return back()->withErrors(['confirmation' => 'Konfirmasi harus persis berupa email user.']);
        }

        if ($user->orders()->exists()) {
            return back()->withErrors(['confirmation' => 'User memiliki riwayat order dan tidak dapat dihapus.']);
        }

        AdminLog::record($request->user(), 'forever_delete', 'User', $user->id, $user->only(['name', 'email', 'role']), null, 'Forever Delete (data spammer tetap)');
        $user->delete();

        return redirect()->route('office.users.index')->with('status', 'Akun dihapus permanen; data spammer tetap aktif.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'visit' => $this->visitSourceFor($user),
        ]);
    }

    /**
     * PRD 12/22.6: referral_source + landing_page kunjungan pertama user.
     *
     * @return array{source: ?string, landing_page: ?string}
     */
    private function visitSourceFor(User $user): array
    {
        $visit = VisitorTracking::where('user_id', $user->id)->oldest('id')->first();

        return [
            'source' => $visit?->source,
            'landing_page' => $visit?->landing_page,
        ];
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Keputusan desain: alamat & profil ikut dikonfigurasi admin.
        if (isset($data['no_hp'])) {
            $data['no_hp'] = normalize_phone($data['no_hp']);
        }

        [$old, $new] = AdminLog::diff($user, ['name', 'email', 'role', 'tgl_lahir', 'no_hp', 'provinsi', 'kota', 'kecamatan', 'kode_pos', 'alamat'], $data);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $role = $data['role'] ?? null;

        $user->update(Arr::except($data, 'role'));

        // role di luar $fillable — set eksplisit lewat forceFill.
        if ($role !== null && $role !== $user->role) {
            $user->forceFill(['role' => $role])->save();
        }
        AdminLog::record($request->user(), 'update', 'User', $user->id, $old, $new, 'Ubah user');

        return redirect()->route('office.users.index')->with('status', 'User diperbarui.');
    }
}
