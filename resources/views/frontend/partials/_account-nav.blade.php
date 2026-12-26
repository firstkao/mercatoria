{{-- Tab navigasi akun. Simpan di: resources/views/frontend/partials/_account-nav.blade.php
     Pemakaian: @include('frontend.partials._account-nav', ['active' => 'coins']) --}}
@php
    $accountTabs = [
        'tagihan' => [route('dashboard'), 'Tagihan Saya', 'bi-receipt'],
        'orders' => [route('orders.index'), 'Pesanan Saya', 'bi-bag'],
        'notifications' => [route('profile.notifications'), 'Notifikasi', 'bi-bell'],
        'coins' => [route('profile.coins'), 'Koin', 'bi-coin'],
        'wallet' => [route('profile.wallet'), 'Voucher', 'bi-ticket-perforated'],
        'referral' => [route('profile.referral'), 'Undang Teman', 'bi-people'],
        'edit' => [route('profile.edit'), 'Edit Profil', 'bi-person'],
    ];

    // Revisi v4.21: akun Sócio tidak memakai koin, voucher, dan referral.
    $navCustomer = auth()->user()?->customer;
    if ($navCustomer !== null && ! in_array($navCustomer->reseller_status, [null, 'none'], true)) {
        unset($accountTabs['coins'], $accountTabs['wallet'], $accountTabs['referral']);
    }
@endphp
<nav class="ac-tabs" aria-label="Menu akun">
    @foreach ($accountTabs as $key => [$url, $label, $icon])
        <a href="{{ $url }}" class="ac-tab {{ ($active ?? '') === $key ? 'is-on' : '' }}">
            <i class="bi {{ $icon }}" style="margin-right:4px;vertical-align:middle;"></i>{{ $label }}
        </a>
    @endforeach
</nav>