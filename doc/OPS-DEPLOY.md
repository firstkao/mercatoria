# OPS — Deploy & Lingkungan

## Peringatan: repo berada di dalam folder OneDrive

Repo ini ada di `C:\Users\BayuD\OneDrive\Documents\GitHub\v2\mercatoria`, yaitu
folder yang disinkronkan OneDrive. Seluruh direktori mewarisi ACL berikut:

```
Everyone:(I)(CI)(DENY)(DC)              # deny Delete Child
S-1-4-724248088-64826147:(I)(OI)(CI)(W,D,DC)
NT AUTHORITY\SYSTEM:(I)(OI)(CI)(F)
BUILTIN\Administrators:(I)(OI)(CI)(F)
FIRSTKAO\FirstKao:(I)(OI)(CI)(F)        # akun Windows user sendiri
Mandatory Label\Low Mandatory Level:(I)(OI)(CI)(NW)
```

`DENY(DC)` memblokir penghapusan entry child, bukan penulisan. Akibat yang sudah
teramati:

- **Delete-pending.** File yang gagal dihapus tertahan di status delete-pending:
  namanya tidak bisa dipakai lagi (create/rename ditolak `Access denied`)
  walaupun direktori tampak kosong dan tidak ada baris lain di `dir /a`.
  Pernah terjadi pada `app/Services/Payment/RefundService.php` — file sempat
  "hilang" dari working tree, lalu muncul kembali setelah OneDrive rehidrasi
  dari cloud.
- **Commit race.** Sinkronisasi OneDrive dan sesi/device lain dapat mengubah
  working tree di antara dua perintah. Klaim "file rogue" bisa berasal dari
  `FIRSTKAO\FirstKao` sendiri lewat sesi/device yang lupa dilacak, bukan dari
  proses asing. Beberapa commit di repo ini dibuat oleh sesi lain saat
  pekerjaan lain sedang berjalan.

### Sebelum production

- Bersihkan ACL warisan `DENY(DC)`, **atau**
- pindahkan repo keluar dari folder OneDrive.

Keputusan ini milik user, bukan agent. **Jangan** mengubah ACL secara otomatis,
dan jangan memindahkan repo tanpa persetujuan.

### Server lokal (status 27 Nov 2026)

Aplikasi masih berjalan di **server lokal Windows** (HTTP, `http://localhost:8000`), belum di VPS. Checklist go-live berikut **tetap untuk saat pindah VPS**; untuk lokal, semua yang bisa sudah dipenuhi:

| Checklist VPS | Status lokal |
|---|---|
| `SESSION_SECURE_COOKIE=true` (butuh HTTPS) | ✖ belum relevan — `.env` lokal eksplisit `false` (HTTP; kalau true, browser drop cookie sesi). Ubah saat VPS + HTTPS |
| Cron di server | ✖ **dikerjakan di VPS saja** (keputusan pemilik 29 Nov). Padanan lokal sempat terpasang (Task Scheduler "Mercatoria Schedule" + `scripts/local-schedule.bat`, 19 command terverifikasi via `artisan schedule:list`) lalu **dihapus sendiri oleh pemilik** karena mengganggu di lokal — script ikut dibuang dari repo. Saat pindah VPS pasang cron standar: `* * * * * cd /var/www/mercatoria && php artisan schedule:run >> /dev/null 2>&1` |
| Verifikasi 17+ key settings | ✅ `ensureDefaultSettings` dijalankan; 113 key di DB lokal lengkap (termasuk `ga4_measurement_id` + `ga4_api_secret`, masih kosong — diisi saat kredensial GA4 tersedia); key sisa `note_to_customer_max_chars` (dead data D8) dihapus |
| Protokol konkurensi Split Box di VPS | ✅ versi otomatis lokal: `SplitBoxFifoSchemaTest` + `OrderNumberTest` hijau di MySQL (12/12) — protokol manual 20x tetap berlaku sekali di VPS nanti |
| `ga4_measurement_id` + `ga4_api_secret` produksi | ✖ menunggu kredensial GA4 dari pemilik |

## Verifikasi konkurensi Split Box (sekali sebelum go-live, di MySQL produksi)

Serialisasi `lockForUpdate + orderBy('id')` tidak bisa dibuktikan oleh unit test
(sqlite in-memory per test, single-thread). Yang bisa dijalankan sekali di VPS:

1. Siapkan produk split box dengan 1 kloter, 1 slot, `qty_total = 1`.
2. Dua user masing-masing buat pesanan untuk slot yang sama (dua cart).
3. Dua sesi `php artisan tinker` (atau dua terminal), masing-masing jalankan
   `app(App\Services\SplitBox\SplitBoxService::class)->lockSlotsForOrder(Order::where('no_order', '...')->first())`
   dikejutkan bersamaan (satu terminal kirim diikuti terminal lain < 100 ms).
4. Harapan: tepat satu terminal `true` (qty_taken = 1), satu `false`;
   tidak ada `qty_taken = 2`. Ulangi 20× untuk keyakinan.
5. Bila pernah dobel: cek isolation level MySQL (wajib `REPEATABLE READ` atau
   `READ COMMITTED` + `FOR UPDATE` aktif) dan pastikan semua query alokasi
   memakai `orderBy('id')` sebelum `lockForUpdate()`.
