<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 管理者のユーザー登録（ユーザー一覧画面のポップアップ）の入力チェック。
 */
class AdminStoreUserRequest extends FormRequest
{
    public const DUPLICATE_MESSAGE = '社員IDまたはメールアドレスは既に使用されています。';

    protected $redirectRoute = 'admin.users.index';

    // 一覧の絞り込みエラーと分けて、登録ポップアップの中に表示する
    protected $errorBag = 'createUser';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:100'],
            // 削除済みユーザーの社員ID・メールアドレスもDBに残るため、削除済みを含めて重複を確認する
            'employee_id' => ['bail', 'required', 'string', 'max:30', Rule::unique(User::class)],
            'email' => ['bail', 'required', 'email', 'max:254', Rule::unique(User::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'full_name' => '氏名',
            'employee_id' => '社員ID',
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
}
