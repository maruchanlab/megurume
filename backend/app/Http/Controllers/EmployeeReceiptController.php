<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class EmployeeReceiptController extends Controller
{
    private const STATUSES = ['pending' => '未承認', 'approved' => '承認', 'rejected' => '却下'];

    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(array_keys(self::STATUSES))]]);
        $status = $filters['status'] ?? null;
        $receipts = $this->ownReceipts($request)
            ->when($status, fn (Builder $query) => $query->where('receipts.status', $status))
            ->orderByDesc('receipts.submitted_at')->orderByDesc('receipts.id')
            ->paginate(10)->withQueryString();

        return view('receipts.index', ['receipts' => $receipts, 'statuses' => self::STATUSES, 'status' => $status]);
    }

    public function create(Request $request): View
    {
        return view('receipts.create', [
            'restaurants' => $this->eligibleRestaurants()->orderBy('created_at')->orderBy('id')->get(['id', 'name']),
            'selected' => $request->integer('restaurant_id'),
        ]);
    }

    public function store(StoreReceiptRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $path = null;
        try {
            DB::transaction(function () use ($data, $request, &$path) {
                // 店舗設定の変更と提出が重なった場合も、提出時点の対象条件を確認する。
                $restaurant = $this->eligibleRestaurants()->where('id', $data['restaurant_id'])
                    ->lockForUpdate()->first(['id']);
                if (! $restaurant) {
                    throw ValidationException::withMessages(['restaurant_id' => '健康ランチ対象の店舗を選択してください。']);
                }

                $path = $data['image']->store('receipts', 'local');
                if (! $path) {
                    throw new RuntimeException('領収書画像を保存できませんでした。');
                }
                DB::table('receipts')->insert([
                    'user_id' => $request->user()->id,
                    'restaurant_id' => $restaurant->id,
                    'amount' => $data['amount'],
                    'receipt_date' => $data['receipt_date'],
                    'image_key' => $path,
                    'submitted_at' => now(),
                    'status' => 'pending',
                ]);
            });
        } catch (Throwable $exception) {
            if ($path && ! Storage::disk('local')->delete($path)) {
                report(new RuntimeException('保存失敗後の領収書画像を削除できませんでした。'));
            }
            throw $exception;
        }

        return to_route('receipts.index')->with('success', '提出完了');
    }

    public function show(Request $request, string $receipt): View
    {
        return view('receipts.show', [
            'receipt' => $this->ownReceipts($request)->where('receipts.id', $receipt)->firstOrFail(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function image(Request $request, string $receipt): StreamedResponse
    {
        $record = $this->ownReceipts($request)->where('receipts.id', $receipt)->firstOrFail();
        $disk = Storage::disk('local');
        abort_unless($disk->exists($record->image_key), 404);

        return $disk->response($record->image_key, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function eligibleRestaurants(): Builder
    {
        return DB::table('restaurants')->whereNull('deleted_at')->where('is_healthy_lunch_eligible', true);
    }

    private function ownReceipts(Request $request): Builder
    {
        // 履歴には論理削除された店舗名も残す。
        return DB::table('receipts')->join('restaurants', 'restaurants.id', '=', 'receipts.restaurant_id')
            ->where('receipts.user_id', $request->user()->id)
            ->select('receipts.*', 'restaurants.name as restaurant_name');
    }
}
