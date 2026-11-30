<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class NotificationService
{
    /**
     * @param  array<int, string>  $channels
     */
    public function notify(
        string $event,
        array $channels,
        string $subject,
        string $body,
        ?string $email = null,
        ?string $phone = null,
        ?Model $notifiable = null,
    ): void {
        foreach ($channels as $channel) {
            if ($channel === 'email') {
                $this->sendEmail($event, $subject, $body, $email, $notifiable);

                continue;
            }

            if ($channel === 'whatsapp') {
                $this->sendWhatsApp($event, $subject, $body, $phone, $notifiable);
            }
        }
    }

    private function sendEmail(
        string $event,
        string $subject,
        string $body,
        ?string $email,
        ?Model $notifiable,
    ): void {
        $notification = $this->record($event, 'email', $subject, $body, $email, $notifiable);

        if ($email === null || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $notification->update(['status' => 'skipped', 'error' => 'Alamat email tidak tersedia.']);

            return;
        }

        try {
            Mail::raw($body, fn ($message) => $message->to($email)->subject($subject));
            $notification->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
        } catch (Throwable $exception) {
            $notification->forceFill([
                'status' => 'failed',
                'error' => Str::limit($exception->getMessage(), 500),
            ])->save();
        }
    }

    private function sendWhatsApp(
        string $event,
        string $subject,
        string $body,
        ?string $phone,
        ?Model $notifiable,
    ): void {
        $notification = $this->record($event, 'whatsapp', $subject, $body, $phone, $notifiable);
        $config = config('services.whatsapp');

        if (! $config['enabled'] || blank($config['api_url']) || blank($config['api_token'])) {
            $notification->update([
                'status' => 'skipped',
                'error' => 'Integrasi WhatsApp belum dikonfigurasi.',
            ]);

            return;
        }

        if ($phone === null) {
            $notification->update(['status' => 'skipped', 'error' => 'Nomor telepon tidak tersedia.']);

            return;
        }

        try {
            Http::timeout(10)->withToken($config['api_token'])->post($config['api_url'], [
                'to' => $phone,
                'message' => $subject."\n".$body,
            ])->throw();

            $notification->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
        } catch (Throwable $exception) {
            $notification->forceFill([
                'status' => 'failed',
                'error' => Str::limit($exception->getMessage(), 500),
            ])->save();
        }
    }

    private function record(
        string $event,
        string $channel,
        string $subject,
        string $body,
        ?string $recipient,
        ?Model $notifiable,
    ): Notification {
        return Notification::create([
            'notifiable_type' => $notifiable?->getMorphClass() ?? 'system',
            'notifiable_id' => $notifiable?->getKey() ?? 0,
            'event' => $event,
            'channel' => $channel,
            'recipient' => $recipient,
            'subject' => $subject,
            'body' => $body,
            'status' => 'queued',
        ]);
    }
}
