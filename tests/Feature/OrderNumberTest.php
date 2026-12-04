<?php

use App\Models\Order;
use App\Models\User;
use Database\Seeders\OrderSequenceSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('nomor order berurutan global, bukan per hari atau per prefix', function () {
    expect(generate_order_number())->toBe('MER-0001')
        ->and(generate_order_number())->toBe('MER-0002')
        ->and(generate_order_number())->toBe('MER-0003');
});

test('seeder idempoten: dijalankan 2x tidak menurunkan counter', function () {
    Order::factory()->create(['no_order' => 'MER-ABCD-0007']);
    Order::factory()->create(['no_order' => 'MER-EFGH-0003']);

    $lastNumber = fn (): int => (int) DB::table('order_sequences')->where('key', 'order')->value('last_number');

    $this->seed(OrderSequenceSeeder::class);
    expect($lastNumber())->toBe(7);

    $this->seed(OrderSequenceSeeder::class);
    expect($lastNumber())->toBe(7);

    expect(generate_order_number())->toBe('MER-0008')
        ->and(generate_order_number())->toBe('MER-0009')
        ->and(generate_order_number())->toBe('MER-0010');

    // Seed ulang setelah counter maju: max order lama (7) tidak boleh menimpa 10.
    $this->seed(OrderSequenceSeeder::class);
    expect($lastNumber())->toBe(10);
});

test('batas 9999: nomor berikutnya tumbuh 5 digit', function () {
    DB::table('order_sequences')->insert([
        'key' => 'order',
        'last_number' => 9999,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(generate_order_number())->toBe('MER-10000');
});

test('order lama format MER-XXXX-NNNN tetap valid dan invoice-nya jalan', function () {
    $user = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $user->id, 'no_order' => 'MER-ABCD-0001']);

    expect($order->no_order)->toBe('MER-ABCD-0001')
        ->and($order->invoice_number)->toBe('INV-MER-ABCD-0001')
        ->and(strlen($order->invoice_number))->toBeLessThanOrEqual(20);

    $this->actingAs($user)->get("/profile/orders/{$order->no_order}/invoice")->assertOk();

    // Counter baru terpisah dari format lama.
    expect(generate_order_number())->toBe('MER-0001');
});

// Test ini hanya berjalan bila suite tersambung MySQL (skip otomatis di SQLite:
// lockForUpdate no-op). Jalankan dengan database TEST terpisah — RefreshDatabase
// menjalankan migrate:fresh (DROP semua tabel), jadi JANGAN mengarahkan suite ke DB dev:
//   DB_CONNECTION=mysql DB_DATABASE=mercatoria_test php vendor/bin/pest tests/Feature/OrderNumberTest.php
test('counter memakai row lock sehingga koneksi lain menunggu (MySQL)', function () {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Butuh MySQL: lockForUpdate no-op di SQLite.');
    }

    DB::table('order_sequences')->insert([
        'key' => 'order',
        'last_number' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    config(['database.connections.mysql_lockcheck' => config('database.connections.mysql')]);
    $other = DB::connection('mysql_lockcheck');
    $other->statement('SET SESSION innodb_lock_wait_timeout = 1');

    DB::beginTransaction();

    try {
        DB::table('order_sequences')->where('key', 'order')->lockForUpdate()->value('last_number');

        $blocked = false;

        try {
            $other->table('order_sequences')->where('key', 'order')->lockForUpdate()->value('last_number');
        } catch (QueryException) {
            $blocked = true;
        }

        expect($blocked)->toBeTrue();
    } finally {
        DB::rollBack();
    }
});

test('seeder mengabaikan rentang factory 9001-9999 — data uji tidak menulih counter', function () {
    // Data uji (OrderFactory band 9xxx) nyemplung di DB — persis kasus UAT:
    // MER-9397 factory membuat counter tersinkron ke 9397 lalu urutan loncat.
    Order::factory()->create(['no_order' => 'MER-9397']);
    Order::factory()->create(['no_order' => 'MER-9001']);

    $this->seed(OrderSequenceSeeder::class);

    // Counter tidak diangkat oleh nomor factory; urutan lanjut dari 0001.
    expect((int) DB::table('order_sequences')->where('key', 'order')->value('last_number'))->toBe(0)
        ->and(generate_order_number())->toBe('MER-0001');

    // Order bisnis di luar rentang factory tetap dihitung normal.
    Order::factory()->create(['no_order' => 'MER-0002']);
    $this->seed(OrderSequenceSeeder::class);
    expect((int) DB::table('order_sequences')->where('key', 'order')->value('last_number'))->toBe(2);
});
