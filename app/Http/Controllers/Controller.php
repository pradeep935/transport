<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** Rows per page on an admin list: 25, 50 or 100. */
    protected function perPage(Request $request): int
    {
        return in_array((int) $request->query('per_page'), [25, 50, 100], true) ? (int) $request->query('per_page') : 25;
    }
}
