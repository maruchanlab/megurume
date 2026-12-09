<?php

namespace App\Http\Requests;

use App\Models\Restaurant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RestaurantIndexRequest extends FormRequest
{
    public const SORTS = [
        'newest' => '新着順',
        'rating_desc' => '評価が高い順',
        'rating_asc' => '評価が低い順',
        'price_asc' => '価格が安い順',
        'price_desc' => '価格が高い順',
    ];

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
            'keyword' => ['nullable', 'string', 'max:150'],
            'genre' => ['nullable', 'integer', Rule::exists('genres', 'id')],
            'genres' => ['nullable', 'array'],
            'genres.*' => ['integer', Rule::exists('genres', 'id')],
            'price_from' => ['nullable', 'integer', Rule::in(Restaurant::PRICE_OPTIONS)],
            // 下限が指定されているときだけ、下限以上かを確認する
            'price_to' => ['nullable', 'integer', Rule::in(Restaurant::PRICE_OPTIONS), ...($this->filled('price_from') ? ['gte:price_from'] : [])],
            'healthy_lunch' => ['nullable', 'boolean'],
            'favorite' => ['nullable', 'boolean'],
            'deleted' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ];
    }

    /**
     * 単一指定（genre）と複数指定（genres[]）をまとめて重複のないジャンルID一覧へ正規化する。
     *
     * @return list<int>
     */
    public function selectedGenreIds(): array
    {
        $validated = $this->validated();
        $ids = array_map('intval', $validated['genres'] ?? []);
        if (isset($validated['genre'])) {
            $ids[] = (int) $validated['genre'];
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keyword.string' => '店舗名は文字列で入力してください。',
            'keyword.max' => '店舗名は150文字以内で入力してください。',
            'genre.integer' => '正しいジャンルを選択してください。',
            'genre.exists' => '指定されたジャンルは存在しません。',
            'genres.array' => '正しいジャンルを選択してください。',
            'genres.*.integer' => '正しいジャンルを選択してください。',
            'genres.*.exists' => '指定されたジャンルは存在しません。',
            'price_from.integer' => '価格帯の下限は整数で指定してください。',
            'price_from.in' => '価格帯の下限は選択肢から指定してください。',
            'price_to.integer' => '価格帯の上限は整数で指定してください。',
            'price_to.in' => '価格帯の上限は選択肢から指定してください。',
            'price_to.gte' => '価格帯の上限は、下限以上の金額を指定してください。',
            'healthy_lunch.boolean' => '健康ランチ手当の指定が正しくありません。',
            'favorite.boolean' => 'お気に入りの指定が正しくありません。',
            'sort.in' => '正しい並び替え方法を選択してください。',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'keyword' => '店舗名',
            'genre' => 'ジャンル',
            'genres' => 'ジャンル',
            'price_from' => '価格帯の下限',
            'price_to' => '価格帯の上限',
            'sort' => '並び替え',
        ];
    }
}
