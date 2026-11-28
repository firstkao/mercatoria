<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Image\ImageOptimizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PageAssetController extends Controller
{
    /**
     * Upload gambar untuk editor halaman CMS (TnC, FAQ, tentang-kami, dll).
     * Disimpan di storage privat `pages/` dan tayang lewat /storage/pages/*.
     */
    public function upload(Request $request, ImageOptimizerService $optimizer): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $name = 'pg-'.Str::random(20).'.'.$extension;

        Storage::disk('local')->putFileAs('pages', $file, $name);

        try {
            $optimizer->generate(storage_path('app/private/pages/'.$name));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'data' => [
                'src' => ImageOptimizerService::fullUrl('pages/'.$name),
                'name' => $name,
            ],
        ]);
    }
}
