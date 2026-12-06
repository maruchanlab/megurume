<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRestaurantRequest extends FormRequest
{
    /**
     * このリクエストを実行する権限があるか判定する
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーションルール
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // 店舗名
            'name' => ['required', 'string', 'max:150'],

            // 住所
            'address' => ['required', 'string', 'max:255'],

            // 電話番号
            'phone_number' => ['nullable', 'string', 'max:20'],

            // 店休日
            'closed_days' => ['nullable', 'string', 'max:100'],

            // 価格帯
            'price_min' => ['nullable', 'integer', 'between:0,4294967295'],
            'price_max' => ['nullable', 'integer', 'between:0,4294967295', ...($this->filled('price_min') ? ['gte:price_min'] : [])],

            // ジャンル（最低1つは必須）
            'genre_id_1' => ['required', 'integer', 'exists:genres,id'],
            'genre_id_2' => ['nullable', 'integer', 'exists:genres,id'],
            'genre_id_3' => ['nullable', 'integer', 'exists:genres,id'],
            'genre_id_4' => ['nullable', 'integer', 'exists:genres,id'],
            'genre_id_5' => ['nullable', 'integer', 'exists:genres,id'],

            // 店舗写真（任意・1枚）
            'store_image' => ['nullable', 'image'],

            // 料理写真（任意・最大5枚）
            'food_images' => ['nullable', 'array', 'list', 'max:5'],
            'food_images.*' => ['image'],
        ];
    }

    public function messages(): array
    {
        return [
            'price_max.gte' => '最高価格は最低価格以上にしてください。',
            'price_min.between' => '最低価格は0〜4,294,967,295円の範囲で入力してください。',
            'price_max.between' => '最高価格は0〜4,294,967,295円の範囲で入力してください。',
            'food_images.list' => '料理写真を選び直してください。',
        ];
    }
}
