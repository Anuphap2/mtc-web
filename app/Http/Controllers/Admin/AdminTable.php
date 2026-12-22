<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;

final class AdminTable
{
    public static function options(Request $request, array $columns, string $defaultDirection): array
    {
        $column = $request->query('sort');
        $direction = $request->query('dir');
        $size = $request->integer('size');

        return [
            in_array($column, $columns, true) ? $column : $columns[0],
            in_array($direction, ['asc', 'desc'], true) ? $direction : $defaultDirection,
            in_array($size, [15, 30, 50], true) ? $size : 15,
        ];
    }
}
