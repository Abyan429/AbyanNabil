<?php

use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visitor;

test('laporan dapat diekspor ke xlsx csv dan pdf', function (): void {
    $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();

    Visitor::factory()->count(2)->create();
    Reservation::factory()->count(2)->create();

    foreach (['visitors', 'guests', 'reservations', 'rooms'] as $type) {
        foreach (['xlsx', 'csv', 'pdf'] as $format) {
            $filename = sprintf('laporan-%s-%s.%s', $type, now()->format('Y-m-d'), $format);

            $response = $this->actingAs($admin)->get(route('admin.reports.export', [
                'type' => $type,
                'format' => $format,
            ]));

            $response->assertOk();
            expect($response->headers->get('Content-Disposition') ?? '')->toContain($filename);
        }
    }
});

test('ekspor menolak format yang tidak didukung', function (): void {
    $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();

    $this->actingAs($admin)->get(route('admin.reports.export', [
        'type' => 'visitors',
        'format' => 'docx',
    ]))->assertSessionHasErrors('format');
});
