<?php

use App\Models\ServiceRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Dashboard memakai DATE_FORMAT milik MySQL, yang tidak ada di SQLite.
    if (DB::getDriverName() === 'sqlite') {
        DB::connection()->getPdo()->sqliteCreateFunction('DATE_FORMAT', fn ($date) => substr((string) $date, 0, 7), 2);
    }

    View::share('setting', new Setting(['site_title' => 'Pustaka Riyadz', 'site_logo' => 'logo.webp']));
});

it('protects every admin service request route with the super admin middleware', function () {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'admin.service_requests.'));

    expect($routes)->toHaveCount(6);
    $routes->each(fn ($route) => expect($route->gatherMiddleware())->toContain('root.admin'));
});

it('forbids admin and member from service requests', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get('/admin/service-requests')->assertForbidden();
    $this->actingAs($user)->get('/admin/service-requests-export')->assertForbidden();
})->with(['admin', 'member']);

it('allows super admin to open service requests', function () {
    $this->actingAs(User::factory()->create(['role' => 'super_admin']))
        ->get('/admin/service-requests')->assertOk();
});

it('only sends service request data to the super admin dashboard', function (string $role, int $cards, int $requests) {
    ServiceRequest::forceCreate([
        'user_id' => User::factory()->create(['role' => 'member'])->id,
        'title' => 'Buku Uji', 'slug' => 'buku-uji', 'request_number' => 'PUSRI-1',
        'service_name' => 'Penerbitan Buku', 'status' => 'pending',
        'current_stage' => 'Penerimaan Naskah', 'progress' => 0,
    ]);

    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get('/admin/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dashboard.cards', $cards)
            ->has('dashboard.service_requests', $requests)
            ->has('dashboard.charts'));
})->with([
    'super admin' => ['super_admin', 4, 1],
    'admin' => ['admin', 0, 0],
]);
