<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Config;

/**
 * The reset email (SPEC US-03): in Vietnamese, linking to the SPA's reset screen, since
 * headless Fortify has no reset page of its own.
 */
final class ResetPasswordLink extends ResetPassword
{
    /**
     * @param  User  $notifiable
     */
    public function toMail($notifiable): MailMessage
    {
        $minutes = Config::integer('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Đặt lại mật khẩu IELTS Prep')
            ->greeting("Xin chào {$notifiable->name},")
            ->line('Bạn vừa yêu cầu đặt lại mật khẩu cho tài khoản IELTS Prep.')
            ->action('Đặt lại mật khẩu', $this->resetUrl($notifiable))
            ->line("Link hết hạn sau {$minutes} phút.")
            ->line('Nếu bạn không yêu cầu, hãy bỏ qua email này — mật khẩu vẫn giữ nguyên.')
            ->salutation('IELTS Prep');
    }

    /**
     * @param  User  $notifiable
     */
    protected function resetUrl($notifiable): string
    {
        return rtrim(Config::string('app.frontend_url'), '/').'/reset-password?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
