<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Image\ImageOptimizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PreorderAssetController extends Controller
{
    /**
     * Upload gambar untuk Page Builder pre-order (GrapesJS Asset Manager).
     * Disimpan di storage privat `preorder/` dan disajikan lewat /storage/*.
     */
    public function upload(Request $request, ImageOptimizerService $optimizer): JsonResponse
    {
        $request->validate([
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ]);

        $files = $request->file('files') ?? [];
        $single = $request->file('file');

        if ($single) {
            $files[] = $single;
        }

        $data = [];

        foreach ($files as $file) {
            $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $name = 'po-'.Str::random(20).'.'.$extension;

            Storage::disk('local')->putFileAs('preorder', $file, $name);

            try {
                $optimizer->generate(storage_path('app/private/preorder/'.$name));
            } catch (\Throwable $e) {
                report($e);
            }

            $data[] = [
                'src' => ImageOptimizerService::fullUrl('preorder/'.$name),
                'name' => $name,
            ];
        }

        return response()->json(['data' => $data]);
    }
}
