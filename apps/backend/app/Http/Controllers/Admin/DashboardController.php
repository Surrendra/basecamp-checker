<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AccessScopeService $scope)
    {
        return view('admin.dashboard', ['mountainCount' => $scope->mountains($request->user())->count(), 'basecampCount' => $scope->basecamps($request->user())->count()]);
    }
}
