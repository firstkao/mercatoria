<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\HeroSlide;
use App\Services\Image\ImageOptimizerService;
use App\Services\Image\ImageWatermarkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HeroSlideController extends Controller
{
    public function __construct(
        private ImageWatermarkService $watermark,
        private ImageOptimizerService $optimizer,
    ) {}

    public function index(): View
    {
        // Daftar admin: terbaru di atas biar gampang cari slide yang baru
        // ditambah/diubah. Urutan depan tetap dari sort_order (HomeController).
        return view('admin.hero-slides.index', [
            'slides' => HeroSlide::orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSlide($request);
        $data['is_active'] = $request->boolean('is_active');

        $slide = HeroSlide::create($data);
        AdminLog::record($request->user(), 'create', 'HeroSlide', $slide->id, null, $data, 'Tambah hero slide');

        return redirect()->route('office.hero-slides.index')->with('status', 'Hero slide dibuat.');
    }

    public function update(Request $request, HeroSlide $heroSlide): RedirectResponse
    {
        $data = $this->validateSlide($request, $heroSlide);
        $data['is_active'] = $request->boolean('is_active');

        [$old, $new] = AdminLog::diff($heroSlide, ['image', 'sort_order', 'is_active'], $data);
        $heroSlide->update($data);
        AdminLog::record($request->user(), 'update', 'HeroSlide', $heroSlide->id, $old, $new, 'Ubah hero slide');

        return redirect()->route('office.hero-slides.index')->with('status', 'Hero slide diperbarui.');
    }

    public function destroy(Request $request, HeroSlide $heroSlide): RedirectResponse
    {
        AdminLog::record($request->user(), 'delete', 'HeroSlide', $heroSlide->id, $heroSlide->only(['image', 'sort_order', 'is_active']), null, 'Hapus hero slide');
        if (str_starts_with((string) $heroSlide->image, 'hero-slides/')) {
            @unlink(storage_path('app/private/'.$heroSlide->image));
            @unlink(storage_path('app/private/originals/'.$heroSlide->image));
            $this->optimizer->deleteVariants($heroSlide->image);
        }
        $heroSlide->delete();

        return redirect()->route('office.hero-slides.index')->with('status', 'Hero slide dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSlide(Request $request, ?HeroSlide $slide = null): array
    {
        $data = $request->validate([
            'image' => [$slide ? 'nullable' : 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($request->hasFile('image')) {
            if ($slide?->image && str_starts_with((string) $slide->image, 'hero-slides/')) {
                @unlink(storage_path('app/private/'.$slide->image));
                @unlink(storage_path('app/private/originals/'.$slide->image));
                $this->optimizer->deleteVariants($slide->image);
            }
            $ext = strtolower($request->file('image')->getClientOriginalExtension() ?: 'jpg');
            $target = $this->watermark->watermark(
                $request->file('image')->getRealPath(),
                'hero-slides/'.sprintf('hero-%s.%s', Str::random(20), $ext)
            );
            try {
                $this->optimizer->generate(storage_path('app/private/'.$target));
            } catch (\Throwable) {
            }
            $data['image'] = $target;
        }

        return $data;
    }
}
