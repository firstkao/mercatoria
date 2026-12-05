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
    /** Pre-order memakai satu halaman tetap (single-page builder). */
    public const SINGLE_SLUG = 'preorder-baru';

    public const SINGLE_TITLE = 'Pre-order Baru';

    /**
     * Umpan pemilik 5 Des: /office/preorder = DAFTAR blok banner (paket lengkap
     * banner + periode + bonusan + tahap minimum), diurut dari tanggal berakhir
     * terdekat. Status tiap blok dihitung dari tanggalnya.
     */
    public function index(): View
    {
        $page = PreorderPage::query()->first();

        $blocks = [];
        if ($page !== null) {
            $today = now('Asia/Jakarta')->toDateString();
            $blocks = $page->blocks();

            usort($blocks, function ($a, $b) use ($today) {
                $endA = $a['end'] ?? $today;
                $endB = $b['end'] ?? $today;

                return strcmp((string) $endA, (string) $endB);
            });
        }

        return view('admin.preorder.index', [
            'page' => $page,
            'blocks' => $blocks,
        ]);
    }

    public function create(): View
    {
        // Halaman tunggal belum ada — editor kosong, tersimpan lewat store().
        return view('admin.preorder.form', ['preorderPage' => null]);
    }

    public function edit(PreorderPage $preorderPage): View
    {
        return view('admin.preorder.form', ['preorderPage' => $preorderPage]);
    }

    public function store(PreorderPageFormRequest $request): RedirectResponse
    {
        $page = PreorderPage::firstOrCreate(
            ['slug' => self::SINGLE_SLUG],
            ['title' => self::SINGLE_TITLE, 'content' => null, 'status' => 'draft']
        );
        $data = $this->payload($request);

        $page->fill($data)->save();

        AdminLog::record($request->user(), 'update', 'PreorderPage', $page->id, null, $data, 'Simpan halaman preorder');

        return redirect()->route('office.preorder.index')->with('status', 'Halaman preorder disimpan.');
    }

    public function update(PreorderPageFormRequest $request, PreorderPage $preorderPage): RedirectResponse
    {
        $data = $this->payload($request);

        [$old, $new] = AdminLog::diff($preorderPage, ['content', 'status'], $data);
        $preorderPage->fill($data)->save();
        AdminLog::record($request->user(), 'update', 'PreorderPage', $preorderPage->id, $old, $new, 'Ubah halaman preorder');

        return redirect()->route('office.preorder.index')->with('status', 'Halaman preorder diperbarui.');
    }

    /**
     * Title & slug tidak dari form (halaman tunggal), selalu dipaksa di sini.
     * Konten blok (JSON v4 dari editor) dikanonikalisasi ulang di server:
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
                $data['content'] = (string) json_encode($this->canonicalBlocks($decoded), JSON_UNESCAPED_SLASHES);
            } else {
                // Konten lama era GrapesJS (HTML) — tetap disaring profil preorder.
                $data['content'] = clean_html((string) $data['content'], 'preorder');
            }
        }

        return $data;
    }

    /**
     * Bangun ulang struktur blok dari input editor: tiap blok = banner + periode
     * mulai–selesai + ketentuan bonus (nominal ¥, maks item) + tahap minimum
     * pembelian (1–5 foto + catatan per foto). Path di luar preorder/ atau
     * berisi traversal ditolak.
     *
     * @param  array<string, mixed>  $decoded
     * @return array<string, mixed>
     */
    private function canonicalBlocks(array $decoded): array
    {
        $raw = (array) ($decoded['blocks'] ?? null);

        // Konten lama tanpa blok: v3 = satu blok utuh, v2 = baris foto saja.
        if ($raw === [] && ($decoded['v'] ?? 0) === 3) {
            $raw = [[
                'banner' => $decoded['banner'] ?? null,
                'start' => $decoded['bonus']['start'] ?? null,
                'end' => $decoded['bonus']['end'] ?? null,
                'bonus' => [
                    'nominal' => $decoded['bonus']['nominal'] ?? 0,
                    'items' => $decoded['bonus']['items'] ?? 0,
                ],
                'tiers' => (array) ($decoded['tiers'] ?? []),
            ]];
        } elseif ($raw === [] && ($decoded['v'] ?? 0) === 2) {
            $raw = [[
                'banner' => null,
                'start' => null,
                'end' => null,
                'bonus' => ['nominal' => 0, 'items' => 0],
                'tiers' => array_map(fn ($row) => [
                    'min' => null,
                    'cols' => $row['cols'] ?? 1,
                    'items' => array_map(fn ($img) => is_string($img) ? ['img' => $img, 'note' => null] : null, (array) ($row['images'] ?? [])),
                ], (array) ($decoded['rows'] ?? [])),
            ]];
        }

        $blocks = [];

        foreach ($raw as $block) {
            if (! is_array($block) || count($blocks) >= 50) {
                continue;
            }

            $bonus = is_array($block['bonus'] ?? null) ? $block['bonus'] : [];
            $tiers = [];
            foreach ((array) ($block['tiers'] ?? []) as $tier) {
                if (! is_array($tier) || count($tiers) >= 80) {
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

                $tiers[] = [
                    'min' => max(0, (int) ($tier['min'] ?? 0)),
                    'cols' => $cols,
                    'items' => $items,
                ];
            }

            $blocks[] = [
                'banner' => is_string($block['banner'] ?? null) && $block['banner'] !== ''
                    ? $this->preorderPath((string) $block['banner'])
                    : null,
                'start' => $this->bonusDate($block['start'] ?? null),
                'end' => $this->bonusDate($block['end'] ?? null),
                'bonus' => [
                    'nominal' => max(0, (int) ($bonus['nominal'] ?? 0)),
                    'items' => max(0, (int) ($bonus['items'] ?? 0)),
                ],
                'tiers' => $tiers,
            ];
        }

        return ['v' => 4, 'blocks' => $blocks];
    }

    /** Tanggal (Y-m-d) atau null; string di luar format dibuang. */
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
