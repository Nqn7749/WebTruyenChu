@extends('layouts.admin')

@section('content')
<h4>Quản lý người dùng</h4>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<x-list-filters
    :action="route('admin.users.index')"
    :term="$term"
    placeholder="Tìm theo tên, tên đăng nhập, email..."
    :filters="[
        ['name' => 'role', 'label' => 'Vai trò', 'value' => $role, 'options' => $roles->all()],
        ['name' => 'state', 'label' => 'Trạng thái', 'value' => $state, 'options' => ['active' => 'Hoạt động', 'locked' => 'Đã khóa']],
    ]"
    :sorts="['newest' => 'Mới nhất', 'oldest' => 'Cũ nhất', 'name' => 'Tên A-Z', 'login' => 'Đăng nhập gần nhất']"
    :sort="$sort"
    :active="$active" />

<table class="table table-bordered align-middle">
    <thead>
        <tr>
            <th>#</th>
            <th>Tên</th>
            <th>Email</th>
            <th>Vai trò</th>
            <th>Trạng thái</th>
            <th class="text-end">Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($users as $user)
            <tr>
                <td>{{ $user->id }}</td>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ $user->role?->name ?? '—' }}</td>
                <td>
                    <span class="badge {{ $user->status ? 'bg-success' : 'bg-danger' }}">
                        {{ $user->status ? 'Hoạt động' : 'Đã khóa' }}
                    </span>
                </td>
                <td class="text-end">
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-warning">Sửa</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted">{{ $active ? 'Không có người dùng nào khớp bộ lọc.' : 'Chưa có người dùng nào.' }}</td></tr>
        @endforelse
    </tbody>
</table>

{{ $users->links() }}
@endsection