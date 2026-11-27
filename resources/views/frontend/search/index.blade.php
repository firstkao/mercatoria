@extends('layouts.app')

@section('title', 'Hasil Pencarian — MERCATORIA')

@section('content')
    @include('frontend.partials._auth-style')

    <div class="sr-wrap">
        <div class="sr-head">
            <h1 class="sr-title">
                Hasil Pencarian
                @if ($q !== '') untuk “{{ $q }}” @endif
            </h1>

            <form action="{{ route('search') }}" method="GET" class="sr-search">
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari produk, karakter, game...">
                <button type="submit">Cari</button>
            </form>

            <p class="sr-count">
                @if (! $hasCriteria)
                    Masukkan kata kunci untuk mulai mencari.
                @elseif ($results->total() > 0)
                    Menampilkan {{ $results->firstItem() }}–{{ $results->lastItem() }} dari {{ $results->total() }} hasil
                @else
                    Tidak ada hasil ditemukan.
                @endif
            </p>

            @if ($hasCriteria && $results->total() === 0 && isset($games))
                <div class="sr-suggest">
                    <p class="sr-suggest-h">Coba jelajahi game</p>
                    <div class="sr-chips">
                        @foreach ($games->take(8) as $g)
                            <a href="{{ route('search', ['game_id' => $g->id]) }}" class="sr-chip">{{ $g->name }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        @if ($hasCriteria)
        <form method="GET" class="sr-filters">
            <input type="hidden" name="q" value="{{ $q }}">

            <select name="game_id" onchange="this.form.submit()" class="sr-sel">
                <option value="">Semua Game</option>
                @foreach ($games as $g)
                    <option value="{{ $g->id }}" @selected($filters['game_id'] == $g->id)>{{ $g->name }}</option>
                @endforeach
            </select>

            <select name="developer_id" onchange="this.form.submit()" class="sr-sel">
                <option value="">Semua Developer</option>
                @foreach ($developers ?? [] as $dev)
                    <option value="{{ $dev->id }}" @selected(($filters['developer_id'] ?? null) == $dev->id)>{{ $dev->name }}</option>
                @endforeach
            </select>

            <select name="merch_category_id" onchange="this.form.submit()" class="sr-sel">
                <option value="">Kategori Merch</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['merch_category_id'] == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>

            <select name="tag" onchange="this.form.submit()" class="sr-sel">
                <option value="">Tag</option>
                @foreach ($tags as $t)
                    <option value="{{ $t->slug }}" @selected($filters['tag'] === $t->slug)>{{ $t->name }}</option>
                @endforeach
            </select>

            <select name="availability" onchange="this.form.submit()" class="sr-sel">
                <option value="">Ketersediaan</option>
                <option value="tersedia" @selected(request('availability') === 'tersedia')>Tersedia</option>
                <option value="kosong" @selected(request('availability') === 'kosong')>Kosong</option>
            </select>

            <select name="sort" onchange="this.form.submit()" class="sr-sel">
                <option value="relevansi" @selected(request('sort') === 'relevansi' || request('sort') === '')>Relevansi</option>
                <option value="termurah" @selected(request('sort') === 'termurah')>Termurah</option>
                <option value="termahal" @selected(request('sort') === 'termahal')>Termahal</option>
                <option value="terpopuler" @selected(request('sort') === 'terpopuler')>Terpopuler</option>
                <option value="terbaru" @selected(request('sort') === 'terbaru')>Terbaru</option>
                <option value="abjad" @selected(request('sort') === 'abjad')>Abjad (A-Z)</option>
            </select>

            <button type="submit">Terapkan</button>
        </form>
        @endif

        @if ($results->isNotEmpty())
            <div class="sr-grid">
                @foreach ($results as $product)
                    <x-product-card
                        :product="$product"
                        :shipping="$shipping"
                        :matched-variant="$matchedVariants[$product->id] ?? null"
                        :simple="true"
                    />
                @endforeach
            </div>

            <div class="sr-pager">
                {{ $results->links("vendor.pagination.catalog-pager") }}
            </div>
        @endif
    </div>
@endsection
