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
