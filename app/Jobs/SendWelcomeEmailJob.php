<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SendWelcomeEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public int $userId;
    public ?string $promoCode;
    public int $bonusAmount;

    public function __construct(int $userId, ?string $promoCode = null, int $bonusAmount = 100)
    {
        $this->userId = $userId;
        $this->promoCode = $promoCode;
        $this->bonusAmount = $bonusAmount;
    }

    public function handle(): void
    {
        $user = User::find($this->userId);
        
        if (!$user) {
            Log::warning("User not found: {$this->userId}");
            return;
        }

        if (empty($user->email)) {
            Log::error("User {$this->userId} has no email");
            return;
        }
        
        try {
            $emailData = [
                'user_name' => $user->name,
                'email' => $user->email,
                'bonus_amount' => $this->bonusAmount,
                'promo_code' => $this->promoCode ?? 'WELCOME2024',
                'referral_link' => 'https://example.com/ref/' . $user->id,
            ];

            $user->bonus_balance += $this->bonusAmount;
            $user->welcome_email_sent = true;
            $user->save();

            Mail::send('emails.welcome', $emailData, function ($message) use ($user) {
                $message->to($user->email, $user->name)
                    ->subject('Welcome to Our Platform!');
            });

            $emailLog = new EmailLog();
            $emailLog->user_id = $user->id;
            $emailLog->email_type = 'welcome';
            $emailLog->sent_at = now();
            $emailLog->status = 'sent';
            $emailLog->save();

            $count = Cache::get('welcome_emails_sent_today', 0);
            Cache::put('welcome_emails_sent_today', $count + 1, 86400);

            DB::table('metrics')->insert([
                'metric_name' => 'welcome_email_sent',
                'value' => 1,
                'created_at' => now(),
            ]);

            Log::info("Welcome email sent to user {$this->userId}");

        } catch (\Exception $e) {
            Log::error("Failed to send welcome email to user {$this->userId}: " . $e->getMessage());
            
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("SendWelcomeEmailJob failed for user {$this->userId}: " . $exception->getMessage());
        
        try {
            Mail::raw(
                "Failed to send welcome email to user {$this->userId}",
                function ($message) {
                    $message->to('admin@example.com')
                        ->subject('Job Failed');
                }
            );
        } catch (\Exception $e) {
        }
    }

    public function retryUntil(): \DateTime
    {
        return now()->addHours(2);
    }

    public function backoff(): int
    {
        return 30;
    }
}
