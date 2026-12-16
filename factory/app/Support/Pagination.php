<?php

namespace App\Support;

use Illuminate\Http\Request;

class Pagination
{
    public const OPTIONS = [10, 25, 50];

    public static function perPage(Request $request, string $param = 'per_page', int $default = 10): int
    {
        $value = (int) $request->query($param, $default);

        return in_array($value, self::OPTIONS, true) ? $value : $default;
    }
}
