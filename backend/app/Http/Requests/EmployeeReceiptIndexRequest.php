<?php

namespace App\Http\Requests;

use App\Models\Receipt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeReceiptIndexRequest extends FormRequest
{
    public const STATUSES = [
        Receipt::STATUS_PENDING => '未承認',
        Receipt::STATUS_APPROVED => '承認',
        Receipt::STATUS_REJECTED => '却下',
    ];

    protected $redirectRoute = 'receipts.index';

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('date_from') ? ['after_or_equal:date_from'] : [])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => '承認状況を選択肢から指定してください。',
            'date_from.date_format' => '利用日の開始日を正しく入力してください。',
            'date_to.date_format' => '利用日の終了日を正しく入力してください。',
            'date_to.after_or_equal' => '終了日は開始日以降の日付を指定してください。',
        ];
    }
}
