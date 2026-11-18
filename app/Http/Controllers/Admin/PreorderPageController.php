<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreorderPageFormRequest;
use App\Models\AdminLog;
use App\Models\PreorderPage;
use Illuminate\Http\RedirectResponse;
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
     *
     * @return array<string, mixed>
     */
    private function payload(PreorderPageFormRequest $request): array
    {
        $data = $request->validated();
        $data['title'] = self::SINGLE_TITLE;
        $data['slug'] = self::SINGLE_SLUG;

        if (array_key_exists('content', $data)) {
            $data['content'] = clean_html($data['content'], 'preorder');
        }

        return $data;
    }
}
