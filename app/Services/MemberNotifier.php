<?php

namespace App\Services;

use App\Mail\MemberNotificationMail;
use App\Models\LibrarySetting;
use App\Models\Member;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MemberNotifier
{
    /**
     * Send a notification to the member using the configured channel (email or WhatsApp gateway).
     */
    public function send(Member $member, string $subject, string $message): bool
    {
        $channel = LibrarySetting::getValue('notification_channel', 'email') ?? 'email';

        if ($channel === 'whatsapp') {
            return $this->sendWhatsapp($member, $subject, $message);
        }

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
            Log::warning('Gagal mengirim notifikasi email anggota.', [
                'member_id' => $member->id,
                'subject' => $subject,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send a WhatsApp message via the configured HTTP gateway (Fonnte-compatible payload).
     */
    public function sendWhatsapp(Member $member, string $subject, string $message): bool
    {
        $target = self::normalizeWhatsappNumber($member->phone);
        $gatewayUrl = trim((string) (LibrarySetting::getValue('whatsapp_gateway_url', 'https://api.fonnte.com/send') ?? ''));
        $token = trim((string) (LibrarySetting::getValue('whatsapp_api_token', '') ?? ''));

        if ($target === null || $gatewayUrl === '' || $token === '') {
            return false;
        }

        $fullMessage = "*{$subject}*\n\n{$message}";

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => $token,
                ])
                ->asForm()
                ->post($gatewayUrl, [
                    'target' => $target,
                    'message' => $fullMessage,
                ]);

            if (! $response->successful()) {
                Log::warning('WhatsApp gateway mengembalikan status gagal.', [
                    'member_id' => $member->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim notifikasi WhatsApp anggota.', [
                'member_id' => $member->id,
                'subject' => $subject,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Normalize an Indonesian phone number to international format without "+" (e.g. 62812...).
     */
    public static function normalizeWhatsappNumber(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '' || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    /**
     * Build a friendly Indonesian due-date reminder message for WhatsApp or email.
     */
    public static function buildDueReminderMessage(
        Member $member,
        string $bookTitles,
        CarbonInterface $dueDate,
        int $daysRemaining,
    ): string {
        $libraryName = LibrarySetting::getValue('library_name', config('app.name', 'Alpenliby')) ?? 'Perpustakaan';

        $timingText = match (true) {
            $daysRemaining < 0 => 'sudah melewati jatuh tempo pada '.$dueDate->format('d/m/Y'),
            $daysRemaining === 0 => 'jatuh tempo HARI INI ('.$dueDate->format('d/m/Y').')',
            $daysRemaining === 1 => 'akan jatuh tempo BESOK ('.$dueDate->format('d/m/Y').')',
            default => "akan jatuh tempo dalam {$daysRemaining} hari (".$dueDate->format('d/m/Y').')',
        };

        return "Halo {$member->name},\n\n"
            ."Pengingat dari {$libraryName}: peminjaman buku berikut {$timingText}:\n"
            ."- {$bookTitles}\n\n"
            .'Mohon segera mengembalikan atau memperpanjang buku tepat waktu untuk menghindari denda. Terima kasih.';
    }

    /**
     * Build a wa.me click-to-chat URL prefilled with the reminder message.
     */
    public static function buildWhatsappWebUrl(Member $member, string $message): ?string
    {
        $number = self::normalizeWhatsappNumber($member->phone);

        if ($number === null) {
            return null;
        }

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }
}
