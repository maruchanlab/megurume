<?php

namespace App\Support;

use App\Models\DailyRecommendation;
use Database\Seeders\AdminSeeder;
use Database\Seeders\GenreSeeder;
use Database\Seeders\SystemTestSeeder;
use Faker\Factory;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SampleData
{
    // 外部キーで参照する側から削除し、テーブルとMigration履歴は残す。
    public const TABLES = [
        'daily_recommendations', 'favorites', 'reviews', 'receipts',
        'restaurants', 'genres', 'users', 'password_reset_tokens',
        'sessions', 'personal_access_tokens',
    ];

    public function ensureDevelopmentEnvironment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('サンプル操作はlocal・testing環境でのみ実行できます。');
        }
    }

    public function hasData(): bool
    {
        foreach (array_slice(self::TABLES, 0, 7) as $table) {
            if ($table === 'genres' || ! Schema::hasTable($table)) {
                continue;
            }
            $query = DB::table($table);
            if ($table === 'users') {
                $query->where('employee_id', '!=', 'admin');
            }
            if ($query->exists()) {
                return true;
            }
        }

        return false;
    }

    public function reset(): void
    {
        $this->ensureDevelopmentEnvironment();
        DB::transaction(function () {
            if (Schema::hasTable('users')) {
                app(AdminSeeder::class)->run();
            }
            $this->deleteRows();
        });
        $this->deleteImages('sample-data');
    }

    public function setup(string $pattern, int $users, int $restaurants, int $seed, bool $reset): void
    {
        $this->ensureDevelopmentEnvironment();
        $oldDirectories = Storage::disk('public')->directories('sample-data');
        $privateDirectories = Storage::disk('local')->directories('sample-data');
        $directory = 'sample-data/'.Str::uuid();
        $systemTest = in_array($pattern, ['system-test', 'system-test-start'], true);

        try {
            DB::transaction(function () use ($pattern, $users, $restaurants, $seed, $reset, $directory, $systemTest) {
                if (! $reset && $this->hasData()) {
                    throw new RuntimeException('既存データがあります。作り直す場合は --reset を付けてください。');
                }

                if ($reset || $systemTest) {
                    $profile = $systemTest ? [
                        'username' => 'かんり',
                        'full_name' => '管理者',
                        'full_name_kana' => 'カンリシャ',
                        'phone_number' => null,
                    ] : [];
                    app(AdminSeeder::class)->run($profile);
                }

                if ($reset) {
                    $this->deleteRows();
                }

                if ($systemTest) {
                    $employeeIds = $this->seedSystemTestUsers();
                    if ($pattern === 'system-test') {
                        $this->seedSystemTestRestaurants($directory, $employeeIds);
                    }

                    return;
                }

                app(SystemTestSeeder::class)->run();

                if ($pattern !== 'basic') {
                    $this->generate($pattern, $users, $restaurants, $seed, $directory);
                }
            });
        } catch (Throwable $exception) {
            $this->deleteImages($directory);
            throw $exception;
        }

        // DBの作り直しに成功してから、以前のサンプル画像を片付ける。
        if ($reset) {
            foreach (array_unique([...$oldDirectories, ...$privateDirectories]) as $oldDirectory) {
                $this->deleteImages($oldDirectory);
            }
        }
    }

    public function counts(): array
    {
        $counts = [];
        foreach (array_slice(self::TABLES, 0, 7) as $table) {
            $counts[] = [$table, DB::table($table)->count()];
        }

        return $counts;
    }

    private function deleteRows(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table)) {
                // Modelのdeleteと異なり、deleted_atの有無にかかわらず物理削除する。
                $query = DB::table($table);
                if ($table === 'users') {
                    $query->where('employee_id', '!=', 'admin');
                }
                $query->delete();
            }
        }
    }

    /** @return array<string, int> */
    private function seedSystemTestUsers(): array
    {
        app(GenreSeeder::class)->run();
        $now = now();
        $employees = [
            ['shain1', 'たなか', '田中和明', 'タナカカズアキ', 2, '1234', false],
            ['shain2', 'あい', '佐藤愛', 'サトウアイ', 7, '2345', true],
            ['shain3', 'たろう', '坂本太郎', 'サカモトタロウ', 4, '3456', true],
            ['shain4', 'さとう', '佐藤次郎', 'サトウジロウ', 5, '4567', true],
            ['shain5', 'じろう', '山田次郎', 'ヤマダジロウ', 6, '5678', false],
            ['lock01', '制限確認', '制限 確認', 'セイゲンカクニン', 9, 'Test-login-01!', true],
            ['pw01', '変更確認', '変更 確認', 'ヘンコウカクニン', 10, 'Test-login-01!', true],
            ['reset01', '再設定確認', '再設定 確認', 'サイセッテイカクニン', 11, 'Test-login-01!', true],
            ['delete01', '削除確認', '削除 確認', 'サクジョカクニン', 12, 'Test-login-01!', true],
            ['view01', '表示確認1', '表示 確認1', 'ヒョウジカクニン1', 15, 'Test-login-01!', true],
            ['view02', '表示確認2', '表示 確認2', 'ヒョウジカクニン2', 16, 'Test-login-01!', true],
            ['view03', '表示確認3', '表示 確認3', 'ヒョウジカクニン3', 17, 'Test-login-01!', true],
            ['view04', '表示確認4', '表示 確認4', 'ヒョウジカクニン4', 18, 'Test-login-01!', true],
        ];

        $employeeIds = [];
        foreach ($employees as [$employeeId, $username, $name, $kana, $emailNumber, $password, $initialSetup]) {
            $employeeIds[$employeeId] = DB::table('users')->insertGetId([
                'employee_id' => $employeeId,
                'username' => $username,
                'full_name' => $name,
                'full_name_kana' => $kana,
                'phone_number' => $initialSetup ? '000-0000-0000' : null,
                'email' => sprintf('test%02d@maruchan.dev', $emailNumber),
                'password' => Hash::make($password),
                'role' => 'employee',
                'is_initial_setup_completed' => $initialSetup,
                'failed_login_attempts' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $employeeIds;
    }

    /** @param array<string, int> $employeeIds */
    private function seedSystemTestRestaurants(string $directory, array $employeeIds): void
    {
        $genres = DB::table('genres')->pluck('id', 'display_order');
        $assetDirectory = database_path('seeders/assets/system-test');
        $photoNames = require $assetDirectory.'/restaurant-photos.php';
        $publicDisk = Storage::disk('public');

        $restaurants = [
            ['からから', '木', 1000, '11-23', [1, 2, 8]],
            ['がっちゃん', '水', 1500, '01-02', [2, 7]],
            ['ちゃんちゃんこ', '月', 2000, '05-09', [12]],
            ['ぱんや', '日', 500, '04-02', [12]],
            ['１３', '火', 500, '07-11', [11]],
            ['かりーや', '金', 2000, '03-13', [5]],
            ['さらすぱ', '月', 1400, '09-20', [9]],
            ['ぴっざ', '水', 2500, '09-15', [9]],
            ['担々麺始めました', '土', 1000, '12-01', [10]],
            ['きっとかっと', '土', 1000, '03-08', [12]],
        ];

        $photoColumns = ['store_image', 'food_image_1', 'food_image_2', 'food_image_3'];
        foreach ($restaurants as $index => [$name, $closed, $max, $monthDay, $genreNumbers]) {
            $date = '2026-'.$monthDay.' 00:00:00';
            $row = [
                'name' => $name,
                'address' => '福岡県福岡市東区松香台２丁目３−１',
                'closed_days' => $closed,
                'price_min' => 1,
                'price_max' => $max,
                'is_healthy_lunch_eligible' => false,
                'phone_number' => null,
                'created_by' => $employeeIds[$index % 2 === 0 ? 'shain2' : 'shain3'],
                'created_at' => $date,
                'updated_at' => $date,
            ];

            // 同じ素材でも、ほかの店舗で差し替え・削除したときに影響しないよう別パスで保存する。
            $restaurantDirectory = $directory.'/'.sprintf('restaurant-%02d', $index + 1);
            foreach ($photoNames[$name] as $slot => $filename) {
                $source = new File($assetDirectory.'/'.$filename);
                $path = $publicDisk->putFileAs($restaurantDirectory, $source, $filename);
                if ($path === false) {
                    throw new RuntimeException('システムテスト用の写真を保存できませんでした。'.$filename);
                }
                $row[$photoColumns[$slot]] = $path;
            }

            foreach ($genreNumbers as $slot => $number) {
                $row['genre_id_'.($slot + 1)] = $genres[$number];
            }

            DB::table('restaurants')->insert($row);
        }
    }

    private function generate(string $pattern, int $userCount, int $restaurantCount, int $seed, string $directory): void
    {
        $faker = Factory::create('ja_JP');
        // 破棄されたFakerが乱数を再初期化するため、不要なインスタンスはseed設定前に回収する。
        gc_collect_cycles();
        $faker->seed($seed);
        $now = now()->startOfSecond();
        $password = Hash::make('1234');

        for ($i = 1; $i <= $userCount - 3; $i++) {
            $initialSetup = $i % 4 !== 0;
            DB::table('users')->insert([
                'employee_id' => sprintf('sample%04d', $i),
                'username' => $initialSetup ? 'サンプル社員'.$i : null,
                'full_name' => $faker->name(),
                'full_name_kana' => $initialSetup ? $faker->kanaName() : null,
                'phone_number' => $initialSetup ? sprintf('090-0000-%04d', $i) : null,
                'email' => sprintf('sample%04d@example.com', $i),
                'password' => $password,
                'role' => 'employee',
                'is_initial_setup_completed' => $initialSetup,
                'failed_login_attempts' => $i % 3,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $employeeIds = DB::table('users')->where('role', 'employee')
            ->where('is_initial_setup_completed', true)->pluck('id')->all();
        $adminId = DB::table('users')->where('employee_id', 'admin')->value('id');
        $genreIds = DB::table('genres')->orderBy('display_order')->pluck('id')->all();
        $restaurantIds = DB::table('restaurants')->pluck('id')->all();
        $storeImage = $directory.'/store.png';
        $foodImage = $directory.'/food.png';
        $receiptImage = $directory.'/receipt.png';
        $this->putImage('public', $storeImage, [65, 140, 210]);
        $this->putImage('public', $foodImage, [225, 165, 60]);
        $this->putImage('local', $receiptImage, [220, 220, 220]);

        for ($i = 1; $i < $restaurantCount; $i++) {
            $minimum = $faker->randomElement([0, 500, 1000, 2000]);
            $row = [
                'name' => sprintf('サンプル店舗%04d', $i),
                'address' => $faker->address(),
                'phone_number' => $i % 2 === 0 ? sprintf('092-000-%04d', $i) : null,
                'closed_days' => ['月', '木', null][$i % 3],
                'price_min' => $minimum,
                'price_max' => $minimum + $faker->randomElement([500, 1000, 3000]),
                'is_healthy_lunch_eligible' => $i % 2 === 0,
                'created_by' => $employeeIds[$i % count($employeeIds)],
                'store_image' => $i % 2 === 0 ? $storeImage : null,
                'created_at' => $now->copy()->subDays($i),
                'updated_at' => $now,
            ];

            $genreCount = [1, 2, 5][$i % 3];
            $foodCount = [0, 1, 5][$i % 3];
            for ($slot = 1; $slot <= 5; $slot++) {
                $row['genre_id_'.$slot] = $slot <= $genreCount
                    ? $genreIds[($i + $slot - 1) % count($genreIds)] : null;
                $row['food_image_'.$slot] = $slot <= $foodCount ? $foodImage : null;
            }

            $restaurantIds[] = DB::table('restaurants')->insertGetId($row);
        }

        foreach ($restaurantIds as $index => $restaurantId) {
            // 最後の店舗は口コミ0件の表示確認用に残す。
            if ($index < count($restaurantIds) - 1) {
                for ($i = 0; $i < min(2, count($employeeIds)); $i++) {
                    DB::table('reviews')->insert([
                        'restaurant_id' => $restaurantId,
                        'user_id' => $employeeIds[($index + $i) % count($employeeIds)],
                        'rating' => ($index * 2 + $i) % 5 + 1,
                        'comment' => $i === 0 ? 'サンプル口コミ：おいしかったです。' : str_repeat('長文コメントの表示確認です。', 20),
                        'created_at' => $now->copy()->subDays($index),
                        'updated_at' => $now,
                    ]);
                }
            }

            foreach (['pending', 'approved', 'rejected'] as $stateIndex => $status) {
                $submitted = $now->copy()->subDays($index + $stateIndex + 1);
                DB::table('receipts')->insert([
                    'restaurant_id' => $restaurantId,
                    'user_id' => $employeeIds[$index % count($employeeIds)],
                    'amount' => [1000, 1500, 900][$stateIndex],
                    'receipt_date' => $submitted->toDateString(),
                    'image_key' => $receiptImage,
                    'status' => $status,
                    'rejection_comment' => $status === 'rejected' ? 'サンプル：画像が不鮮明なため' : null,
                    'submitted_at' => $submitted,
                    'reviewed_by' => $status === 'pending' ? null : $adminId,
                    'reviewed_at' => $status === 'pending' ? null : $submitted->copy()->addHour(),
                ]);
            }
        }

        foreach ($employeeIds as $index => $employeeId) {
            for ($i = 0; $i < min(3, count($restaurantIds)); $i++) {
                $restaurantId = $restaurantIds[($index + $i) % count($restaurantIds)];
                DB::table('favorites')->insert([
                    'user_id' => $employeeId, 'restaurant_id' => $restaurantId, 'created_at' => $now,
                ]);
            }
        }

        if ($pattern === 'deleted') {
            // 人数を増やしても、領収書の履歴がある社員を削除状態の確認に使う。
            $deletedUserId = DB::table('receipts')->orderByDesc('id')->value('user_id');
            DB::table('users')->where('id', $deletedUserId)->update(['deleted_at' => $now]);
            DB::table('restaurants')->where('id', end($restaurantIds))->update(['deleted_at' => $now]);
            DB::table('reviews')->where('id', DB::table('reviews')->min('id'))->update(['deleted_at' => $now]);
        }

        $eligibleIds = DailyRecommendation::eligibleRestaurants()->orderBy('id')->pluck('id')->all();
        $recommendationDate = $now->copy()->setTimezone('Asia/Tokyo')->toDateString();
        foreach ($employeeIds as $index => $employeeId) {
            for ($i = 0; $i < min(DailyRecommendation::MAX_PER_DAY, count($eligibleIds)); $i++) {
                DB::table('daily_recommendations')->insert([
                    'user_id' => $employeeId,
                    'restaurant_id' => $eligibleIds[($index + $i) % count($eligibleIds)],
                    'recommendation_date' => $recommendationDate,
                    'display_order' => $i + 1,
                    'created_at' => $now,
                ]);
            }
        }
    }

    private function putImage(string $disk, string $path, array $rgb): void
    {
        // GD等の追加依存なしで、画像あり表示を試せるPNGの仮画像を作る。
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $pixel = pack('C3', ...$rgb);
        $pixels = str_repeat("\0".str_repeat($pixel, 160), 100);
        $png = "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', 160, 100, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress($pixels)).$chunk('IEND', '');

        if (! Storage::disk($disk)->put($path, $png)) {
            throw new RuntimeException('サンプル画像を保存できませんでした。');
        }
    }

    private function deleteImages(string $directory): void
    {
        foreach (['local', 'public'] as $disk) {
            if (! Storage::disk($disk)->deleteDirectory($directory)) {
                throw new RuntimeException('DB操作後のサンプル画像整理に失敗しました：'.$disk.'/'.$directory);
            }
        }
    }
}
