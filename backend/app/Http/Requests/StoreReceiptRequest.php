<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReceiptRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'restaurant_id' => ['bail', 'required', 'integer', 'min:1'],
            'amount' => ['bail', 'required', 'integer', 'between:1,4294967295'],
            'receipt_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'image' => ['bail', 'required', 'image', 'mimes:jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.required' => 'すべて入力してください',
            'restaurant_id.*' => '対象店舗を選択してください。',
            'amount.*' => '金額は1～4,294,967,295円の整数で入力してください。',
            'receipt_date.*' => '利用日を正しく入力してください。',
            'image.*' => '画像は2 MiB以下のJPEGまたはPNGを選択してください。',
        ];
    }
}
