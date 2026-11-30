@props(['story'])
@if ($story->images->isNotEmpty())
    @php $galleryPreview = 4; @endphp
    <h5 class="mb-2" id="storyGallery">Hình ảnh ({{ $story->images->count() }})</h5>
    <div class="story-gallery mb-2">
        @foreach ($story->images as $image)
            <button type="button" class="story-gallery-item {{ $loop->index >= $galleryPreview ? 'story-gallery-extra d-none' : '' }}"
                    data-gallery-index="{{ $loop->index }}" data-gallery-src="{{ $image->url() }}" data-gallery-caption="{{ $image->caption }}"
                    aria-label="Xem ảnh {{ $loop->iteration }}">
                <img src="{{ $image->url() }}" loading="lazy" alt="{{ $image->caption ?: $story->title.' - ảnh '.$loop->iteration }}">
            </button>
        @endforeach
    </div>
    @if ($story->images->count() > $galleryPreview)
        <button type="button" class="btn btn-sm btn-outline-secondary mb-4" id="galleryMore"
                data-more="Xem thêm {{ $story->images->count() - $galleryPreview }} ảnh" data-less="Thu gọn">
            Xem thêm {{ $story->images->count() - $galleryPreview }} ảnh
        </button>
    @else
        <div class="mb-3"></div>
    @endif
    <div class="modal fade" id="galleryModal" tabindex="-1" aria-label="Xem ảnh" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content bg-dark text-white border-0">
                <div class="modal-header border-0">
                    <span class="small"><span id="galleryCounter"></span> <span id="galleryCaption" class="ms-2"></span></span>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body text-center pt-0 position-relative">
                    <img id="galleryModalImage" src="" alt="" class="img-fluid" style="max-height: 78vh;">
                    @if ($story->images->count() > 1)
                        <button type="button" class="gallery-nav gallery-nav-prev" id="galleryPrev" aria-label="Ảnh trước"><i class="bi bi-chevron-left"></i></button>
                        <button type="button" class="gallery-nav gallery-nav-next" id="galleryNext" aria-label="Ảnh sau"><i class="bi bi-chevron-right"></i></button>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @push('scripts')
        <script>
            (function () {
                const items = Array.from(document.querySelectorAll('[data-gallery-src]'));
                const modalEl = document.getElementById('galleryModal');
                const img = document.getElementById('galleryModalImage');
                const caption = document.getElementById('galleryCaption');
                const counter = document.getElementById('galleryCounter');
                let current = 0;

                function show(index) {
                    current = (index + items.length) % items.length;
                    img.src = items[current].dataset.gallerySrc;
                    caption.textContent = items[current].dataset.galleryCaption || '';
                    counter.textContent = (current + 1) + ' / ' + items.length;
                }

                items.forEach((item, index) => item.addEventListener('click', () => {
                    show(index);
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }));

                document.getElementById('galleryPrev')?.addEventListener('click', () => show(current - 1));
                document.getElementById('galleryNext')?.addEventListener('click', () => show(current + 1));
                document.addEventListener('keydown', (event) => {
                    if (! modalEl.classList.contains('show')) return;
                    if (event.key === 'ArrowLeft') show(current - 1);
                    if (event.key === 'ArrowRight') show(current + 1);
                });

                const more = document.getElementById('galleryMore');
                more?.addEventListener('click', () => {
                    const expand = more.dataset.expanded !== '1';
                    document.querySelectorAll('.story-gallery-extra').forEach((el) => el.classList.toggle('d-none', ! expand));
                    more.dataset.expanded = expand ? '1' : '0';
                    more.textContent = expand ? more.dataset.less : more.dataset.more;
                });
            })();
        </script>
    @endpush
@else
    <h5 class="mb-2" id="storyGallery">Hình ảnh (0)</h5>
    <p class="text-muted mb-4">Chưa có hình ảnh nào.</p>
@endif
