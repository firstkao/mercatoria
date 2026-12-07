<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    /** Slug halaman statis yang punya route tetap (loop di routes/web.php).
     * Sumber tunggal untuk routing + footer “Jelajahi”: tambah slug di sini
     * (plus row CMS lewat seeder/admin) dan footer ikut keisi otomatis. */
    public const STATIC_SLUGS = [
        'tentang-kami',
        'faq',
        'cara-belanja',
        'tnc',
        'kebijakan-privasi',
        'blacklist',
        // 'reseller' TIDAK lagi CMS statis — dipakai halaman program Sócio
        // (PRD §52 v4.20, ResellerController) yang mendaftar rute /reseller.
    ];

    protected $fillable = [
        'title',
        'slug',
        'content',
        'meta_description',
        'status',
    ];
}
