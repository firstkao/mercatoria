{{-- Mobile bottom nav (Centre FAB pattern). Hanya tampil di mobile (<768px). --}}
@php
    $cartCount = auth()->check() ? \App\Models\Cart::where('user_id', auth()->id())->sum('qty') : 0;
    $activeRoute = request()->route()?->getName();
@endphp
<nav class="mbn" aria-label="Navigasi mobile">
    <a href="{{ route('home') }}" class="mbn-item {{ $activeRoute === 'home' ? 'is-on' : '' }}">
        <i class="bi bi-house"></i>
        <span>Home</span>
    </a>
    <a href="{{ route('catalog.all') }}" class="mbn-item {{ str_starts_with($activeRoute ?? '', 'catalog') ? 'is-on' : '' }}">
        <i class="bi bi-grid"></i>
        <span>Katalog</span>
    </a>
    <a href="{{ route('cart.index') }}" class="mbn-fab" aria-label="Keranjang">
        <i class="bi bi-cart3"></i>
        @if ($cartCount > 0)
            <span class="mbn-badge">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
        @endif
    </a>
    <a href="{{ route('orders.index') }}" class="mbn-item {{ str_starts_with($activeRoute ?? '', 'orders') ? 'is-on' : '' }}">
        <i class="bi bi-receipt"></i>
        <span>Pesanan</span>
    </a>
    <a href="{{ route('profile.edit') }}" class="mbn-item {{ str_starts_with($activeRoute ?? '', 'profile') ? 'is-on' : '' }}">
        <i class="bi bi-person"></i>
        <span>Akun</span>
    </a>
</nav>
<style>
    .mbn {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 50;
        display: flex;
        align-items: center;
        justify-content: space-around;
        height: 64px;
        padding-bottom: env(safe-area-inset-bottom, 0);
        background: #fff;
        border-top: 1px solid #ddd;
        box-shadow: 0 -2px 10px rgba(0,0,0,.05);
    }
    .mbn-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        flex: 1;
        height: 100%;
        font-size: 11px;
        color: #757575;
        text-decoration: none;
        transition: color .15s;
    }
    .mbn-item i { font-size: 20px; }
    .mbn-item.is-on { color: #26222f; font-weight: 500; }
    .mbn-item.is-on::after {
        content: '';
        position: absolute;
        bottom: 0;
        width: 24px;
        height: 2px;
        background: #26222f;
        border-radius: 1px;
    }
    .mbn-item { position: relative; }
    .mbn-fab {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 56px;
        height: 56px;
        margin-top: -20px;
        border-radius: 50%;
        background: #26222f;
        color: #fff;
        box-shadow: 0 4px 12px rgba(38,34,47,.3);
        transition: transform .15s, box-shadow .15s;
    }
    .mbn-fab i { font-size: 22px; }
    .mbn-fab:active { transform: scale(0.95); }
    .mbn-badge {
        position: absolute;
        top: -4px;
        right: -4px;
        min-width: 18px;
        height: 18px;
        padding: 0 4px;
        border-radius: 9px;
        background: #9E2B25;
        color: #fff;
        font-size: 10px;
        font-weight: 600;
        line-height: 18px;
        text-align: center;
    }
    @media (min-width: 768px) {
        .mbn { display: none; }
    }
    body { padding-bottom: 64px; }
    @media (min-width: 768px) {
        body { padding-bottom: 0; }
    }
</style>
