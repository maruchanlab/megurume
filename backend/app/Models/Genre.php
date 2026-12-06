<?php

namespace App\Models;

use Database\Factories\GenreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Genre extends Model
{
    /** @use HasFactory<GenreFactory> */
    use HasFactory;

    /**
     * 一括代入を許可するカラム
     */
    protected $fillable = [
        'name',
        'display_order',
    ];

    /**
     * カラムのデータ型を指定
     */
    protected $casts = [
        'display_order' => 'integer',
    ];

    /**
     * created_at・updated_atを使用しない
     */
    public $timestamps = false;
}
