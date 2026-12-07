<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateInitialSetupRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InitialSetupController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role !== 'employee') {
            return redirect()->route('home');
        }

        if ($user->is_initial_setup_completed === true) {
            return redirect()->route('home');
        }

        return view('auth.initial-setup', [
            'user' => $user,
        ]);
    }

    public function update(
        UpdateInitialSetupRequest $request
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validated();

        DB::transaction(function () use ($user, $data): void {
            $current = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($current->role === 'employee' && ! $current->is_initial_setup_completed, 403);

            $current->full_name_kana = $data['full_name_kana'];
            $current->phone_number = $data['phone_number'];
            $current->username = $data['username'];
            // 入力がハッシュ形式の文字列でも、入力されたパスワードとしてハッシュ化する。
            $current->password = Hash::make($data['password']);
            $current->is_initial_setup_completed = true;
            $current->save();
        });
        $user->refresh();
        $request->session()->regenerate(true);

        return redirect()->route('home');
    }
}
