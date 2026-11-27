@php($ga4Id = trim((string) setting('ga4_measurement_id', '')))
@if (preg_match('/^G-[A-Z0-9]{4,20}$/', $ga4Id))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4Id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @js($ga4Id));

        // PRD 38: event yang di-track server-side dirender di respons ini
        // (queue session flash dari Ga4EventService).
        @foreach (app(\App\Services\Seo\Ga4EventService::class)->pull() as $ga4Event)
            gtag('event', @js($ga4Event['name']), @js((object) $ga4Event['params']));
        @endforeach

        // Helper global untuk event interaksi klien (PRD 38).
        window.mtGa4 = function (name, params) {
            try { gtag('event', name, params || {}); } catch (e) { /* no-op */ }
        };
    </script>
@endif
