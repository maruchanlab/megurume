<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * ユーザー登録時に、初期パスワードのメールを送れなかったことを表す。
 * DB保存の失敗と区別して、画面に案内を出すために使う。
 */
class RegistrationMailException extends RuntimeException {}
