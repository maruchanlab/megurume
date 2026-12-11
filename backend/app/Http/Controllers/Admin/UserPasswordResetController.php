<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MailPreview;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Throwable;

/**
 * 管理者側のユーザー管理：パスワード再設定メールの送信。
 */
class UserPasswordResetController extends Controller
{
    public function store(User $user, PasswordResetService $passwordReset): RedirectResponse|Response
    {
        // 一覧・参照と同じく、社員だけを対象にする
        abort_unless($user->role === 'employee', 404);

        $preview = MailPreview::forLocalDemo();

        try {
            // PasswordResetServiceは、送信の前後でDBトランザクションを分けているため、ここでは囲まない
            $status = $passwordReset->sendLink($user, $preview);
        } catch (Throwable $exception) {
            // 原因はログで確認できるようにし、画面には送れなかったことだけを伝える
            report($exception);

            return back()->withErrors([
                'password_reset' => '再設定メールを送信できませんでした。メール設定を確認してください。',
            ]);
        }

        if ($status === Password::RESET_LINK_SENT && $preview !== null) {
            return $preview->response();
        }

        return match ($status) {
            Password::RESET_LINK_SENT => back()
                ->with('status', "{$user->full_name}さんにパスワード再設定メールを送信しました。"),
            Password::RESET_THROTTLED => back()->withErrors([
                'password_reset' => '再設定メールは送信したばかりです。1分ほど待ってから、もう一度お試しください。',
            ]),
            default => back()->withErrors([
                'password_reset' => 'このユーザーには再設定メールを送信できません。',
            ]),
        };
    }
}
