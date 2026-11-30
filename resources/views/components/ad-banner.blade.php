@props(['page' => null])
@php
    $ad = null;
    if ($page) {
        $ads = \App\Models\Ad::forPlacement($page.'_right');
        if ($ads->isEmpty()) {
            $ads = \App\Models\Ad::forPlacement($page.'_left');
        }
        $ad = $ads->first();
    }
@endphp

@if ($ad)
    <div class="ad-inpage-banner my-4" aria-label="Quảng cáo tài trợ">
        <div class="ad-inpage-inner">
            <div class="ad-inpage-header">
                <span class="ad-inpage-tag">
                    <i class="bi bi-badge-ad me-1" aria-hidden="true"></i> Quảng cáo
                </span>
                <button type="button" class="ad-inpage-close" data-ad-banner-close aria-label="Tắt quảng cáo" title="Tắt quảng cáo"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
            <div class="ad-inpage-content">
                @if ($ad->type === 'image' && $ad->image_path)
                    <a href="{{ route('ads.click', $ad) }}" target="_blank" rel="sponsored nofollow noopener" class="ad-inpage-link">
                        <img src="{{ $ad->imageUrl() }}" alt="{{ $ad->alt_text ?: $ad->name }}" loading="lazy" class="ad-inpage-img">
                    </a>
                @elseif ($ad->type === 'code' && $ad->html_code)
                    <div class="ad-inpage-code">{!! $ad->html_code !!}</div>
                @endif
            </div>
        </div>
    </div>
@endif

@once
    @if ($ad)
        <script>
        (() => {
            // Closing a banner hides every in-page banner for 10 minutes (the time they may return is kept
            // in localStorage, so it holds across pages and tabs and then simply runs out).
            const KEY = 'ad_banners_hidden_until';
            const HIDE_MINUTES = 10;
            const banners = document.querySelectorAll('.ad-inpage-banner');
            const hide = () => banners.forEach((banner) => { banner.hidden = true; });

            try {
                if (Number(localStorage.getItem(KEY)) > Date.now()) {
                    hide();
                }
            } catch (e) { /* storage blocked: the ads simply stay */ }

            document.querySelectorAll('[data-ad-banner-close]').forEach((button) => {
                button.addEventListener('click', () => {
                    hide();
                    try {
                        localStorage.setItem(KEY, String(Date.now() + HIDE_MINUTES * 60 * 1000));
                    } catch (e) { /* ignore */ }
                });
            });
        })();
        </script>
    @endif
@endonce
