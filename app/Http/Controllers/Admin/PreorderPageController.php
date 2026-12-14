<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreorderPageFormRequest;
use App\Models\AdminLog;
use App\Models\Page;
use App\Models\PreorderPage;
use App\Services\Image\ImageOptimizerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PreorderPageController extends Controller
{
    /** Slug halaman publik tempat semua banner preorder aktif tampil. */
    public const PUBLIC_SLUG = 'preorder-baru';

    public const SINGLE_TITLE = 'Pre-order Baru';

    /**
     * Keputusan desain: tiap banner = ENTRI SENDIRI (disimpan, disunting,
     * dihapus sendiri-sendiri), tetapi di publik semua banner aktif tetap satu
     * halaman /preorder-baru. Daftar diurut dari tanggal berakhir terdekat;
     * status tiap blok dihitung dari tanggalnya.
     */
    public function index(): View
    {
        // Dataset kecil (banner per campaign): urutkan di PHP agar aman di
        // SQLite (dev/test) maupun MySQL (produksi).
        $pages = PreorderPage::query()
            ->get()
            ->sort(function (PreorderPage $a, PreorderPage $b) {
                $endA = (string) ($a->block()['end'] ?? '9999-12-31');
                $endB = (string) ($b->block()['end'] ?? '9999-12-31');

                return $endA <=> $endB ?: $b->id <=> $a->id;
            })
            ->values();

        return view('admin.preorder.index', ['pages' => $pages]);
    }

    public function create(): View
    {
        // Entri banner baru belum tersimpan — editor mulai kosong.
        return view('admin.preorder.form', ['preorderPage' => null]);
    }

    public function edit(PreorderPage $preorderPage): View
    {
        return view('admin.preorder.form', ['preorderPage' => $preorderPage]);
    }

    public function store(PreorderPageFormRequest $request): RedirectResponse
    {
        $data = $this->payload($request);

        // Tiap simpan dari form "Buat" = entri banner baru dengan slug unik;
        // halaman aktif yang tampil di /preorder-baru dikumpulkan dari entri ini.
        $page = new PreorderPage($data);
        $page->forceFill(['slug' => 'preorder-'.strtolower(Str::random(8))])->save();

        AdminLog::record($request->user(), 'create', 'PreorderPage', $page->id, null, $data, 'Buat banner preorder');

        return redirect()->route('office.preorder.index')->with('status', 'Banner preorder tersimpan.');
    }

    public function update(PreorderPageFormRequest $request, PreorderPage $preorderPage): RedirectResponse
    {
        $data = $this->payload($request);
        unset($data['slug']); // slug unik per entri tidak diubah saat sunting

        [$old, $new] = AdminLog::diff($preorderPage, ['content', 'status'], $data);
        $oldRefs = $preorderPage->referencedFiles();
        $preorderPage->fill($data)->save();
        AdminLog::record($request->user(), 'update', 'PreorderPage', $preorderPage->id, $old, $new, 'Ubah banner preorder');

        // Keputusan pemilik 11 Des: foto yang dilepas dari banner dihapus LANGSUNG
        // (sama seperti hero/game) — cron Minggu hanya jaring pengaman untuk sisanya.
        $this->pruneReleasedImages($oldRefs, $preorderPage->refresh());

        return redirect()->route('office.preorder.index')->with('status', 'Banner preorder diperbarui.');
    }

    /**
     * Hapus file preorder/* yang dulu dipakai banner ini tapi kini dilepas —
     * KECUALI masih dipakai banner lain atau halaman CMS mana pun.
     */
    private function pruneReleasedImages(array $oldRefs, PreorderPage $fresh): void
    {
        $released = array_diff($oldRefs, $fresh->referencedFiles());
        if ($released === []) {
            return;
        }

        $disk = Storage::disk('local');
        $optimizer = app(ImageOptimizerService::class);

        foreach ($released as $file) {
            $stillUsed = PreorderPage::query()
                ->where('id', '!=', $fresh->id)
                ->get()
                ->some(fn (PreorderPage $p) => in_array($file, $p->referencedFiles(), true));

            if (! $stillUsed && Page::where('content', 'like', '%'.$file.'%')->exists()) {
                $stillUsed = true;
            }

            if (! $stillUsed) {
                $disk->delete($file);
                $optimizer->deleteVariants($file);
            }
        }
    }

    /** Hapus satu banner beserta fotonya — kecuali masih dipakai banner lain. */
    public function destroy(PreorderPage $preorderPage): RedirectResponse
    {
        $referencedElsewhere = PreorderPage::query()
            ->where('id', '!=', $preorderPage->id)
            ->get()
            ->flatMap(fn (PreorderPage $p) => $p->referencedFiles())
            ->all();

        $freed = array_diff($preorderPage->referencedFiles(), $referencedElsewhere);

        $disk = Storage::disk('local');
        $deleted = 0;
        foreach ($freed as $file) {
            $disk->delete($file);
            $deleted++;
        }

        AdminLog::record(request()->user(), 'delete', 'PreorderPage', $preorderPage->id, $preorderPage->toArray(), null, 'Hapus banner preorder');
        $preorderPage->delete();

        return redirect()->route('office.preorder.index')->with('status', "Banner preorder dihapus ({$deleted} foto dibersihkan).");
    }

    /**
     * Slug & title tidak dari form: slug unik per entri (preorder-{id}) dan
     * publik /preorder-baru mengumpulkan entri terbit yang dalam masa preorder.
     * Konten blok (JSON v4 dari editor) dikanonikalisasi ulang di server:
     * hanya path preorder/* yang lolos, struktur dibangun ulang agar HTML/JSON
     * di kolom content selalu bersih walau request dipalsukan. Satu entri =
     * tepat satu blok.
     *
     * @return array<string, mixed>
     */
    private function payload(PreorderPageFormRequest $request): array
    {
        $data = $request->validated();
        $data['title'] = self::SINGLE_TITLE;

        if (array_key_exists('content', $data) && filled($data['content'])) {
            $decoded = json_decode((string) $data['content'], true);

            if (is_array($decoded)) {
                $blocks = $this->canonicalBlocks($decoded)['blocks'];
                // Satu entri = satu banner; sisa blok (bila ada) dibuang.
                $data['content'] = (string) json_encode(['v' => 4, 'blocks' => [array_shift($blocks)]], JSON_UNESCAPED_SLASHES);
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
     * @return array{v: int, blocks: list<array<string, mixed>>}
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
