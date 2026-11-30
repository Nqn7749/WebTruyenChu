<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const SORTS = [
        'newest' => ['id', 'desc'],
        'oldest' => ['id', 'asc'],
        'name' => ['name', 'asc'],
        'login' => ['last_login_at', 'desc'],
    ];

    public function index(Request $request)
    {
        $roles = Role::query()->orderBy('name')->pluck('name', 'id');

        $term = ListQuery::term($request);
        $role = ListQuery::choice($request, 'role', $roles->all());
        $state = ListQuery::choice($request, 'state', ['active', 'locked']);
        $sort = ListQuery::choice($request, 'sort', self::SORTS, 'newest');

        $query = User::with('role')
            ->when($role !== '', fn ($q) => $q->where('role_id', (int) $role))
            ->when($state !== '', fn ($q) => $q->where('status', $state === 'active'));

        ListQuery::whereContains($query, ['name', 'username', 'email'], $term);
        ListQuery::applySort($query, self::SORTS, $sort, 'newest');

        $users = $query->paginate(20)->withQueryString();
        $active = $term !== '' || $role !== '' || $state !== '' || $sort !== 'newest';

        return view('admin.users.index', compact('users', 'roles', 'term', 'role', 'state', 'sort', 'active'));
    }

    public function edit(User $user)
    {
        $roles = Role::all();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'status' => ['nullable', 'boolean'],
        ]);

        $data['status'] = $request->boolean('status');

        DB::transaction(function () use ($data, $user) {
            $adminRoleId = Role::where('slug', 'admin')->value('id');

            if (! $adminRoleId) {
                throw ValidationException::withMessages([
                    'role_id' => 'Vai trò quản trị chưa được cấu hình.',
                ]);
            }

            // Lock active admin rows so concurrent demotion/deactivation
            // requests cannot both remove the final active administrator.
            $activeAdmins = User::query()
                ->where('role_id', $adminRoleId)
                ->where('status', true)
                ->lockForUpdate()
                ->get(['id']);

            $isChangingOwnAccess = $user->is(auth()->user())
                && (
                    (int) $data['role_id'] !== (int) $user->role_id
                    || ! $data['status']
                );

            if ($isChangingOwnAccess) {
                throw ValidationException::withMessages([
                    'role_id' => 'Bạn không thể tự thay đổi quyền hoặc vô hiệu hóa tài khoản của mình.',
                ]);
            }

            $isRemovingAdminAccess = (int) $user->role_id === (int) $adminRoleId
                && (bool) $user->status
                && (int) $data['role_id'] !== (int) $adminRoleId;

            $isDeactivatingAdmin = (int) $user->role_id === (int) $adminRoleId
                && (bool) $user->status
                && ! $data['status'];

            if (
                ($isRemovingAdminAccess || $isDeactivatingAdmin)
                && $activeAdmins->count() <= 1
            ) {
                throw ValidationException::withMessages([
                    'role_id' => 'Không thể hạ quyền hoặc vô hiệu hóa quản trị viên hoạt động cuối cùng.',
                ]);
            }

            // role_id/status không nằm trong $fillable của User nên gán riêng ở đây.
            $user->forceFill($data)->save();
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'Cập nhật người dùng thành công.');
    }
}
