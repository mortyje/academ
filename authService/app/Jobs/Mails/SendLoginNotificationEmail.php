<?php

namespace App\Jobs\Mails;

use App\Mail\LoginFromANewDevice;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

class SendLoginNotificationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(
        private readonly User $user,
        private readonly string $userAgent,
        private readonly string $token
    ) {}

    public function handle(): void
    {
        Mail::to($this->user->email)
            ->send(new LoginFromANewDevice($this->userAgent, Crypt::encrypt($this->token)));
    }

    public function failed(\Throwable $exception): void
    {
        \Log::error('SendLoginNotificationEmail failed', [
            'user_id' => $this->user->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
