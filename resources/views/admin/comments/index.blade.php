@extends('layouts.admin')

@section('content')
<h4>Kiểm duyệt bình luận</h4>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<x-list-filters
    :action="route('admin.comments.index')"
    :term="$term"
    placeholder="Tìm theo nội dung, người dùng, truyện..."
    :filters="[
        ['name' => 'state', 'label' => 'Trạng thái', 'value' => $state, 'options' => ['visible' => 'Hiển thị', 'hidden' => 'Đã ẩn']],
        ['name' => 'kind', 'label' => 'Loại', 'value' => $kind, 'options' => ['comment' => 'Bình luận gốc', 'reply' => 'Trả lời']],
    ]"
    :sorts="['newest' => 'Mới nhất', 'oldest' => 'Cũ nhất']"
    :sort="$sort"
    :active="$active" />

<table class="table table-bordered align-middle">
    <thead>
        <tr>
            <th>Người dùng</th>
            <th>Truyện</th>
            <th>Nội dung</th>
            <th>Trạng thái</th>
            <th class="text-end">Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($comments as $comment)
            <tr>
                <td>{{ $comment->user?->name ?? 'Thành viên đã xóa' }}</td>
                <td>{{ $comment->story?->title ?? 'Truyện đã xóa' }}</td>
                <td>{{ Str::limit($comment->content, 80) }}</td>
                <td>
                    <span class="badge {{ $comment->is_hidden ? 'bg-secondary' : 'bg-success' }}">
                        {{ $comment->is_hidden ? 'Đã ẩn' : 'Hiển thị' }}
                    </span>
                </td>
                <td class="text-end">
                    <form action="{{ route('admin.comments.toggle-hidden', $comment) }}" method="POST" class="d-inline">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-secondary">
                            {{ $comment->is_hidden ? 'Bỏ ẩn' : 'Ẩn' }}
                        </button>
                    </form>
                    <form action="{{ route('admin.comments.destroy', $comment) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Xóa bình luận này?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-danger">Xóa</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted">{{ $active ? 'Không có bình luận nào khớp bộ lọc.' : 'Chưa có bình luận nào.' }}</td></tr>
        @endforelse
    </tbody>
</table>

{{ $comments->links() }}
@endsection