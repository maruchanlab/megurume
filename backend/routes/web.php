<?php

use App\Http\Controllers\Admin\ReceiptController as AdminReceiptController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\UserPasswordResetController as AdminUserPasswordResetController;
use App\Http\Controllers\Auth\InitialSetupController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\EmployeeReceiptController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\RestaurantDetailController;
use App\Http\Controllers\ReviewController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureEmployee;
use App\Http\Middleware\EnsureInitialSetupCompleted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ログイン画面
Route::view('/login', 'auth.login')->name('login');

// ログイン処理
Route::post('/login', [LoginController::class, 'store'])
    ->name('login.store');

Route::middleware('throttle:12,1')->group(function () {
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->name('password.update');
});

// ログインした人だけが利用できるURL
Route::middleware(['auth', 'auth.session', 'cache.headers:private;no_store'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

    Route::get('/', function (Request $request) {
        $user = $request->user();

        // URLを直接開いた場合も、初回登録へ案内する
        if ($user->role === 'employee' && ! $user->is_initial_setup_completed) {
            return redirect()->route('initial-setup');
        }

        if ($user->role === 'employee') {
            // 店舗登録の完了通知を、転送先の一覧で表示する。
            $request->session()->keep(['success']);

            return redirect()->route('restaurants.index');
        }

        // 管理者ホームができるまでの確認用表示
        return view('auth.status', [
            'message' => '管理者ホーム：ログイン成功',
            'user' => $user,
        ]);
    })->name('home');

    Route::get('/initial-setup', [InitialSetupController::class, 'edit'])
        ->name('initial-setup');

    Route::put('/initial-setup', [InitialSetupController::class, 'update'])
        ->name('initial-setup.update');

    // 店舗情報編集画面
    Route::get('/restaurants/{restaurant}/edit', [RestaurantController::class, 'edit'])
        ->name('restaurants.edit');
    // 店舗情報更新
    Route::put('/restaurants/{restaurant}', [RestaurantController::class, 'update'])
        ->name('restaurants.update');
    // 店舗情報削除
    Route::delete('/restaurants/{restaurant}', [RestaurantController::class, 'destroy'])
        ->name('restaurants.destroy');

    // 店舗登録画面
    Route::middleware(EnsureInitialSetupCompleted::class)->group(function () {
        Route::get('/restaurants/create', [RestaurantController::class, 'create'])
            ->name('restaurants.create');
        Route::post('/restaurants', [RestaurantController::class, 'store'])
            ->name('restaurants.store');
    });
    Route::middleware(EnsureEmployee::class)->group(function () {
        Route::controller(EmployeeReceiptController::class)->prefix('receipts')->name('receipts.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{receipt}', 'show')->whereNumber('receipt')->name('show');
            Route::get('/{receipt}/image', 'image')->whereNumber('receipt')->name('image');
        });

        Route::get('/restaurants', [RestaurantController::class, 'index'])->name('restaurants.index');
        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    });

    Route::middleware(EnsureAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])
            ->whereNumber('user')->name('users.show');
        Route::patch('/users/{user}', [AdminUserController::class, 'update'])
            ->whereNumber('user')->name('users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])
            ->whereNumber('user')->name('users.destroy');
        Route::post('/users/{user}/password-reset', [AdminUserPasswordResetController::class, 'store'])
            ->whereNumber('user')->name('users.password-reset.store');

        Route::get('/receipts', [AdminReceiptController::class, 'index'])->name('receipts.index');
        Route::get('/receipts/{receipt}', [AdminReceiptController::class, 'show'])
            ->whereNumber('receipt')->name('receipts.show');
        Route::get('/receipts/{receipt}/image', [AdminReceiptController::class, 'image'])
            ->whereNumber('receipt')->name('receipts.image');
        Route::post('/receipts/{receipt}/approve', [AdminReceiptController::class, 'approve'])
            ->whereNumber('receipt')->name('receipts.approve');

        Route::post('/receipts/{receipt}/reject', [AdminReceiptController::class, 'reject'])
            ->whereNumber('receipt')->name('receipts.reject');
    });

    // 店舗詳細画面
    Route::get(
        '/restaurants/{restaurant}',
        [RestaurantDetailController::class, 'show']
    )
        ->whereNumber('restaurant')
        ->name('restaurants.show');

    // お気に入り登録
    Route::post(
        '/restaurants/{restaurant}/favorite',
        [FavoriteController::class, 'store']
    )
        ->whereNumber('restaurant')
        ->name('restaurants.favorite.store');

    // お気に入り解除
    Route::delete(
        '/restaurants/{restaurant}/favorite',
        [FavoriteController::class, 'destroy']
    )
        ->whereNumber('restaurant')
        ->name('restaurants.favorite.destroy');

    // 口コミ登録
    Route::post(
        '/restaurants/{restaurant}/reviews',
        [ReviewController::class, 'store']
    )
        ->whereNumber('restaurant')
        ->name('restaurants.reviews.store');

    // 口コミ編集
    Route::patch(
        '/restaurants/{restaurant}/reviews/{review}',
        [ReviewController::class, 'update']
    )
        ->whereNumber('restaurant')
        ->whereNumber('review')
        ->name('restaurants.reviews.update');

    // 口コミ削除
    Route::delete(
        '/restaurants/{restaurant}/reviews/{review}',
        [ReviewController::class, 'destroy']
    )
        ->whereNumber('restaurant')
        ->whereNumber('review')
        ->name('restaurants.reviews.destroy');
});
