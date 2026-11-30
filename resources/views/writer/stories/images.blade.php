@extends('layouts.public')
@section('title', 'Ảnh của truyện')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Ảnh của truyện: {{ $story->title }}</h1>
    <a href="{{ route('writer.stories.index') }}" class="btn btn-link">Quay lại</a>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h6">Thêm ảnh</h2>
        <p class="text-muted small mb-3">
            Chọn được nhiều ảnh cùng lúc (tối đa {{ \App\Models\StoryImage::MAX_PER_UPLOAD }} ảnh mỗi lần, JPEG/PNG/WebP, mỗi ảnh tối đa 3 MB).
            Mỗi truyện có tối đa {{ \App\Models\StoryImage::MAX_PER_STORY }} ảnh, hiện còn thêm được <strong id="imagesRemaining">{{ $remaining }}</strong>.
            Ảnh hiển thị ở trang truyện cho mọi người xem.
        </p>
        <form method="POST" action="{{ route('writer.stories.images.store', $story) }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
                <label for="images" class="form-label">Ảnh</label>
                <input id="images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp"
                       class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror" required @disabled($remaining < 1)>
                @error('images') <div class="invalid-feedback">{{ $message }}</div> @enderror
                @foreach ($errors->get('images.*') as $messages)
                    @foreach ($messages as $message)
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @endforeach
                @endforeach
            </div>
            <div class="mb-3">
                <label for="caption" class="form-label">Chú thích (không bắt buộc, áp dụng cho các ảnh vừa chọn)</label>
                <input id="caption" type="text" name="caption" maxlength="150" value="{{ old('caption') }}"
                       class="form-control @error('caption') is-invalid @enderror">
                @error('caption') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button class="btn btn-primary" @disabled($remaining < 1)>Tải lên</button>
        </form>
    </div>
</div>

<h2 class="h6">Ảnh đã đăng (<span id="imagesCount">{{ $images->count() }}</span>)</h2>
<p class="text-muted" id="imagesEmpty" @if ($images->isNotEmpty()) hidden @endif>Chưa có ảnh nào.</p>
    <div class="row g-3">
        @foreach ($images as $image)
            <div class="col-6 col-md-4 col-lg-3" data-image-card>
                <div class="card h-100">
                    <img src="{{ $image->url() }}" class="card-img-top" style="aspect-ratio: 4/3; object-fit: cover;" loading="lazy"
                         alt="{{ $image->caption ?: 'Ảnh '.$loop->iteration }}">
                    <div class="card-body p-2">
                        <form method="POST" action="{{ route('writer.stories.images.update', [$story, $image]) }}" class="mb-2" data-ajax-form>
                            @csrf
                            @method('PATCH')
                            <label for="caption-{{ $image->id }}" class="visually-hidden">Chú thích ảnh {{ $loop->iteration }}</label>
                            <div class="input-group input-group-sm">
                                <input id="caption-{{ $image->id }}" type="text" name="caption" maxlength="150"
                                       value="{{ $image->caption }}" placeholder="Chú thích" class="form-control">
                                <button class="btn btn-outline-primary">Lưu</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('writer.stories.images.destroy', [$story, $image]) }}"
                              data-ajax-form data-confirm="Xóa ảnh này?" data-remove-card>
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger w-100">Xóa ảnh</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

@push('scripts')
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const toastEl = document.getElementById('notifyToast');
    const toastMsg = document.getElementById('notifyToastMessage');

    function notify(message, type) {
        if (! toastEl || ! toastMsg) return;
        toastEl.classList.remove('text-bg-success', 'text-bg-warning', 'text-bg-danger');
        toastEl.classList.add('text-bg-' + type);
        toastMsg.textContent = message;
        bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3000 }).show();
    }

    document.querySelectorAll('form[data-ajax-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (form.dataset.confirm && ! confirm(form.dataset.confirm)) return;

            const button = form.querySelector('button');
            button.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                });
                const data = await response.json().catch(() => ({}));

                if (! response.ok) {
                    const first = data.errors ? Object.values(data.errors)[0][0] : null;
                    notify(first || data.message || 'Có lỗi xảy ra, vui lòng thử lại.', 'danger');
                    return;
                }

                notify(data.message, 'success');

                if (form.hasAttribute('data-remove-card')) {
                    form.closest('[data-image-card]').remove();
                    document.getElementById('imagesCount').textContent = data.count;
                    document.getElementById('imagesRemaining').textContent = data.remaining;
                    document.getElementById('imagesEmpty').hidden = data.count > 0;
                    if (data.remaining > 0) {
                        document.querySelectorAll('#images, form[action$="/anh"] button').forEach((el) => { el.disabled = false; });
                    }
                } else {
                    form.querySelector('input[name="caption"]').value = data.caption ?? '';
                }
            } catch (error) {
                notify('Không kết nối được máy chủ, vui lòng thử lại.', 'danger');
            } finally {
                button.disabled = false;
            }
        });
    });
})();
</script>
@endpush
@endsection
