<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReceiptIndexRequest;
use App\Http\Requests\RejectReceiptRequest;
use App\Models\Receipt;
use App\Support\ReceiptImages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 管理者側の領収書：一覧・確認・承認／却下。
 */
class ReceiptController extends Controller
{
    public const PER_PAGE = 10;

    public function index(AdminReceiptIndexRequest $request): View
    {
        $filters = $request->validated();

        $receipts = Receipt::query()
            // 提出者・店舗は論理削除済みでも表示する（Model側でwithTrashed済み）
            ->with(['user', 'restaurant'])
            ->when($filters['date_from'] ?? null, fn ($query, string $from) => $query->whereDate('receipt_date', '>=', $from))
            ->when($filters['date_to'] ?? null, fn ($query, string $to) => $query->whereDate('receipt_date', '<=', $to))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderByDesc('receipt_date')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.receipts.index', [
            'receipts' => $receipts,
            'filters' => $filters,
        ]);
    }

    public function show(Receipt $receipt): View
    {
        $receipt->load(['user', 'restaurant', 'reviewer']);

        return view('admin.receipts.show', [
            'receipt' => $receipt,
            'hasImage' => ReceiptImages::exists($receipt->image_key),
        ]);
    }

    public function image(Receipt $receipt): StreamedResponse
    {
        abort_unless(ReceiptImages::exists($receipt->image_key), 404);

        return ReceiptImages::response($receipt->image_key);
    }

    public function recordPayment(Request $request, Receipt $receipt): RedirectResponse
    {
        $payment = $request->validate([
            'paid_on' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
        ], [
            'paid_on.required' => '手当支給日を入力してください。',
            'paid_on.date_format' => '手当支給日を正しい日付で入力してください。',
            'paid_on.after_or_equal' => '手当支給日を正しい日付で入力してください。',
        ]);

        $recorded = DB::transaction(function () use ($receipt, $payment): bool {
            $current = Receipt::query()->lockForUpdate()->findOrFail($receipt->getKey());
            if ($current->status !== Receipt::STATUS_APPROVED) {
                return false;
            }

            $current->paid_on = $payment['paid_on'];

            return $current->save();
        });

        return redirect()->route('admin.receipts.show', $receipt)
            ->with($recorded ? 'status' : 'error', $recorded
                ? '手当支給日を保存しました。'
                : '手当支給日は承認済みの領収書に登録できます。');
    }

    public function approve(Request $request, Receipt $receipt): RedirectResponse
    {
        $updated = $this->review($request, $receipt, [
            'status' => Receipt::STATUS_APPROVED,
            'rejection_comment' => null,
        ]);

        return $this->finish($receipt, $updated, '領収書を承認しました。');
    }

    public function reject(RejectReceiptRequest $request, Receipt $receipt): RedirectResponse
    {
        $updated = $this->review($request, $receipt, [
            'status' => Receipt::STATUS_REJECTED,
            'rejection_comment' => $request->validated('rejection_comment'),
        ], $request->validated('expected_status', Receipt::STATUS_PENDING));

        return $this->finish($receipt, $updated, '領収書を却下しました。');
    }

    /**
     * 確認画面を開いた時点の状態と一致するときだけ、状態・処理者・処理日時を更新する。
     * 更新条件に状態を含めるので、連続クリックや同時操作でも1回しか処理されない。
     *
     * @param  array<string, mixed>  $values
     */
    private function review(Request $request, Receipt $receipt, array $values, string $expectedStatus = Receipt::STATUS_PENDING): bool
    {
        return Receipt::query()
            ->whereKey($receipt->getKey())
            ->where('status', $expectedStatus)
            ->update($values + [
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ]) === 1;
    }

    private function finish(Receipt $receipt, bool $updated, string $message): RedirectResponse
    {
        if (! $updated) {
            return redirect()
                ->route('admin.receipts.show', $receipt)
                ->with('error', 'この領収書はすでに処理済みです。');
        }

        return redirect()
            ->route('admin.receipts.index')
            ->with('status', $message);
    }
}
