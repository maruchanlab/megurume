{{-- 管理者がユーザーを登録したときに送る、初期パスワードのお知らせ --}}
@extends('emails.branded')

@section('message')
    <p style="margin: 0 0 16px; font-size: 16px; line-height: 1.7;">
        {{ $user->full_name }} 様<br>
        メグルメのアカウントが登録されました。以下の社員IDと初期パスワードでログインしてください。
    </p>
    <table role="presentation" cellspacing="0" cellpadding="0"
        style="width: 100%; border: 1px solid #e7e5e4; background: #fafaf9; font-size: 16px;">
        <tr>
            <th scope="row" style="padding: 10px 12px; text-align: left; font-weight: bold; white-space: nowrap;">社員ID</th>
            <td style="padding: 10px 12px; font-family: monospace;">{{ $user->employee_id }}</td>
        </tr>
        <tr>
            <th scope="row" style="padding: 10px 12px; text-align: left; font-weight: bold; white-space: nowrap;">初期パスワード</th>
            <td style="padding: 10px 12px; font-family: monospace;" data-initial-password>{{ $password }}</td>
        </tr>
    </table>
    <p style="margin: 16px 0 0; font-size: 16px; line-height: 1.7;">
        初回ログイン後に、フリガナ・電話番号などの登録と、新しいパスワードの設定を行ってください。
    </p>
@endsection

@section('action-label', 'ログイン画面を開く')

@section('after-action')
    <p style="margin: 20px 0 0; color: #57534e; font-size: 14px; line-height: 1.7;">
        このメールに心当たりがない場合は、管理者にご連絡ください。
    </p>
@endsection
