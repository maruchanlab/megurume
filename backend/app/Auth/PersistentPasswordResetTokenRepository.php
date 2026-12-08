<?php

namespace App\Auth;

use Illuminate\Auth\Passwords\DatabaseTokenRepository;

class PersistentPasswordResetTokenRepository extends DatabaseTokenRepository
{
    protected function tokenExpired($createdAt): bool
    {
        return false;
    }

    public function deleteExpired(): void
    {
        // 日付による失効がないため、使用時・再発行時・対象ユーザー変更時に消す。
    }
}
