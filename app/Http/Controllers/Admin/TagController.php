<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(): View
    {
        return view('admin.tags.index', [
            'tags' => Tag::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:tags,name'],
            'slug' => ['nullable', 'string', 'max:60', 'unique:tags,slug'],
        ]);

        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null, $data['name']);

        $tag = Tag::create($data);
        AdminLog::record($request->user(), 'create', 'Tag', $tag->id, null, $data, 'Tambah tag');

        return redirect()->route('office.tags.index')->with('status', 'Tag dibuat.');
    }

    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:tags,name,'.$tag->id],
            'slug' => ['nullable', 'string', 'max:60', 'unique:tags,slug,'.$tag->id],
        ]);

        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null, $data['name'], $tag->id);

        $old = $tag->only(['name', 'slug']);
        $tag->update($data);
        AdminLog::record($request->user(), 'update', 'Tag', $tag->id, $old, $data, 'Update tag');

        return redirect()->route('office.tags.index')->with('status', 'Tag diperbarui.');
    }

    public function destroy(Request $request, Tag $tag): RedirectResponse
    {
        // Cek masih dipake di product_tag
        if ($tag->products()->exists()) {
            return redirect()->route('office.tags.index')->with('error', 'Tag "'.$tag->name.'" masih terpakai di produk.');
        }

        AdminLog::record($request->user(), 'delete', 'Tag', $tag->id, $tag->only(['name', 'slug']), null, 'Hapus tag');
        $tag->delete();

        return redirect()->route('office.tags.index')->with('status', 'Tag dihapus.');
    }

    /**
     * Slug unik: slug yang dikirim admin dipakai apa adanya, slug kosong
     * diturunkan dari nama. Suffix -2, -3, ... ditambahkan bila bentrok.
     */
    private function uniqueSlug(?string $requested, string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug((string) ($requested ?: $name));
        $original = $slug;
        $counter = 2;

        while (Tag::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $original.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
