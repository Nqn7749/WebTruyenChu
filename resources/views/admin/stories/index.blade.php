@extends('layouts.admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Quản lý truyện</h4>
</div>

<div class="alert alert-warning" role="alert">
    <strong>Lưu ý:</strong> Truyện mới do thành viên đăng được công khai ngay (tác giả tự đăng).
    Admin có thể gỡ công khai ở cột Thao tác. Khi xóa, bạn phải ghi rõ lý do. Truyện sẽ bị ẩn khỏi website và tác giả
    có thể xem lý do trong Tủ truyện của tôi. Hãy kiểm tra kỹ trước khi xác nhận.
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<x-list-filters
    :action="route('admin.stories.index')"
    :term="$term"
    placeholder="Tìm theo tên truyện, bút danh, người đăng..."
    :filters="[
        ['name' => 'publish', 'label' => 'Công khai', 'value' => $publish, 'options' => ['public' => 'Đã công khai', 'hidden' => 'Chưa công khai']],
        ['name' => 'state', 'label' => 'Tình trạng', 'value' => $state, 'options' => ['ongoing' => 'Đang ra', 'completed' => 'Hoàn thành', 'paused' => 'Tạm dừng']],
        ['name' => 'flag', 'label' => 'Nhãn', 'value' => $flag, 'options' => ['hot' => 'Hot', 'featured' => 'Nổi bật', 'recommended' => 'Đề cử', 'nochapter' => 'Chưa có chương']],
    ]"
    :sorts="['newest' => 'Mới nhất', 'oldest' => 'Cũ nhất', 'title' => 'Tên A-Z', 'views' => 'Lượt xem', 'reads' => 'Lượt đọc thật', 'chapters' => 'Số chương', 'updated' => 'Chương mới nhất']"
    :sort="$sort"
    :active="$active" />

<table class="table table-bordered align-middle">
    <thead>
        <tr>
            <th>Ảnh</th>
            <th>Tên truyện</th>
            <th>Bút danh</th>
            <th>Người đăng</th>
            <th>Tình trạng</th>
            <th>Số chương</th>
            <th class="text-end">Thao tác</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($stories as $story)
            <tr>
                <td>
                    @if ($story->cover_image)
                        <img src="{{ Storage::url($story->cover_image) }}" width="50" alt="Ảnh bìa {{ $story->title }}">
                    @endif
                </td>
                <td>{{ $story->title }}</td>
                <td>{{ $story->author_name ?? '—' }}</td>
                <td>{{ $story->user?->name ?? '—' }}</td>
                <td>
                    <span class="badge bg-secondary">{{ $story->status }}</span>
                    @if ($story->status_publish)
                        <span class="badge bg-success">Đã công khai</span>
                    @else
                        <span class="badge bg-warning text-dark">Chưa công khai</span>
                    @endif
                    @if ($story->is_hot)
                        <span class="badge bg-danger">Hot{{ $story->hot_override === null ? ' (tự động)' : '' }}</span>
                    @endif
                    @if ($story->is_featured)
                        <span class="badge bg-primary">Nổi bật</span>
                    @endif
                    @if ($story->is_recommended)
                        <span class="badge bg-info text-dark">Đề cử</span>
                    @endif
                </td>
                <td>{{ $story->chapters_count }}</td>
                <td class="text-end">
                    <a href="{{ route('admin.stories.chapters.index', $story) }}" class="btn btn-sm btn-info">Chương</a>
                    <form action="{{ route('admin.stories.toggle-publish', $story) }}" method="POST" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm {{ $story->status_publish ? 'btn-outline-warning' : 'btn-success' }}">
                            {{ $story->status_publish ? 'Gỡ công khai' : 'Công khai' }}
                        </button>
                    </form>
                    <div class="mt-2">
                        @foreach (['is_hot' => 'Hot', 'is_featured' => 'Nổi bật', 'is_recommended' => 'Đề cử'] as $flag => $label)
                            <form action="{{ route('admin.stories.toggle-flag', $story) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="flag" value="{{ $flag }}">
                                <button class="btn btn-sm {{ $story->{$flag} ? 'btn-secondary' : 'btn-outline-secondary' }}">
                                    {{ $story->{$flag} ? 'Bỏ '.$label : $label }}
                                </button>
                            </form>
                        @endforeach
                        @if ($story->hot_override !== null)
                            <form action="{{ route('admin.stories.toggle-flag', $story) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="flag" value="hot_auto">
                                <button class="btn btn-sm btn-outline-primary" title="Bỏ ghim thủ công, để hệ thống tự xếp Hot theo lượt đọc gần đây">Hot: tự động</button>
                            </form>
                        @endif
                    </div>
                    <form action="{{ route('admin.stories.destroy', $story) }}" method="POST" class="mt-2 text-start"
                          onsubmit="return confirm('CẢNH BÁO: Truyện sẽ bị xóa khỏi website. Bạn đã kiểm tra nội dung và nhập đúng lý do chưa?')">
                        @csrf
                        @method('DELETE')
                        <label for="deletion-reason-{{ $story->id }}" class="form-label small mb-1">Lý do xóa (bắt buộc)</label>
                        <textarea id="deletion-reason-{{ $story->id }}" name="deletion_reason" rows="2"
                                  minlength="10" maxlength="1000" required
                                  class="form-control form-control-sm @error('deletion_reason') is-invalid @enderror"
                                  placeholder="Nhập lý do cụ thể (ít nhất 10 ký tự)">{{ old('deletion_reason') }}</textarea>
                        @error('deletion_reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <button class="btn btn-sm btn-danger mt-2">Xóa truyện</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center">{{ $active ? 'Không có truyện nào khớp bộ lọc.' : 'Chưa có truyện nào.' }}</td></tr>
        @endforelse
    </tbody>
</table>

{{ $stories->links() }}
@endsection
