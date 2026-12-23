<?php

namespace App\Http\Controllers;

use App\Models\IndonesiaRegion;
use Illuminate\Http\JsonResponse;

class RegionController extends Controller
{
    /**
     * Dropdown berantai alamat (PRD 7.3): provinsi -> kota -> kecamatan -> desa/kelurahan.
     * Data publik untuk form register & edit profil (guest boleh akses).
     */
    public function provinces(): JsonResponse
    {
        return response()->json(
            IndonesiaRegion::type(IndonesiaRegion::TYPE_PROVINSI)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($r) => ['id' => $r->id, 'nama' => $r->name])
                ->values()
        );
    }

    public function regencies(int $province): JsonResponse
    {
        return response()->json(
            IndonesiaRegion::type(IndonesiaRegion::TYPE_KOTA)
                ->where('parent_id', $province)
                ->orderBy('name')
                ->get(['id', 'name', 'subtype'])
                ->map(fn ($r) => ['id' => $r->id, 'nama' => $r->name, 'tipe' => $r->subtype])
                ->values()
        );
    }

    public function districts(int $regency): JsonResponse
    {
        return response()->json(
            IndonesiaRegion::type(IndonesiaRegion::TYPE_KECAMATAN)
                ->where('parent_id', $regency)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn ($r) => ['id' => $r->id, 'nama' => $r->name])
                ->values()
        );
    }

    /**
     * Desa/kelurahan dalam satu kecamatan, lengkap dengan kode posnya.
     *
     * Dulu endpoint ini mengembalikan kode pos saja dan membuang duplikatnya
     * (`unique('name')`), sehingga desa dengan zip sama hilang dari daftar.
     * Sekarang tiap desa adalah baris sendiri: `kode` = kode pos untuk form,
     * `desa` = nama desa/kelurahan untuk label.
     */
    public function villages(int $district): JsonResponse
    {
        return response()->json(
            IndonesiaRegion::type(IndonesiaRegion::TYPE_DESA)
                ->where('parent_id', $district)
                ->orderBy('name')
                ->get(['id', 'name', 'postal_code', 'subtype'])
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'desa' => $r->name,
                    'kode' => $r->postal_code,
                    'tipe' => $r->subtype,
                    'label' => $r->postal_code ? $r->name.' — '.$r->postal_code : $r->name,
                ])
                ->values()
        );
    }

    /**
     * @deprecated Pakai villages(); dipertahankan agar tautan/form lama tidak 404.
     */
    public function postalCodes(int $district): JsonResponse
    {
        return $this->villages($district);
    }
}
