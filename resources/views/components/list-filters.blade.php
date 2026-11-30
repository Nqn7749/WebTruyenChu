{{--
    Search, filter and sort bar shared by the admin and writer lists (a plain GET form, so every state is a
    link that can be bookmarked and survives paging).

    filters: [['name' => 'status', 'label' => 'Trạng thái', 'options' => ['a' => 'A'], 'value' => 'a', 'blank' => true]]
             'blank' => false removes the "all" choice (the list always has some value of it)
    sorts:   ['newest' => 'Mới nhất', ...]; the first one is the default; $sort is the current key
    active:  kept for older callers; the bar now works out by itself what is set

    Everything that is set shows as a chip with its own x, plus a "Xóa tất cả" button with the count.
--}}
@props([
    'action',
    'term' => '',
    'placeholder' => 'Tìm kiếm...',
    'filters' => [],
    'sorts' => [],
    'sort' => '',
    'active' => false,
])
@php
    // The link that removes one parameter (and goes back to page 1) but keeps everything else.
    $without = fn (string $key) => $action.'?'.http_build_query(collect(request()->query())
        ->except([$key, 'page'])
        ->filter(fn ($value) => is_string($value) && $value !== '')
        ->all());
    $trim = fn (string $url) => rtrim($url, '?');

    $chips = [];
    if ($term !== '') {
        $chips[] = ['label' => 'Từ khóa: '.\Illuminate\Support\Str::limit($term, 30), 'url' => $trim($without('q'))];
    }
    foreach ($filters as $filter) {
        $value = (string) ($filter['value'] ?? '');
        if ($value !== '' && ($filter['blank'] ?? true) !== false && isset($filter['options'][$value])) {
            $chips[] = ['label' => $filter['label'].': '.$filter['options'][$value], 'url' => $trim($without($filter['name']))];
        }
    }
    $defaultSort = array_key_first($sorts);
    if ($sorts && $sort !== '' && $sort !== (string) $defaultSort && isset($sorts[$sort])) {
        $chips[] = ['label' => 'Sắp xếp: '.$sorts[$sort], 'url' => $trim($without('sort'))];
    }
@endphp
<div class="list-filters-wrap mb-3">
    <form method="GET" action="{{ $action }}" class="list-filters d-flex flex-wrap align-items-center gap-2" role="search">
        <label for="listSearch" class="visually-hidden">{{ $placeholder }}</label>
        <input id="listSearch" type="search" name="q" value="{{ $term }}" maxlength="100"
               class="form-control form-control-sm" style="max-width: 320px;" placeholder="{{ $placeholder }}">

        @foreach ($filters as $filter)
            <label for="filter-{{ $filter['name'] }}" class="visually-hidden">{{ $filter['label'] }}</label>
            <select id="filter-{{ $filter['name'] }}" name="{{ $filter['name'] }}" class="form-select form-select-sm w-auto"
                    onchange="this.form.submit()">
                @if (($filter['blank'] ?? true) !== false)
                    <option value="">{{ $filter['label'] }}: tất cả</option>
                @endif
                @foreach ($filter['options'] as $value => $label)
                    <option value="{{ $value }}" @selected((string) ($filter['value'] ?? '') === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
        @endforeach

        @if ($sorts)
            <label for="listSort" class="visually-hidden">Sắp xếp</label>
            <select id="listSort" name="sort" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected($sort === (string) $value)>Sắp xếp: {{ $label }}</option>
                @endforeach
            </select>
        @endif

        <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Tìm</button>

        @if ($chips)
            <a href="{{ $action }}" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1" data-clear-filters
               title="Bỏ tất cả tìm kiếm, bộ lọc và sắp xếp">
                <i class="bi bi-x-circle" aria-hidden="true"></i> Xóa lọc
                <span class="badge rounded-pill text-bg-danger">{{ count($chips) }}</span>
            </a>
        @endif
    </form>

    @if ($chips)
        <div class="d-flex flex-wrap gap-2 mt-2" aria-label="Bộ lọc đang dùng">
            @foreach ($chips as $chip)
                <a href="{{ $chip['url'] }}" class="badge rounded-pill text-bg-light border text-decoration-none d-inline-flex align-items-center gap-1 fw-normal py-2 px-3"
                   title="Bỏ bộ lọc này" data-filter-chip>
                    {{ $chip['label'] }} <i class="bi bi-x-lg" aria-hidden="true" style="font-size: .7em"></i>
                </a>
            @endforeach
        </div>
    @endif
</div>
