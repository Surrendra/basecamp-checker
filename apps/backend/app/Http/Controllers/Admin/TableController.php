<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TableRequest;
use App\Services\Administration\AdminTables;
use Illuminate\Http\JsonResponse;

class TableController extends Controller
{
    public function __invoke(TableRequest $request, string $resource, AdminTables $tables): JsonResponse
    {
        return response()->json($tables->response($request, $resource));
    }
}
