<?php

namespace App\Services\Security;

use App\Contracts\HostResolver;

/**
 * Resolver DNS nyata. Dipisah dari CrawlerVerifier supaya tes bisa memalsukannya
 * tanpa menyentuh jaringan.
 */
class DnsHostResolver implements HostResolver
{
    public function reverse(string $ip): array
    {
        $host = @gethostbyaddr($ip);

        if (! is_string($host) || $host === '' || $host === $ip) {
            return [];
        }

        return [$host];
    }

    public function forward(string $host): array
    {
        $addresses = [];

        foreach ([DNS_A, DNS_AAAA] as $type) {
            $records = @dns_get_record($host, $type);

            if (! is_array($records)) {
                continue;
            }

            foreach ($records as $record) {
                $address = $record['ip'] ?? $record['ipv6'] ?? null;

                if (is_string($address) && $address !== '') {
                    $addresses[] = $address;
                }
            }
        }

        return $addresses;
    }
}
