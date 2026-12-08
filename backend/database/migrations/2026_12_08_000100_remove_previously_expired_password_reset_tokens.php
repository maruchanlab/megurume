<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $broker = config('auth.passwords.'.config('auth.defaults.passwords'));

        // 従来の60分制限で既に失効したリンクを、有効期限の撤廃で復活させない。
        DB::connection($broker['connection'] ?? null)->table($broker['table'])
            ->where('created_at', '<', now()->subMinutes(60))
            ->delete();
    }

    public function down(): void
    {
        // 失効済みのトークンは復元しない。
    }
};
