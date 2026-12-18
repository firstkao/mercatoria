@props(['path' => null, 'alt' => '', 'size' => 'thumb', 'placeholder' => null])

@php
    $placeholder = $placeholder ?: asset('img/placeholder/placeholder-produk-800x800.png');
    $displayPath = $path ? \App\Services\Image\ImageOptimizerService::displayPath($path, $size) : null;
    $hasImage = $displayPath && \Illuminate\Support\Facades\Storage::disk('local')->exists($displayPath);
    $src = $hasImage ? \Illuminate\Support\Facades\Storage::url($displayPath) : $placeholder;
    $imageAlt = $hasImage || $alt === '' ? $alt : 'Foto produk belum tersedia: '.$alt;
@endphp

<img src="{{ $src }}" alt="{{ $imageAlt }}" {{ $attributes }}>
