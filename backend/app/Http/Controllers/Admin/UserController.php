<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RegistrationMailException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminStoreUserRequest;
use App\Http\Requests\AdminUpdateUserRequest;
use App\Http\Requests\AdminUserIndexRequest;
use App\Models\User;
use App\Services\MailPreview;
use App\Services\UserRegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * 管理者側のユーザー管理：一覧・登録・参照・編集・削除。
 */
class UserController extends Controller
{
    public const PER_PAGE = 10;

    public function index(AdminUserIndexRequest $request): View
    {
        $filters = $request->validated();

        $users = User::query()
            ->where('role', 'employee')
            ->when($request->boolean('deleted'), fn (Builder $query) => $query->onlyTrashed())
            ->when($filters['keyword'] ?? null, function (Builder $query, string $keyword): void {
                // %と_は検索文字として扱い、ワイルドカードにしない
                $escaped = '%'.preg_replace('/[!%_]/', '!$0', $keyword).'%';
                $query->where(fn (Builder $query) => $query
                    ->whereRaw("full_name LIKE ? ESCAPE '!'", [$escaped])
                    ->orWhereRaw("employee_id LIKE ? ESCAPE '!'", [$escaped]));
            });

        // ふりがな未登録のユーザーは、どちらの五十音順でも最後に表示する
        match ($filters['sort'] ?? 'kana_asc') {
            'kana_desc' => $users->orderByRaw('full_name_kana is null')->orderByDesc('full_name_kana'),
            'employee_id_asc' => $users->orderBy('employee_id'),
            'employee_id_desc' => $users->orderByDesc('employee_id'),
            default => $users->orderByRaw('full_name_kana is null')->orderBy('full_name_kana'),
        };

        $users = $users->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'sorts' => AdminUserIndexRequest::SORTS,
        ]);
    }

    /**
     * ユーザーを登録し、初期パスワードをメールで送る。
     */
    public function store(AdminStoreUserRequest $request, UserRegistrationService $registration): RedirectResponse|Response
    {
        $preview = MailPreview::forLocalDemo();

        try {
            $registration->register($request->validated(), $preview);
        } catch (UniqueConstraintViolationException) {
            // 入力チェックの後に、同じ社員ID・メールアドレスが別の操作で登録された場合
            throw ValidationException::withMessages([
                'employee_id' => AdminStoreUserRequest::DUPLICATE_MESSAGE,
            ])->errorBag('createUser')->redirectTo(route('admin.users.index'));
        } catch (RegistrationMailException $exception) {
            // 原因はログで確認できるようにし、画面には登録していないことを伝える
            report($exception);

            return redirect()->route('admin.users.index')
                ->withInput()
                ->withErrors([
                    'email' => '初期パスワードのメールを送信できなかったため、登録していません。メール設定を確認してください。',
                ], 'createUser');
        }

        if ($preview !== null) {
            return $preview->response();
        }

        return redirect()->route('admin.users.index')
            ->with('status', 'ユーザーを登録し、初期パスワードをメールで送信しました。');
    }

    public function show(User $user): View
    {
        // 一覧と同じく、社員だけを参照の対象にする
        abort_unless($user->role === 'employee', 404);

        return view('admin.users.show', ['user' => $user]);
    }

    public function update(AdminUpdateUserRequest $request, User $user): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $user): void {
                // 本人のマイページ更新などと同時に行われても、更新直前の状態で処理する
                $target = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
                abort_unless($target->role === 'employee', 404);

                if ($request->validated('email') !== $target->email) {
                    // 再設定トークンはメールアドレスをキーにしているため、変更前のアドレスの分を失効させる
                    Password::broker()->deleteToken($target);
                }

                $target->fill($request->safe()->only([
                    'full_name', 'full_name_kana', 'phone_number', 'email',
                ]));
                $target->save();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => AdminUpdateUserRequest::DUPLICATE_MESSAGE,
            ])->errorBag('updateUser')->redirectTo(route('admin.users.show', $user));
        }

        return redirect()->route('admin.users.show', $user)
            ->with('status', 'ユーザー情報を更新しました。');
    }

    /**
     * ユーザーを論理削除する。登録済みの店舗・口コミ・領収書は残す。
     */
    public function destroy(User $user): RedirectResponse
    {
        DB::transaction(function () use ($user): void {
            $target = User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            // 同時に削除された場合は、そのまま一覧へ戻る
            if ($target === null) {
                return;
            }

            abort_unless($target->role === 'employee', 404);

            // 削除後に再設定リンクからパスワードを変えられないよう、発行済みのリンクを無効にする
            Password::broker()->deleteToken($target);
            $target->delete();
        });

        // 削除したユーザーは論理削除で認証の対象外になるため、次の操作でログアウト状態になる
        return redirect()->route('admin.users.index')
            ->with('status', "{$user->full_name}さんを削除しました。");
    }
}
