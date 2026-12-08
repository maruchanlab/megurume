<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminUserIndexRequest extends FormRequest
{
    public const SORTS = [
        'kana_asc' => '五十音順',
        'kana_desc' => '五十音逆順',
        'employee_id_asc' => '社員ID昇順',
        'employee_id_desc' => '社員ID降順',
    ];

    protected $redirectRoute = 'admin.users.index';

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
            'keyword' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
            'deleted' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keyword.max' => '絞り込みは100文字以内で入力してください。',
            'sort.in' => '並び替えは一覧の選択肢から選んでください。',
        ];
    }
}
