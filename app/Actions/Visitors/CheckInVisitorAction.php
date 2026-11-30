<?php

namespace App\Actions\Visitors;

use App\Enums\VisitorStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorLog;
use App\Services\NotificationService;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class CheckInVisitorAction
{
    public function __construct(private NotificationService $notifications) {}

    public function handle(Visitor $visitor, ?User $actor = null): Visitor
    {
        if ($visitor->status === VisitorStatus::CheckedOut) {
            throw new BusinessRuleException('Kunjungan ini sudah selesai.');
        }

        if ($visitor->status === VisitorStatus::CheckedIn) {
            return $visitor;
        }

        DB::transaction(function () use ($visitor, $actor): void {
            $visitor->forceFill([
                'status' => VisitorStatus::CheckedIn,
                'checked_in_at' => now(),
            ])->save();

            VisitorLog::create([
                'visitor_id' => $visitor->id,
                'visitor_pass_id' => $visitor->pass?->id,
                'event' => 'checked_in',
                'actor_id' => $actor?->id,
            ]);

            ActivityLogger::log(
                'visitor.checked_in',
                'Pengunjung '.$visitor->full_name.' melakukan check-in.',
                $actor,
                Visitor::class,
                $visitor->id,
            );
        });

        $this->notifications->notify(
            'visitor.checked_in',
            ['email', 'whatsapp'],
            'Check-in Kunjungan '.$visitor->visit_number,
            'Check-in kunjungan Anda berhasil pada '.$visitor->checked_in_at->format('d M Y H:i').'.',
            $visitor->email,
            $visitor->phone,
            $visitor,
        );

        return $visitor->refresh();
    }
}
