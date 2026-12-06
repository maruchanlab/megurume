<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    protected $errorBag = 'reviewCreate';

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->role === 'employee'
            && $user->is_initial_setup_completed;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => '星評価を選択してください。',
            'rating.integer' => '星評価は整数で選択してください。',
            'rating.between' => '星評価は1～5の範囲で選択してください。',
            'comment.string' => 'コメントを正しく入力してください。',
            'comment.max' => 'コメントは500文字以内で入力してください。',
        ];
    }
}
