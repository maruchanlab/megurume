<?php

namespace App\Services;

use App\Exceptions\RegistrationMailException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use SensitiveParameter;
use Throwable;

class UserRegistrationService
{
    public const INITIAL_PASSWORD_LENGTH = 12;

    public function __construct(private readonly MailSender $mailSender) {}

    /**
     * 管理者が入力した社員を登録し、初期パスワードをメールで送る。
     * メールを送れなかった場合は登録も取り消し、ログインできない社員を残さない。
     *
     * @param  array{full_name: string, employee_id: string, email: string}  $attributes
     *
     * @throws RegistrationMailException
     */
    public function register(array $attributes, ?MailPreview $preview = null): User
    {
        // 初期パスワードを本文に含むため、本文をログに保存するメール設定では送らない。
        $mailer = config('mail.default');
        if ($preview === null && in_array(config("mail.mailers.{$mailer}.transport"), ['log', 'failover'], true)) {
            throw new RegistrationMailException('初期パスワードのメールには、本文をログに保存しないメール設定が必要です。');
        }

        $password = Str::password(self::INITIAL_PASSWORD_LENGTH);

        return DB::transaction(function () use ($attributes, $password, $preview): User {
            $user = new User([
                'full_name' => $attributes['full_name'],
                'employee_id' => $attributes['employee_id'],
                'email' => $attributes['email'],
            ]);
            // 権限と状態は入力値ではなく、サーバー側で決める。
            $user->password = Hash::make($password);
            $user->role = 'employee';
            $user->failed_login_attempts = 0;
            $user->is_initial_setup_completed = false;
            $user->save();

            $this->sendInitialPassword($user, $password, $preview);

            return $user;
        });
    }

    private function sendInitialPassword(User $user, #[SensitiveParameter] string $password, ?MailPreview $preview): void
    {
        $subject = 'メグルメのアカウント登録のお知らせ';

        // ロゴURLはMailSender::sendBrandedと同じ条件で、httpsのURLだけを使う。
        $logoUrl = trim((string) config('mail.brand_logo_url'));
        if (! filter_var($logoUrl, FILTER_VALIDATE_URL) || parse_url($logoUrl, PHP_URL_SCHEME) !== 'https') {
            $logoUrl = null;
        }

        $html = view('emails.user-registered', [
            'subject' => $subject,
            'body' => '',
            'logoUrl' => $logoUrl,
            'actionUrl' => rtrim(config('app.url'), '/').route('login', absolute: false),
            'user' => $user,
            'password' => $password,
        ])->render();

        try {
            $this->mailSender->sendHtml($user->email, $subject, $html, $preview);
        } catch (Throwable $exception) {
            throw new RegistrationMailException('初期パスワードのメールを送信できませんでした。', previous: $exception);
        }
    }
}
