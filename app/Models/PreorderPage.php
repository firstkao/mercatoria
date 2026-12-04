<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PreorderPage extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'content',
        'meta_description',
        'status',
    ];

    /** Struktur galeri JSON (v3); null bila konten bukan galeri. */
    public function gallery(): ?array
    {
        $decoded = json_decode((string) $this->content, true);

        return is_array($decoded) && ($decoded['v'] ?? 0) === 3 ? $decoded : null;
    }

    /** Tanggal selesai preorder (Y-m-d) dari ketentuan bonus; null bila tidak diisi. */
    public function endDate(): ?string
    {
        $gallery = $this->gallery();
        $end = $gallery['bonus']['end'] ?? null;

        return is_string($end) && $end !== '' ? $end : null;
    }

    /** Lewat tanggal selesai (Asia/Jakarta) — halaman dianggap tidak ada. */
    public function isExpired(): bool
    {
        $end = $this->endDate();

        return $end !== null && now('Asia/Jakarta')->toDateString() > $end;
    }
}
