<?php

namespace App\Actions\Visitors;

use App\Enums\VisitorStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorLog;
use App\Models\VisitorPass;
use App\Services\NotificationService;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class CheckOutVisitorAction
{
    public function __construct(private NotificationService $notifications) {}

    public function handle(Visitor $visitor, ?User $actor = null, ?VisitorPass $pass = null): Visitor
    {
        if ($visitor->status === VisitorStatus::CheckedOut) {
            throw new BusinessRuleException('Kartu kunjungan ini sudah digunakan untuk check-out.');
        }

        if ($visitor->status === VisitorStatus::Cancelled) {
            throw new BusinessRuleException('Kunjungan ini dibatalkan.');
        }

        if ($visitor->status === VisitorStatus::Pending) {
            throw new BusinessRuleException('Pengunjung belum melakukan check-in.');
        }

        DB::transaction(function () use ($visitor, $actor, $pass): void {
            $visitor->forceFill([
                'status' => VisitorStatus::CheckedOut,
                'checked_out_at' => now(),
            ])->save();

            VisitorLog::create([
                'visitor_id' => $visitor->id,
                'visitor_pass_id' => $pass?->id ?? $visitor->pass?->id,
                'event' => 'checked_out',
                'actor_id' => $actor?->id,
                'metadata' => [
                    'duration_minutes' => $visitor->durationInMinutes(),
                ],
            ]);

            ActivityLogger::log(
                'visitor.checked_out',
                'Pengunjung '.$visitor->full_name.' melakukan check-out.',
                $actor,
                Visitor::class,
                $visitor->id,
            );
        });

        $this->notifications->notify(
            'visitor.checked_out',
            ['email', 'whatsapp'],
            'Check-out Kunjungan '.$visitor->visit_number,
            'Kunjungan Anda selesai pada '.$visitor->checked_out_at->format('d M Y H:i')
                .'. Durasi kunjungan '.$visitor->durationInMinutes().' menit.',
            $visitor->email,
            $visitor->phone,
            $visitor,
        );

        return $visitor->refresh();
    }
}
