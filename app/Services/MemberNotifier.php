<?php

namespace App\Services;

use App\Mail\MemberNotificationMail;
use App\Models\LibrarySetting;
use App\Models\Member;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MemberNotifier
{
    /**
     * Send a notification to the member using the configured channel.
     *
     * Email is the initial channel; a WhatsApp gateway adapter can be wired in
     * later without changing the calling services.
     */
    public function send(Member $member, string $subject, string $message): bool
    {
        $channel = LibrarySetting::getValue('notification_channel', 'email') ?? 'email';

        if ($channel !== 'email') {
            return false;
        }

        $email = $member->email;

        if ($email === null || trim($email) === '') {
            return false;
        }

        try {
            Mail::to($email)->send(new MemberNotificationMail($member, $subject, $message));

            return true;
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim notifikasi anggota.', [
                'member_id' => $member->id,
                'subject' => $subject,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
