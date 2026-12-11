<?php

namespace App\Services;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use RuntimeException;
use SensitiveParameter;

class MailSender
{
    public function send(string $to, string $subject, string $body): void
    {
        $this->deliver($to, $subject, ['raw' => $body]);
    }

    public function sendHtml(string $to, string $subject, #[SensitiveParameter] string $body, ?MailPreview $preview = null): void
    {
        if ($preview !== null) {
            $preview->capture($to, $subject, $body);

            return;
        }

        $this->deliver($to, $subject, ['html' => new HtmlString($body)]);
    }

    public function sendBranded(
        string $to,
        string $subject,
        string $body,
        #[SensitiveParameter] ?string $actionUrl = null,
        string $view = 'emails.branded',
        ?MailPreview $preview = null,
    ): void {
        $logoUrl = trim((string) config('mail.brand_logo_url'));
        if (! filter_var($logoUrl, FILTER_VALIDATE_URL) || parse_url($logoUrl, PHP_URL_SCHEME) !== 'https') {
            $logoUrl = null;
        }

        $data = ['subject' => $subject, 'body' => $body, 'logoUrl' => $logoUrl, 'actionUrl' => $actionUrl];

        if ($preview !== null) {
            $preview->capture($to, $subject, view($view, $data)->render(), $actionUrl);

            return;
        }

        $this->deliver(
            $to,
            $subject,
            ['html' => $view, 'raw' => $actionUrl === null ? $body : $body."\n\n".$actionUrl],
            $data,
        );
    }

    private function deliver(string $to, string $subject, array $view, array $data = []): void
    {
        $sentMessage = Mail::send($view, $data, function (Message $message) use ($to, $subject): void {
            $message->to($to)->subject($subject);
        });

        // 送信前イベントが取り消すとLaravelはnullを返す。配送時の例外は呼び出し元に伝える。
        if ($sentMessage === null) {
            throw new RuntimeException('メール送信が取り消されました。');
        }
    }
}
