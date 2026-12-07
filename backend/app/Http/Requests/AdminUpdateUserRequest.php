<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 管理者のユーザー情報編集（ユーザー参照画面のポップアップ）の入力チェック。
 */
class AdminUpdateUserRequest extends FormRequest
{
    public const DUPLICATE_MESSAGE = '社員IDまたはメールアドレスは既に使用されています。';

    // 参照画面の表示とは分けて、編集ポップアップの中に表示する
    protected $errorBag = 'updateUser';

    public function authorize(): bool
    {
        // 入力チェックより先に、編集対象が社員かを確認する（参照画面と同じく管理者は対象外）
        abort_unless($this->route('user')->role === 'employee', 404);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'full_name' => ['required', 'string', 'max:100'],
            'full_name_kana' => ['required', 'string', 'max:100'],
            'employee_id' => ['bail', 'required', 'string', 'max:30', Rule::unique(User::class)->ignore($user)],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'email' => ['bail', 'required', 'email', 'max:254', Rule::unique(User::class)->ignore($user)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'full_name' => '氏名',
            'full_name_kana' => 'フリガナ',
            'employee_id' => '社員ID',
            'phone_number' => '電話番号',
            'email' => 'メールアドレス',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください。',
            'string' => ':attributeは文字列で入力してください。',
            'max.string' => ':attributeは:max文字以内で入力してください。',
            'email.email' => 'メールアドレスの形式で入力してください。',
            'employee_id.unique' => 'この社員IDは既に使用されています。',
            'email.unique' => 'このメールアドレスは既に使用されています。',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('admin.users.show', $this->route('user'));
    }
}
