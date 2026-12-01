<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreorderPageFormRequest;
use App\Models\AdminLog;
use App\Models\PreorderPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PreorderPageController extends Controller
{
    /** Pre-order memakai satu halaman tetap (single-page builder ala Elementor). */
    public const SINGLE_SLUG = 'preorder-baru';

    public const SINGLE_TITLE = 'Pre-order Baru';

    /** Tidak ada daftar halaman: index langsung menampilkan editor halaman tunggal. */
    public function index(): View
    {
        return $this->edit($this->singlePage());
    }

    public function create(): View
    {
        return $this->edit($this->singlePage());
    }

    public function edit(PreorderPage $preorderPage): View
    {
        $gallery = json_decode((string) $preorderPage->content, true);
        $peTitle = is_array($gallery) && ($gallery['v'] ?? 0) === 2 ? (string) ($gallery['title'] ?? '') : '';

        return view('admin.preorder.form', ['preorderPage' => $preorderPage, 'peTitle' => $peTitle]);
    }

    public function store(PreorderPageFormRequest $request): RedirectResponse
    {
        $page = $this->singlePage();
        $data = $this->payload($request);

        $page->fill($data)->save();

        AdminLog::record($request->user(), 'update', 'PreorderPage', $page->id, null, $data, 'Simpan halaman preorder');

        return redirect()->route('office.preorder.edit', $page)->with('status', 'Halaman preorder disimpan.');
    }

    public function update(PreorderPageFormRequest $request, PreorderPage $preorderPage): RedirectResponse
    {
        $data = $this->payload($request);

        [$old, $new] = AdminLog::diff($preorderPage, ['content', 'meta_description', 'status'], $data);
        $preorderPage->fill($data)->save();
        AdminLog::record($request->user(), 'update', 'PreorderPage', $preorderPage->id, $old, $new, 'Ubah halaman preorder');

        return redirect()->route('office.preorder.edit', $preorderPage)->with('status', 'Halaman preorder diperbarui.');
    }

    /** Satu baris halaman pre-order; dibuat otomatis kalau belum ada. */
    private function singlePage(): PreorderPage
    {
        return PreorderPage::firstOrCreate(
            ['slug' => self::SINGLE_SLUG],
            [
                'title' => self::SINGLE_TITLE,
                'content' => null,
                'status' => 'draft',
            ]
        );
    }

    /**
     * Title & slug tidak lagi dari form (halaman tunggal), selalu dipaksa di sini.
     * Konten galeri (JSON v2 dari editor baru) dikanonikalisasi ulang di server:
     * hanya path preorder/* yang lolos, struktur dibangun ulang agar HTML/JSON
     * di kolom content selalu bersih walau request dipalsukan.
     *
     * @return array<string, mixed>
     */
    private function payload(PreorderPageFormRequest $request): array
    {
        $data = $request->validated();
        $data['title'] = self::SINGLE_TITLE;
        $data['slug'] = self::SINGLE_SLUG;

        if (array_key_exists('content', $data) && filled($data['content'])) {
            $decoded = json_decode((string) $data['content'], true);

            if (is_array($decoded)) {
                $data['content'] = (string) json_encode($this->canonicalGallery($decoded), JSON_UNESCAPED_SLASHES);
            } else {
                // Konten lama era GrapesJS (HTML) — tetap disaring profil preorder.
                $data['content'] = clean_html((string) $data['content'], 'preorder');
            }
        }

        return $data;
    }

    /**
     * Bangun ulang struktur galeri dari input editor: title, banner, baris 1–5
     * kolom. Path di luar preorder/ atau berisi traversal ditolak.
     *
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    private function canonicalGallery(array $decoded): array
    {
        $out = [
            'v' => 2,
            'title' => mb_substr(trim((string) ($decoded['title'] ?? '')), 0, 120),
            'banner' => null,
            'rows' => [],
        ];

        if (is_string($decoded['banner'] ?? null) && $decoded['banner'] !== '') {
            $out['banner'] = $this->preorderPath((string) $decoded['banner']);
        }

        foreach ((array) ($decoded['rows'] ?? []) as $row) {
            if (! is_array($row) || count($out['rows']) >= 80) {
                continue;
            }

            $cols = min(5, max(1, (int) ($row['cols'] ?? 3)));
            $images = [];
            foreach ((array) ($row['images'] ?? []) as $image) {
                if (count($images) >= $cols) {
                    break;
                }
                $images[] = is_string($image) && $image !== '' ? $this->preorderPath($image) : null;
            }
            while (count($images) < $cols) {
                $images[] = null;
            }
            $out['rows'][] = ['cols' => $cols, 'images' => $images];
        }

        return $out;
    }

    /** Path gambar galeri: wajib di bawah preorder/ dan sederhana (tanpa traversal). */
    private function preorderPath(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if (! preg_match('#^preorder/[A-Za-z0-9._-]+$#', $path)) {
            throw ValidationException::withMessages([
                'content' => "Path gambar tidak sah: {$path}",
            ]);
        }

        return $path;
    }
}
