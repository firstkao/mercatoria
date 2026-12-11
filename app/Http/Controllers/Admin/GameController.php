<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Developer;
use App\Models\Game;
use App\Models\Page;
use App\Models\Store;
use App\Services\Image\ImageOptimizerService;
use App\Services\Image\ImageWatermarkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GameController extends Controller
{
    public function __construct(
        private ImageWatermarkService $watermark,
        private ImageOptimizerService $optimizer,
    ) {}

    public function index(): View
    {
        return view('admin.games.index', [
            'games' => Game::with('defaultStore', 'developers')->orderBy('name')->get(),
            'stores' => Store::orderBy('name')->get(),
            'developers' => Developer::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'default_store_id' => ['nullable', 'exists:stores,id'],
            'is_active' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'developers' => ['nullable', 'array'],
            'developers.*' => ['integer', 'exists:developers,id'],
        ]);

        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['logo_path'] = null;

        // Handle logo terpisah — kalau gagal, data tetap tersimpan
        $logo = $request->file('logo');
        if ($logo && $logo->isValid()) {
            $ext = strtolower($logo->getClientOriginalExtension() ?: 'jpg');
            $data['logo_path'] = $this->watermark->watermark(
                $logo->getRealPath(),
                'games/'.sprintf('game-%s.%s', Str::random(20), $ext)
            );
            try {
                $this->optimizer->generate(storage_path('app/private/'.$data['logo_path']));
            } catch (\Throwable) {
            }
        }

        // [FIX] boolean tanpa default
        $data['is_active'] = $request->boolean('is_active');

        // [NEW] Developer assignment
        $developerIds = $request->input('developers', []);
        unset($data['developers'], $data['logo']);

        $game = Game::create($data);

        // Sync developer_game pivot
        $game->developers()->sync($developerIds);

        AdminLog::record($request->user(), 'create', 'Game', $game->id, null, $data + ['developers' => $developerIds], 'Tambah game');

        return redirect()->route('office.games.index')->with('status', 'Game dibuat.');
    }

    public function update(Request $request, Game $game): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:games,slug,'.$game->id, Rule::unique('pages', 'slug')],
            'default_store_id' => ['nullable', 'exists:stores,id'],
            'is_active' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'developers' => ['nullable', 'array'],
            'developers.*' => ['integer', 'exists:developers,id'],
        ]);

        // Slug manual bila diisi; dikosongkan -> auto-generate dari nama; tidak dikirim -> tetap.
        if ($request->has('slug')) {
            $data['slug'] = filled($data['slug'] ?? null)
                ? $data['slug']
                : $this->uniqueSlug($data['name'], $game->id);
        }

        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            if ($game->logo_path) {
                @unlink(storage_path('app/private/'.$game->logo_path));
                @unlink(storage_path('app/private/originals/'.$game->logo_path));
                $this->optimizer->deleteVariants($game->logo_path);
            }
            $ext = strtolower($request->file('logo')->getClientOriginalExtension() ?: 'jpg');
            $data['logo_path'] = $this->watermark->watermark(
                $request->file('logo')->getRealPath(),
                'games/'.sprintf('game-%s.%s', Str::random(20), $ext)
            );
            try {
                $this->optimizer->generate(storage_path('app/private/'.$data['logo_path']));
            } catch (\Throwable) {
            }
        }
        unset($data['logo']);

        // [FIX] boolean tanpa default
        $data['is_active'] = $request->boolean('is_active');

        // [NEW] Developer assignment
        $developerIds = $request->input('developers', []);
        unset($data['developers']);

        [$old, $new] = AdminLog::diff($game, ['name', 'default_store_id', 'is_active'], $data);
        $game->update($data);

        // Sync developer_game pivot
        $game->developers()->sync($developerIds);

        AdminLog::record($request->user(), 'update', 'Game', $game->id, $old, $new + ['developers' => $developerIds], 'Ubah game');

        return redirect()->route('office.games.index')->with('status', 'Game diperbarui.');
    }

    // [FIX] Cek produk sebelum hapus — konsisten dengan bulkDelete()
    public function destroy(Request $request, Game $game): RedirectResponse
    {
        $game->loadCount('products');

        if ($game->products_count > 0) {
            throw ValidationException::withMessages([
                'game' => "Game \"{$game->name}\" masih punya {$game->products_count} produk. Hapus produknya dulu.",
            ]);
        }

        AdminLog::record($request->user(), 'delete', 'Game', $game->id, $game->only(['name', 'slug']), null, 'Hapus game');

        // Hapus pivot developer_game
        $game->developers()->detach();

        if ($game->logo_path) {
            @unlink(storage_path('app/private/'.$game->logo_path));
            @unlink(storage_path('app/private/originals/'.$game->logo_path));
            $this->optimizer->deleteVariants($game->logo_path);
        }
        $game->delete();

        return redirect()->route('office.games.index')->with('status', 'Game dihapus.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'games' => ['required', 'array', 'min:1'],
            'games.*.id' => ['nullable', 'integer', 'exists:games,id'],
            'games.*.name' => ['required', 'string', 'max:100'],
            'games.*.default_store_id' => ['nullable', 'exists:stores,id'],
            'games.*.is_active' => ['nullable', 'boolean'],
        ]);

        $diperbarui = 0;
        $dibuat = 0;

        foreach ($data['games'] as $item) {
            if (! empty($item['id'])) {
                $game = Game::findOrFail($item['id']);
                [$old, $new] = AdminLog::diff($game, ['name', 'default_store_id', 'is_active'], $item);
                $game->update([
                    'name' => $item['name'],
                    'default_store_id' => $item['default_store_id'] ?? null,
                    'is_active' => (bool) ($item['is_active'] ?? true),
                ]);
                AdminLog::record($request->user(), 'update', 'Game', $game->id, $old, $new, 'Bulk ubah game');
                $diperbarui++;
            } else {
                $game = Game::create([
                    'name' => $item['name'],
                    'slug' => $this->uniqueSlug($item['name']),
                    'default_store_id' => $item['default_store_id'] ?? null,
                    'is_active' => (bool) ($item['is_active'] ?? true),
                ]);
                AdminLog::record($request->user(), 'create', 'Game', $game->id, null, $game->only(['name', 'slug']), 'Bulk tambah game');
                $dibuat++;
            }
        }

        return redirect()->route('office.games.index')
            ->with('status', "{$diperbarui} game diperbarui, {$dibuat} game dibuat.");
    }

    /**
     * Bulk-assign: tetapkan toko bawaan dan/atau developer ke BANYAK game
     * sekaligus dari satu baris aksi (pemilik 11 Des — edit satu-satu terlalu
     * lama untuk 31+ game).
     *
     * Mode:
     *  - store_mode: '' = jangan ubah | 'set' = isi default_store_id | 'clear' = kosongkan.
     *  - dev_mode:   '' = jangan ubah | 'add' = tambah tanpa hapus yang lama |
     *                'replace' = ganti semua | 'remove' = lepas yang terpilih.
     */
    public function bulkAssign(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:games,id'],
            'store_mode' => ['nullable', 'in:set,clear'],
            'default_store_id' => ['nullable', 'exists:stores,id'],
            'dev_mode' => ['nullable', 'in:add,replace,remove'],
            'developers' => ['nullable', 'array'],
            'developers.*' => ['integer', 'exists:developers,id'],
        ]);

        $storeMode = $data['store_mode'] ?? '';
        $devMode = $data['dev_mode'] ?? '';
        $developerIds = array_map('intval', $data['developers'] ?? []);

        if ($storeMode === 'set' && empty($data['default_store_id'])) {
            throw ValidationException::withMessages(['default_store_id' => 'Toko wajib dipilih.']);
        }
        if ($devMode !== '' && $developerIds === []) {
            throw ValidationException::withMessages(['developers' => 'Pilih minimal satu developer.']);
        }

        $games = Game::whereIn('id', $data['ids'])->get();

        foreach ($games as $game) {
            $changes = [];

            if ($storeMode === 'set') {
                $changes['default_store_id'] = $data['default_store_id'];
            } elseif ($storeMode === 'clear') {
                $changes['default_store_id'] = null;
            }

            if ($changes !== []) {
                [$old, $new] = AdminLog::diff($game, ['default_store_id'], $changes);
                $game->update($changes);
                AdminLog::record($request->user(), 'update', 'Game', $game->id, $old, $new, 'Bulk-assign toko bawaan');
            }

            if ($devMode === 'add') {
                $game->developers()->syncWithoutDetaching($developerIds);
                AdminLog::record($request->user(), 'update', 'Game', $game->id, null, ['developers' => $developerIds], 'Bulk-assign tambah developer');
            } elseif ($devMode === 'replace') {
                $oldIds = $game->developers()->pluck('developers.id')->all();
                $game->developers()->sync($developerIds);
                AdminLog::record($request->user(), 'update', 'Game', $game->id, ['developers' => $oldIds], ['developers' => $developerIds], 'Bulk-assign ganti developer');
            } elseif ($devMode === 'remove') {
                $game->developers()->detach($developerIds);
                AdminLog::record($request->user(), 'update', 'Game', $game->id, null, ['developers' => $developerIds], 'Bulk-assign lepas developer');
            }
        }

        $message = $games->count().' game diperbarui (bulk-assign).';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'updated' => $games->count()]);
        }

        return redirect()->route('office.games.index')->with('status', $message);
    }

    public function bulkDelete(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:games,id'],
        ]);

        $games = Game::withCount('products')->whereIn('id', $data['ids'])->get();
        $terpakai = $games->filter(fn (Game $game) => $game->products_count > 0);

        if ($terpakai->isNotEmpty()) {
            throw ValidationException::withMessages([
                'ids' => 'Game '.implode(', ', $terpakai->pluck('name')->all()).' masih punya produk.',
            ]);
        }

        foreach ($games as $game) {
            AdminLog::record($request->user(), 'delete', 'Game', $game->id, $game->only(['name', 'slug']), null, 'Bulk hapus game');
            $game->developers()->detach();
            if ($game->logo_path && str_starts_with($game->logo_path, 'games/')) {
                @unlink(storage_path('app/private/'.$game->logo_path));
                @unlink(storage_path('app/private/originals/'.$game->logo_path));
                $this->optimizer->deleteVariants($game->logo_path);
            }
            $game->delete();
        }

        return redirect()->route('office.games.index')->with('status', $games->count().' game dihapus.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $original = $slug;
        $counter = 2;

        while (
            Game::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()
            || Page::where('slug', $slug)->exists()
        ) {
            $slug = $original.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
