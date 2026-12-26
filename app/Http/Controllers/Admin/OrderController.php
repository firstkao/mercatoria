<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\OrderStatusLog;
use App\Models\User;
use App\Models\VisitorTracking;
use App\Services\Order\InvoiceDataService;
use App\Services\Order\LatePenaltyService;
use App\Services\Order\OrderStatusService;
use App\Services\Order\RajaOngkirService;
use App\Services\Seo\Ga4EventService;
use App\Services\User\UserTierService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(private OrderStatusService $statuses) {}

    public function index(Request $request): View
    {
        [$sort, $direction] = $this->resolveSort((string) $request->query('sort', 'id:desc'));

        $orders = Order::with('user.customer')
            ->withCount('items')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->query('q');
                $q->where(function ($w) use ($term) {
                    $w->where('no_order', 'like', "%{$term}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('m'), function ($q) use ($request) {
                $month = (string) $request->query('m');

                if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                    $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
                    $q->whereBetween('created_at', [$start, $start->copy()->endOfMonth()]);
                }
            })
            ->orderBy($sort, $direction)
            ->paginate(30)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statusCounts' => Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'statusTabs' => [
                'menunggu_pembayaran' => 'Menunggu Pembayaran',
                'pembayaran_diterima' => 'Pembayaran Diterima',
                'sedang_diproses' => 'Diproses',
                'sampai_wh_china' => 'WH China',
                'dikirim_ke_indonesia' => 'Dikirim',
                'bea_cukai' => 'Bea Cukai',
                'sampai_wh_indonesia' => 'WH Indonesia',
                'sedang_dikemas' => 'Dikemas',
                'sedang_dikirim' => 'Dikirim',
                'selesai' => 'Selesai',
                'pembayaran_gagal' => 'Gagal',
                'dana_dikembalikan' => 'Refund',
                'hangus' => 'Hangus',
            ],
            'bulkStatuses' => $this->bulkTransitionOptions(),
        ]);
    }

    /**
     * sort dikirim sebagai "kolom:arah" (mis. total:desc). Kolom dibatasi whitelist
     * supaya parameter GET tidak bisa jadi injeksi ORDER BY.
     *
     * @return array{0: string, 1: string}
     */
    private function resolveSort(string $sort): array
    {
        [$column, $direction] = array_pad(explode(':', $sort, 2), 2, 'desc');

        return [
            in_array($column, ['id', 'created_at', 'total'], true) ? $column : 'id',
            $direction === 'asc' ? 'asc' : 'desc',
        ];
    }

    /**
     * Ekspor CSV daftar order — mengikuti filter yang sedang aktif
     * (status, kata kunci, bulan) persis seperti yang tampil di tabel.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        [$sort, $direction] = $this->resolveSort((string) $request->query('sort', 'id:desc'));

        AdminLog::record($request->user(), 'read', 'Order', null, null, $request->only(['status', 'q', 'm']), 'Ekspor order (CSV)');

        return response()->streamDownload(function () use ($request, $sort, $direction): void {
            $out = fopen('php://output', 'w');

            // BOM UTF-8: tanpa ini Excel Windows merusak huruf beraksen.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['no_order', 'tanggal', 'customer', 'email', 'status', 'metode_bayar', 'total', 'jumlah_item']);

            Order::query()
                ->with('user')
                ->withCount('items')
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
                ->when($request->filled('q'), function ($q) use ($request) {
                    $term = $request->query('q');
                    $q->where(function ($w) use ($term) {
                        $w->where('no_order', 'like', "%{$term}%")
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"));
                    });
                })
                ->when($request->filled('m'), function ($q) use ($request) {
                    $month = (string) $request->query('m');

                    if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
                        $q->whereBetween('created_at', [$start, $start->copy()->endOfMonth()]);
                    }
                })
                ->orderBy($sort, $direction)
                ->chunk(200, function ($orders) use ($out): void {
                    foreach ($orders as $order) {
                        fputcsv($out, [
                            $order->no_order,
                            optional($order->created_at)->format('Y-m-d H:i:s'),
                            (string) optional($order->user)->name,
                            (string) optional($order->user)->email,
                            $order->status,
                            (string) $order->payment_method,
                            $order->total,
                            $order->items_count,
                        ]);
                    }
                });

            fclose($out);
        }, 'order-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Opsi bulk action = gabungan semua status tujuan yang sah di state machine,
     * jadi tidak ada pilihan yang pasti gagal.
     *
     * @return array<string, string>
     */
    private function bulkTransitionOptions(): array
    {
        $targets = [];

        foreach (OrderStatus::transitions() as $destinations) {
            foreach ($destinations as $status) {
                $targets[$status] = order_status_label($status);
            }
        }

        asort($targets);

        return $targets;
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id() || auth()->user()->role === 'admin', 403);

        $order->load(['items.snapshot', 'payments', 'statusLogs', 'user.customer', 'userVoucher.voucher']);

        $visit = VisitorTracking::where('user_id', $order->user_id)->oldest('id')->first();

        // Agregat pelanggan: pesanan menunggu pembayaran tidak dihitung (ala WooCommerce).
        $customerOrders = $order->user?->orders()
            ->where('status', '!=', OrderStatus::MenungguPembayaran->value);

        return view('admin.orders.show', [
            'order' => $order,
            // Pilihan customer untuk "Ganti Customer" — sama seperti halaman inject.
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'visit' => [
                'source' => $visit?->source,
                'landing_page' => $visit?->landing_page,
            ],
            'customerStats' => [
                'orders_count' => $customerOrders ? $customerOrders->count() : 0,
                'total_spent' => $customerOrders ? (float) $customerOrders->sum('total') : 0.0,
            ],
            // PRD 18.2: tombol WA kontekstual per status barang.
            'waAction' => $this->waActionFor($order),
        ]);
    }

    /**
     * Input/update nomor resi (tracking) untuk order kurir manual (JNE).
     * Notifikasi dikirim ke pembeli saat resi diisi.
     */
    public function updateTracking(Request $request, Order $order, RajaOngkirService $rajaOngkir): RedirectResponse
    {
        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'max:60'],
        ]);

        $order->update([
            'tracking_number' => trim($data['tracking_number']),
            'shipped_at' => now(),
        ]);

        // Notifikasi ke pembeli
        if ($order->user) {
            app(\App\Services\User\UserNotificationService::class)->notify(
                $order->user,
                'tracking_updated',
                'Resi pengiriman: '.$data['tracking_number'],
                '/profile/orders/'.$order->no_order
            );
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Nomor resi berhasil disimpan.');
    }

    /**
     * Ganti customer pemilik pesanan — jalur perbaikan data (pesanan injeksi/arsip
     * WooCommerce yang tertaut ke customer salah/kosong, Des 2026).
     * Koin tidak ikut (ledger saldo murni per user); tier kedua user dievaluasi
     * ulang karena total belanja mereka berubah. Alamat tidak ikut pindah —
     * admin menarik ulang lewat "Tarik dari Profil".
     */
    public function updateCustomer(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $newUserId = (int) $data['user_id'];

        if ($newUserId === $order->user_id) {
            return redirect()->route('office.orders.show', $order->no_order)
                ->with('status', 'Customer tidak berubah — pesanan sudah milik customer tersebut.');
        }

        $oldUserId = $order->user_id;
        $before = ['user_id' => $oldUserId, 'customer' => $order->user?->name];
        $order->update(['user_id' => $newUserId]);

        AdminLog::record($request->user(), 'update', 'Order', $order->id, $before, [
            'user_id' => $newUserId,
            'customer' => $order->user?->name,
        ], 'Ganti customer pesanan');

        // Tier mengikuti total belanja 12 bulan — kedua sisi terdampak dievaluasi ulang.
        $tiers = app(UserTierService::class);
        $tiers->applyTier($order->user);
        if ($oldUserId && ($oldUser = User::find($oldUserId))) {
            $tiers->applyTier($oldUser);
        }

        return redirect()->route('office.orders.show', $order->no_order)
            ->with('status', 'Customer pesanan diganti ke '.$order->user?->name.'. Alamat/No HP belum berubah — gunakan "Tarik dari Profil" bila perlu.');
    }

    /**
     * Adopsi WC (disesuaikan): tarik alamat & No HP terbaru dari profil customer —
     * admin tidak mengedit bebas, hanya menarik data terverifikasi user.
     */
    public function pullAddress(Request $request, Order $order): RedirectResponse
    {
        $user = $order->user;

        $before = $order->only(['shipping_address', 'shipping_phone']);

        $order->forceFill([
            'shipping_address' => $user->alamat,
            'shipping_phone' => $user->no_hp,
        ])->save();

        $after = $order->only(['shipping_address', 'shipping_phone']);

        if ($before === $after) {
            return redirect()->route('office.orders.show', $order)
                ->with('status', 'Alamat sudah sama dengan profil customer — tidak ada yang berubah.');
        }

        AdminLog::record($request->user(), 'update', 'Order', $order->id, $before, $after,
            'Tarik alamat terbaru dari profil customer');

        app(OrderStatusService::class)->recordEvent($order,
            OrderStatusLog::CODE_SHIPPING_PULLED, $request->user(),
            'Alamat & No HP ditarik dari profil customer');

        return redirect()->route('office.orders.show', $order)
            ->with('status', 'Alamat & No HP ditarik dari profil customer.');
    }

    /**
     * Hapus pesanan permanen. Item, pembayaran, refund & log ikut terhapus (cascade FK).
     */
    public function destroy(Request $request, Order $order): RedirectResponse
    {
        $noOrder = $order->no_order;

        $order->delete();

        AdminLog::record($request->user(), 'delete', 'Order', $order->id, ['no_order' => $noOrder], null, 'Hapus pesanan '.$noOrder);

        return redirect()->route('office.orders.index')->with('status', 'Pesanan '.$noOrder.' dihapus.');
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'no_orders' => ['required', 'array', 'min:1'],
            'no_orders.*' => ['string', 'exists:orders,no_order'],
        ]);

        $updated = 0;
        $skipped = 0;

        // Tanpa transaksi pembungkus: changeStatus sudah transaksional per order,
        // jadi satu baris yang transisinya tidak sah tidak membatalkan baris lain.
        foreach ($data['no_orders'] as $noOrder) {
            $order = Order::where('no_order', $noOrder)->first();

            if (! $order) {
                $skipped++;

                continue;
            }

            try {
                [$old, $new] = AdminLog::diff($order, ['status'], ['status' => $data['status']]);
                $this->statuses->changeStatus($order, $data['status'], 'admin', 'Bulk update status');
                AdminLog::record($request->user(), 'update', 'Order', $order->id, $old, $new, 'Bulk ubah status order');
                app(Ga4EventService::class)->track('admin_bulk_status_update', [
                    'no_order' => $order->no_order,
                    'to_status' => $data['status'],
                ]);
                $updated++;
            } catch (InvalidOrderTransitionException) {
                $skipped++;
            }
        }

        $message = $updated.' order diperbarui.';

        if ($skipped > 0) {
            $message .= ' '.$skipped.' dilewati karena transisi statusnya tidak sah.';
        }

        return redirect()->route('office.orders.index')->with('status', $message);
    }

    /**
     * PRD 51.1: "Buka Kunci via Denda".
     */
    public function unlockPenalty(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'penalty_amount' => ['nullable', 'integer', 'min:0'],
        ]);

        $before = ['status' => $order->status];
        app(LatePenaltyService::class)->unlockViaPenalty(
            $order,
            $request->user(),
            isset($data['penalty_amount']) ? (int) $data['penalty_amount'] : null
        );

        AdminLog::record($request->user(), 'update', 'Order', $order->id,
            $before, $order->fresh()->only(['status', 'penalty_amount']),
            'Buka Kunci via Denda');

        // PRD 38: admin event spesifik.
        app(Ga4EventService::class)->track('admin_late_penalty_unlock', [
            'no_order' => $order->no_order,
        ]);

        return redirect()->route('office.orders.show', $order)->with('status', 'Order dibuka via denda.');
    }

    /**
     * PRD 51.1: Hangus Permanen.
     */
    public function hangusPermanent(Request $request, Order $order): RedirectResponse
    {
        $before = ['status' => $order->status];
        app(LatePenaltyService::class)->markHangusPermanen($order, $request->user());

        AdminLog::record($request->user(), 'update', 'Order', $order->id,
            $before, ['status' => $order->fresh()->status],
            'Hangus Permanen');

        // PRD 38: admin event spesifik.
        app(Ga4EventService::class)->track('admin_hangus_permanent', [
            'no_order' => $order->no_order,
        ]);

        return redirect()->route('office.orders.show', $order)->with('status', 'Order ditetapkan Hangus Permanen.');
    }

    /**
     * PRD 18.8: Packing List PDF (admin only, tanpa alamat, baca dari snapshot).
     */
    public function packingList(Request $request, Order $order): Response
    {
        $order->load(['items.snapshot', 'user']);

        $pdf = Pdf::loadView('admin.orders.packing-list', ['order' => $order])->setPaper('a4');

        AdminLog::record($request->user(), 'download_packing_list', 'Order', $order->id, null, null, 'Download Packing List');

        // PRD 38: admin event spesifik.
        app(Ga4EventService::class)->track('admin_download_packing_list', [
            'no_order' => $order->no_order,
        ]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="packing-'.$order->no_order.'.pdf"',
        ]);
    }

    /**
     * Label pengiriman (tempel di bungkusan) — sengaja terpisah dari packing list:
     * di label ini alamat pembeli justru intinya, packing list tetap tanpa alamat.
     * Order kurir manual belum punya resi/tarif, jadi label hanya mencetak alamat
     * beku di order (bukan profil terkini).
     */
    public function shippingLabel(Request $request, Order $order): Response
    {
        $order->load(['items.snapshot', 'user']);

        $pdf = Pdf::loadView('admin.orders.shipping-label', ['order' => $order])->setPaper('a4');

        AdminLog::record($request->user(), 'download_shipping_label', 'Order', $order->id, null, null, 'Download Label Pengiriman');

        // PRD 38: admin event spesifik.
        app(Ga4EventService::class)->track('admin_download_shipping_label', [
            'no_order' => $order->no_order,
            'platform' => $order->platform,
        ]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="label-'.$order->no_order.'.pdf"',
        ]);
    }

    /**
     * PRD 18.7/22.6: Download Invoice PDF (baca dari snapshot).
     */
    public function invoice(Request $request, Order $order): Response
    {
        $order->load(['items.snapshot', 'user']);

        $pdf = Pdf::loadView('frontend.order.invoice', ['order' => $order]
            + app(InvoiceDataService::class)->derived($order))
            ->setPaper('a4');

        AdminLog::record($request->user(), 'download_invoice', 'Order', $order->id, null, null, 'Download Invoice');

        app(Ga4EventService::class)->track('admin_download_invoice', [
            'no_order' => $order->no_order,
        ]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$order->no_order.'.pdf"',
        ]);
    }

    /**
     * PRD 18.2: tombol WA kontekstual per status barang.
     *
     * @return array{digits: string, label: string, text: string}|null
     */
    private function waActionFor(Order $order): ?array
    {
        $digits = preg_replace('/\D/', '', (string) ($order->user->no_hp ?? ''));

        if (str_starts_with((string) $digits, '0')) {
            $digits = '62'.substr((string) $digits, 1);
        }

        // Pesanan kurir (JNE/J&T/Lion Parcel): semuanya serba sistem yang jalan,
        // customer sudah full bayar → tidak perlu tombol WA manual.
        if ($order->platform === Order::PLATFORM_MANUAL) {
            return null;
        }

        [$label, $text] = match ($order->status) {
            OrderStatus::SampaiWhIndonesia->value => [
                'WA: Barang Sampai WH Indonesia',
                'Halo '.$order->user->name.', kabar baik! Barang pesanan '.$order->no_order.' sudah sampai di gudang Indonesia. Kami akan segera memproses pengiriman/pelunasan berikutnya. Terima kasih! \U0001F64F',
            ],
            OrderStatus::MenungguPelunasanPengambilan->value => [
                'WA: Reminder Pelunasan & Pengambilan',
                'Halo '.$order->user->name.', pesanan '.$order->no_order.' sudah sampai Indonesia dan menunggu pelunasan & pengambilan. Yuk dilunasi & diambil sebelum tenggat agar tidak hangus. Info detail di halaman order Anda. \U0001F64F',
            ],
            OrderStatus::SedangDikirim->value => [
                'WA: Barang Sudah Dikirim',
                'Halo '.$order->user->name.', barang pesanan '.$order->no_order.' sudah kami serahkan ke kurir dan sedang dalam perjalanan. Mohon ditunggu ya. Terima kasih! \U0001F64F',
            ],
            default => [null, null],
        };

        if ($label === null || $digits === '') {
            return null;
        }

        return ['digits' => $digits, 'label' => $label, 'text' => $text];
    }
}
