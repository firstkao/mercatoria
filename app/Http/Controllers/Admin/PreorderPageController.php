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
        return view('admin.preorder.form', ['preorderPage' => $preorderPage]);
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

        [$old, $new] = AdminLog::diff($preorderPage, ['content', 'status'], $data);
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
     * Konten galeri (JSON v3 dari editor baru) dikanonikalisasi ulang di server:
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
     * Bangun ulang struktur galeri dari input editor: ketentuan bonus (nominal ¥,
     * maks item, mulai–selesai), banner, tahap minimum pembelian (1–5 foto + catatan
     * per foto). Path di luar preorder/ atau berisi traversal ditolak.
     *
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    private function canonicalGallery(array $decoded): array
    {
        $bonus = is_array($decoded['bonus'] ?? null) ? $decoded['bonus'] : [];

        $out = [
            'v' => 3,
            'bonus' => [
                'nominal' => max(0, (int) ($bonus['nominal'] ?? 0)),
                'items' => max(0, (int) ($bonus['items'] ?? 0)),
                'start' => $this->bonusDate($bonus['start'] ?? null),
                'end' => $this->bonusDate($bonus['end'] ?? null),
            ],
            'banner' => null,
            'tiers' => [],
        ];

        if (is_string($decoded['banner'] ?? null) && $decoded['banner'] !== '') {
            $out['banner'] = $this->preorderPath((string) $decoded['banner']);
        }

        foreach ((array) ($decoded['tiers'] ?? ($decoded['rows'] ?? [])) as $tier) {
            if (! is_array($tier) || count($out['tiers']) >= 80) {
                continue;
            }

            $cols = min(5, max(1, (int) ($tier['cols'] ?? 3)));
            $items = [];
            foreach ((array) ($tier['items'] ?? []) as $item) {
                if (count($items) >= $cols) {
                    break;
                }

                if (is_string($item) && $item !== '') {
                    // Format lama (string path) — tanpa catatan.
                    $items[] = ['img' => $this->preorderPath($item), 'note' => null];

                    continue;
                }

                if (! is_array($item)) {
                    $items[] = null;

                    continue;
                }

                $img = is_string($item['img'] ?? null) && $item['img'] !== ''
                    ? $this->preorderPath((string) $item['img'])
                    : null;
                $items[] = ['img' => $img, 'note' => $this->bonusNote($item['note'] ?? null)];
            }
            while (count($items) < $cols) {
                $items[] = null;
            }

            $out['tiers'][] = [
                'min' => max(0, (int) ($tier['min'] ?? 0)),
                'cols' => $cols,
                'items' => $items,
            ];
        }

        return $out;
    }

    /** Tanggal bonus (Y-m-d) atau null; string di luar format dibuang. */
    private function bonusDate(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date ? $date->format('Y-m-d') : null;
    }

    /** Catatan foto: teks polos pendek; HTML/atribut dibuang. */
    private function bonusNote(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $note = trim(strip_tags($value));

        return $note === '' ? null : mb_substr($note, 0, 120);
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
