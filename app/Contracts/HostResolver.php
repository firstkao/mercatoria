<?php

namespace App\Contracts;

interface HostResolver
{
    /**
     * Nama host PTR untuk sebuah IP.
     *
     * @return array<int, string>
     */
    public function reverse(string $ip): array;

    /**
     * Alamat IP yang di-resolve oleh sebuah nama host.
     *
     * @return array<int, string>
     */
    public function forward(string $host): array;
}
