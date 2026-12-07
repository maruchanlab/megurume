<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminUserIndexRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

/**
 * 管理者側のユーザー管理：一覧。
 */
class UserController extends Controller
{
    public const PER_PAGE = 10;

    public function index(AdminUserIndexRequest $request): View
    {
        $filters = $request->validated();

        $users = User::query()
            ->where('role', 'employee')
            ->when($filters['keyword'] ?? null, function (Builder $query, string $keyword): void {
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
}