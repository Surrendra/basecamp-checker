<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignmentRequest;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Models\UserMountain;
use App\Services\Administration\AccessManager;
use App\Services\Administration\AdminTables;
use App\Services\Authorization\AccessScopeService;
use App\Support\AdminResponse;
use Illuminate\Http\Request;

class StaffAssignmentController extends Controller
{
    public function index(Request $request, AccessScopeService $scope)
    {
        $tables = app(AdminTables::class);

        return view('admin.staff-assignments.index', [
            'users' => $scope->users($request->user())->with('roles')->orderBy('name')->limit(20)->get(),
            'basecamps' => $scope->basecamps($request->user())->with('mountain')->orderBy('name')->limit(20)->get(),
            'mountains' => $scope->mountains($request->user())->orderBy('name')->limit(20)->get()->filter(fn ($mountain) => $scope->canManageMountain($request->user(), $mountain->id)),
            'mountainAssignments' => $tables->assignments($request->user(), 'mountain')->with(['user.roles', 'mountain'])->orderByDesc('id')->paginate(20, ['*'], 'mountain_page'),
            'basecampAssignments' => $tables->assignments($request->user(), 'basecamp')->with(['user.roles', 'basecamp.mountain'])->orderByDesc('id')->paginate(20, ['*'], 'basecamp_page'),
        ]);
    }

    public function store(AssignmentRequest $request, AccessManager $manager)
    {
        $data = $request->validated();
        $manager->assignment($request->user(), User::findOrFail($data['user_id']), $data['type'], (int) $data['resource_id'], true);

        $class = $data['type'] === 'mountain' ? UserMountain::class : UserBasecamp::class;
        $assignment = $class::where('user_id', $data['user_id'])->where($data['type'].'_id', $data['resource_id'])->firstOrFail();

        return AdminResponse::success($request, __('assignments.added'), ['id' => $assignment->id], 'admin.staff-assignments.index', 201);
    }

    public function destroy(Request $request, string $type, int $assignment, AccessManager $manager)
    {
        abort_unless(in_array($type, ['mountain', 'basecamp'], true), 404);
        $record = ($type === 'mountain' ? UserMountain::class : UserBasecamp::class)::findOrFail($assignment);
        $manager->assignment($request->user(), $record->user, $type, $record->{$type.'_id'}, false);

        return AdminResponse::success($request, __('assignments.removed'), ['id' => $record->id], 'admin.staff-assignments.index');
    }
}
