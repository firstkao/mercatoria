<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Services\User\CheckInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Absen harian (check-in) — PRD backlog: +1 koin per hari, bonus +3 di hari ke-7.
 * Route POST (bukan GET) agar absen tidak bisa dipicu lewat URL; idempotensi di
 * CheckInService (unique user+tanggal), jadi dobel-klik aman.
 */
class CheckInController extends Controller
{
    public function store(Request $request, CheckInService $service): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Akun yang belum verifikasi email tidak menerima benefit (keputusan
        // pemilik 8 Des 2026): absen + koin baru berlaku setelah verifikasi.
        if (! $user->hasVerifiedEmail()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Verifikasi email dulu untuk bisa absen dan dapat koin.'], 403);
            }

            return redirect()
                ->route('dashboard')
                ->with('error', 'Verifikasi email dulu untuk bisa absen dan dapat koin.');
        }

        $isReseller = Customer::query()
            ->where('user_id', $user->id)
            ->whereNotIn('reseller_status', ['none'])
            ->whereNotNull('reseller_status')
            ->exists();

        if ($isReseller) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Absen harian tidak tersedia untuk akun Sócio.'], 403);
            }

            return redirect()->route('dashboard')
                ->with('error', 'Absen harian tidak tersedia untuk akun Sócio.');
        }

        $result = $service->checkIn($user);

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        // Fallback tanpa JS (form biasa): kembali ke dashboard dengan flash.
        return redirect()
            ->route('dashboard')
            ->with('checkin_flash', $result['already']
                ? 'Kamu sudah absen hari ini.'
                : 'Absen berhasil — kamu dapat +'.$result['gained'].' koin!');
    }
}
