<?php

namespace App\Actions\Visitors;

use App\Enums\VisitorStatus;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorLog;
use App\Models\VisitorPass;
use App\Services\NotificationService;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterVisitorAction
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{visitor: Visitor, token: string}
     */
    public function handle(array $data, ?User $actor = null): array
    {
        return DB::transaction(function () use ($data, $actor): array {
            $visitor = Visitor::create([
                'visit_number' => $this->generateVisitNumber(),
                'full_name' => $data['full_name'],
                'company' => $data['company'] ?? null,
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'purpose_id' => $data['purpose_id'],
                'host_name' => $data['host_name'],
                'host_user_id' => $data['host_user_id'] ?? null,
                'scheduled_at' => now(),
                'status' => VisitorStatus::Pending,
                'photo_path' => $data['photo_path'] ?? null,
                'signature_path' => $data['signature_path'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor?->id,
            ]);

            $token = Str::random(64);

            VisitorPass::create([
                'visitor_id' => $visitor->id,
                'token' => $token,
                'token_hash' => hash('sha256', $token),
                'issued_at' => now(),
                'expires_at' => now()->addHours(12),
            ]);

            VisitorLog::create([
                'visitor_id' => $visitor->id,
                'event' => 'registered',
                'actor_id' => $actor?->id,
            ]);

            ActivityLogger::log(
                'visitor.registered',
                'Pengunjung '.$visitor->full_name.' mendaftar dengan nomor '.$visitor->visit_number.'.',
                $actor,
                Visitor::class,
                $visitor->id,
            );

            $this->notifyRegistration($visitor, $data);

            return ['visitor' => $visitor->load('purpose'), 'token' => $token];
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function notifyRegistration(Visitor $visitor, array $data): void
    {
        $message = 'Halo '.$visitor->full_name.', kunjungan Anda dengan nomor '.$visitor->visit_number
            .' telah didaftarkan. Tunjukkan kartu kunjungan Anda di resepsionis.';

        $this->notifications->notify(
            'visitor.registered',
            ['email', 'whatsapp'],
            'Pendaftaran Kunjungan '.$visitor->visit_number,
            $message,
            $visitor->email,
            $visitor->phone,
            $visitor,
        );

        $hostEmail = $data['host_email'] ?? null;
        $hostPhone = $data['host_phone'] ?? null;

        if ($hostEmail !== null || $hostPhone !== null) {
            $this->notifications->notify(
                'visitor.host_notified',
                ['email', 'whatsapp'],
                'Pengunjung untuk Anda: '.$visitor->full_name,
                'Pengunjung atas nama '.$visitor->full_name.' dari '.$visitor->company
                    .' ingin menemui Anda pada '.optional($visitor->scheduled_at)->format('d M Y H:i').'.',
                $hostEmail,
                $hostPhone,
                $visitor,
            );
        }
    }

    private function generateVisitNumber(): string
    {
        do {
            $number = 'VIS-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Visitor::withTrashed()->where('visit_number', $number)->exists());

        return $number;
    }
}
