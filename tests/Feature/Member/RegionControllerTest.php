<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.indonesia_regions.url' => 'https://regions.test/v2']);
});

it('returns region options for authenticated members', function () {
    Cache::forget('indonesia-regions:districts/32.73.json');
    Http::fake([
        'regions.test/v2/districts/32.73.json' => Http::response([
            'data' => [
                ['id' => '32.73.01', 'name' => 'Sukasari'],
            ],
        ]),
    ]);

    $member = User::factory()->create(['role' => 'member']);

    $this->actingAs($member)
        ->getJson('/member/regions/districts/32.73')
        ->assertOk()
        ->assertJsonPath('data.0.id', '32.73.01')
        ->assertJsonPath('data.0.name', 'Sukasari');

    Http::assertSentCount(1);
});

it('returns every address candidate for a postal code', function () {
    Cache::forget('indonesia-regions:postal-codes/40152.json');
    Http::fake([
        'regions.test/v2/postal-codes/40152.json' => Http::response([
            'data' => [
                [
                    'id' => '32.73.01.1001',
                    'name' => 'Sukarasa',
                    'postal_code' => '40152',
                    'province' => ['id' => '32', 'name' => 'Jawa Barat'],
                    'regency' => ['id' => '32.73', 'name' => 'Kota Bandung'],
                    'district' => ['id' => '32.73.01', 'name' => 'Sukasari'],
                ],
            ],
        ]),
    ]);

    $member = User::factory()->create(['role' => 'member']);

    $this->actingAs($member)
        ->getJson('/member/regions/postal-codes/40152')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.province.name', 'Jawa Barat');
});

it('rejects malformed region codes before calling the upstream service', function () {
    Http::fake();
    $member = User::factory()->create(['role' => 'member']);

    $this->actingAs($member)
        ->getJson('/member/regions/regencies/not-a-code')
        ->assertNotFound();

    Http::assertNothingSent();
});
