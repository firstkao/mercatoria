<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderStatusLog;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentProofAdminNotification;
use App\Services\Admin\AdminNotificationService;
use App\Services\SplitBox\SplitBoxService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PaymentProofService
{
    /**
     * Simpan bukti bayar (PRD 17.9–17.10) di storage privat + kunci form 1x.
     *
     * @throws ValidationException
     */
    public function upload(Order $order, UploadedFile $file, User $user, OrderStatusService $statuses): Payment
    {
        $isPenalty = $order->status === OrderStatus::MenungguDenda->value;

        if (! $isPenalty && $order->status !== OrderStatus::MenungguPembayaran->value) {
            throw ValidationException::withMessages([
                'proof' => 'Upload bukti hanya untuk pesanan berstatus Menunggu Pembayaran atau Menunggu Denda.',
            ]);
        }

        $alreadyUploaded = $order->payments()
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_VERIFIED])
            ->exists();

        if ($alreadyUploaded) {
            throw ValidationException::withMessages([
                'proof' => 'Bukti bayar sudah pernah diunggah.',
            ]);
        }

        if (! $isPenalty) {
            app(SplitBoxService::class)->assertOrderPairsValid($order);
        }

        $paymentType = match (true) {
            $isPenalty => Payment::TYPE_PENALTY,
            $order->scheme === 'fp' => Payment::TYPE_FULL,
            default => Payment::TYPE_DP,
        };
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        // Nama file PRD 17.9: {no_order} - {tipe_pembayaran} - {metode_pembayaran}.ext
        $filename = sprintf('%s - %s - %s.%s', $order->no_order, $paymentType, $order->payment_method, $extension);

        // Disk 'local' = storage/app/private — tidak publik (PRD 17.7 / keamanan file).
        $path = $file->storeAs('payment-proofs', $filename, 'local');

        // Payment + timeline dalam SATU transaksi: kalau status gagal, Payment ikut
        // rollback — tidak ada Payment PENDING yatim yang mengunci upload berikutnya.
        $payment = DB::transaction(function () use ($order, $paymentType, $path, $isPenalty, $statuses, $user): Payment {
            // Race-condition guard (catatan production #5): pemeriksaan read-then-write
            // dijalankan SETELAH row lock order — dua upload bersamaan terserialisasi;
            // yang kedua melihat Payment PENDING milik yang pertama dan tertolak.
            Order::query()->whereKey($order->id)->lockForUpdate()->first();

            $alreadyUploaded = $order->payments()
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_VERIFIED])
                ->exists();

            if ($alreadyUploaded) {
                throw ValidationException::withMessages([
                    'proof' => 'Bukti bayar sudah pernah diunggah.',
                ]);
            }

            $payment = Payment::create([
                'order_id' => $order->id,
                'type' => $paymentType,
                'method' => $order->payment_method,
                'amount' => $isPenalty ? $order->penalty_amount : $order->tagihan_web,
                'file_path' => $path,
                'status' => Payment::STATUS_PENDING,
                'uploaded_at' => now(),
            ]);

            // Bukti denda (PRD 51.1) tidak mengunci slot Split Box — status tetap Menunggu Denda.
            if ($isPenalty) {
                return $payment;
            }

            // PRD 49.6–49.7: kunci slot Split Box SEBELUM status Ditahan (sinkron, atomik).
            // Gagal → order batal otomatis slot_sold → forfeit koin/voucher (pintu (e)).
            $locked = app(SplitBoxService::class)->lockSlotsForOrder($order);

            if (! $locked) {
                $order->update(['cancel_reason' => Order::CANCEL_SLOT_SOLD]);

                $statuses->changeStatus($order, OrderStatus::PembayaranGagal, 'system', 'slot_sold');

                return $payment;
            }

            // Dua baris timeline: event upload oleh user, lalu status oleh sistem.
            // Tanpa note di baris status — event "Mengunggah Bukti Bayar" di atasnya
            // sudah menjelaskan; note "Bukti bayar diunggah" di baris status malah
            // terbaca nyeleneh (umpan pemilik 4 Des).
            $statuses->recordEvent($order, OrderStatusLog::CODE_PAYMENT_PROOF_UPLOADED, $user);
            // Dipicu pelanggan sendiri (unggah bukti) — tanpa email status
            // (umpan pemilik 12 Des; aturan sama dengan transisi actor user).
            $statuses->changeStatus($order, OrderStatus::Ditahan, 'system', null, false);

            return $payment;
        });

        // Notifikasi pasca-commit. Tiap channel punya try/catch sendiri: kalau SMTP
        // gagal, bell admin (DB) tetap jalan. Error cukup di-log, upload tetap sukses.
        // Setting notif_admin_bukti_bayar (menu Settings) menyalakan/mematikan semua
        // kanal notif bukti bayar — sebelumnya toggle ini pajangan (tidak pernah dibaca).
        if ((bool) setting('notif_admin_bukti_bayar', true)) {
            try {
                Notification::send(
                    User::admins()->get(),
                    new PaymentProofAdminNotification($order, $payment)
                );
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                Notification::route('mail', (string) setting('email_cs', 'cs@mercatoria.id'))
                    ->notify(new PaymentProofAdminNotification($order, $payment));
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                app(AdminNotificationService::class)->notify(
                    'bukti_bayar',
                    'Bukti bayar #'.$order->no_order.' menunggu verifikasi',
                    '/office/orders/'.$order->no_order
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $payment;
    }
}
