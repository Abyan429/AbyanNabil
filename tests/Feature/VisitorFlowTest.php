<?php

use App\Enums\UserRole;
use App\Enums\VisitorStatus;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorPass;
use App\Models\VisitorPurpose;
use Illuminate\Support\Str;

test('pengunjung dapat mendaftar melihat pass lalu check-out', function (): void {
    $purpose = VisitorPurpose::factory()->create();
    $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();

    $response = $this->post(route('visitors.register.store'), [
        'full_name' => 'Pengunjung Uji',
        'company' => 'PT Uji Coba',
        'phone' => '081234567890',
        'email' => 'pengunjung@uji.test',
        'purpose_id' => $purpose->id,
        'host_name' => 'Resepsionis Uji',
        'notes' => 'Kunjungan untuk pengujian.',
    ]);

    $response->assertStatus(302);

    $location = (string) $response->headers->get('Location');
    expect($location)->toContain('/visit/');

    $token = Str::afterLast(rtrim($location, '/'), '/');
    $visitor = Visitor::query()->where('visit_number', 'like', 'VIS-%')->firstOrFail();

    expect($visitor->status)->toBe(VisitorStatus::Pending)
        ->and(VisitorPass::query()->where('visitor_id', $visitor->id)->exists())->toBeTrue();

    $this->get(route('visitors.pass', $token))->assertOk()->assertDontSee('QR');
    $this->get(route('visitors.pass.print', $token))->assertOk()->assertDontSee('QR');

    $this->actingAs($admin)
        ->post(route('admin.visitors.check-in', $visitor))
        ->assertRedirect();

    expect($visitor->refresh()->status)->toBe(VisitorStatus::CheckedIn);

    $this->post(route('visitors.checkout.store'), ['token' => $token])
        ->assertRedirect(route('visitors.pass', $token));

    expect($visitor->refresh()->status)->toBe(VisitorStatus::CheckedOut)
        ->and($visitor->checked_out_at)->not->toBeNull();
});

test('check-out menolak kunjungan yang belum check-in', function (): void {
    $purpose = VisitorPurpose::factory()->create();

    $this->post(route('visitors.register.store'), [
        'full_name' => 'Pengunjung Belum Check-in',
        'phone' => '081234567891',
        'purpose_id' => $purpose->id,
        'host_name' => 'Host Uji',
    ])->assertStatus(302);

    $visitor = Visitor::query()->firstOrFail();
    $pass = $visitor->pass;

    $this->from(route('visitors.checkout'))
        ->post(route('visitors.checkout.store'), ['token' => $pass->token])
        ->assertRedirect(route('visitors.checkout'))
        ->assertSessionHas('error');

    expect($visitor->refresh()->status)->toBe(VisitorStatus::Pending);
});
