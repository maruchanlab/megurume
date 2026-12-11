<?php

namespace App\Services;

use Illuminate\Http\Response;
use SensitiveParameter;

final class MailPreview
{
    /** @var array{to: string, subject: string, html: string, resetPath: ?string} */
    private array $message;

    private function __construct() {}

    public static function forLocalDemo(): ?self
    {
        return self::enabled() ? new self : null;
    }

    public static function enabled(): bool
    {
        return app()->environment('local') && config('mail.demo_preview') === true;
    }

    public function capture(string $to, string $subject, #[SensitiveParameter] string $html, #[SensitiveParameter] ?string $actionUrl = null): void
    {
        $path = $actionUrl === null ? null : parse_url($actionUrl, PHP_URL_PATH);

        $this->message = [
            'to' => $to,
            'subject' => $subject,
            'html' => $html,
            'resetPath' => is_string($path) && str_starts_with($path, '/reset-password/') ? $path : null,
        ];
    }

    public function response(): Response
    {
        // プレビューは実行したPOSTへの応答だけに含める。ログ・セッション・DBに本文を保存しない。
        return response()->view('admin.users.mail-preview', $this->message)->withHeaders([
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Frame-Options' => 'DENY',
        ]);
    }
}
