{{-- Tab navigasi akun. Simpan di: resources/views/frontend/partials/_account-nav.blade.php
     Pemakaian: @include('frontend.partials._account-nav', ['active' => 'coins']) --}}
@php
    $accountTabs = [
        'tagihan' => [route('dashboard'), 'Tagihan Saya'],
        'orders' => [route('orders.index'), 'Pesanan Saya'],
        'notifications' => [route('profile.notifications'), 'Notifikasi'],
        'coins' => [route('profile.coins'), 'Koin'],
        'wallet' => [route('profile.wallet'), 'Voucher'],
        'referral' => [route('profile.referral'), 'Undang Teman'],
        'edit' => [route('profile.edit'), 'Edit Profil'],
    ];

    // Revisi v4.21: akun Sócio tidak memakai koin, voucher, dan referral.
    $navCustomer = auth()->user()?->customer;
    if ($navCustomer !== null && ! in_array($navCustomer->reseller_status, [null, 'none'], true)) {
        unset($accountTabs['coins'], $accountTabs['wallet'], $accountTabs['referral']);
    }
@endphp
<nav class="ac-tabs" aria-label="Menu akun">
    @foreach ($accountTabs as $key => [$url, $label])
        <a href="{{ $url }}" class="ac-tab {{ ($active ?? '') === $key ? 'is-on' : '' }}">{{ $label }}</a>
    @endforeach
</nav>