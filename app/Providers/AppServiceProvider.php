<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use Illuminate\Auth\Notifications\ResetPassword;

use Illuminate\Notifications\Messages\MailMessage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = env('FRONTEND_URL', 'http://localhost:5173') . "/reset-password?token={$token}&email={$notifiable->getEmailForPasswordReset()}";

            return (new MailMessage)
                ->subject('Pemberitahuan Reset Password - KosKita')
                ->greeting('Halo!')
                ->line('Anda menerima email ini karena kami menerima permintaan reset password untuk akun KosKita Anda.')
                ->action('Reset Password', $url)
                ->line('Link reset password ini akan kadaluarsa dalam 10 menit.')
                ->line('Jika Anda tidak merasa meminta reset password, abaikan saja email ini.');
        });
    }
}
