<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTagRequest;
use App\Http\Requests\Admin\UpdateTagRequest;
use App\Models\Tag;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TagController extends Controller
{
    private const SORTS = [
        'newest' => ['id', 'desc'],
        'oldest' => ['id', 'asc'],
        'name' => ['name', 'asc'],
        'stories' => ['stories_count', 'desc'],
    ];

    public function index(Request $request)
    {
        $term = ListQuery::term($request);
        $usage = ListQuery::choice($request, 'usage', ['used', 'unused']);
        $sort = ListQuery::choice($request, 'sort', self::SORTS, 'newest');

        $query = Tag::withCount('stories')
            ->when($usage === 'used', fn ($q) => $q->whereHas('stories'))
            ->when($usage === 'unused', fn ($q) => $q->whereDoesntHave('stories'));

        ListQuery::whereContains($query, ['name', 'slug'], $term);
        ListQuery::applySort($query, self::SORTS, $sort, 'newest');

        $tags = $query->paginate(20)->withQueryString();
        $active = $term !== '' || $usage !== '' || $sort !== 'newest';

        return view('admin.tags.index', compact('tags', 'term', 'usage', 'sort', 'active'));
    }

    public function create()
    {
        return view('admin.tags.create');
    }

    public function store(StoreTagRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = $this->generateUniqueSlug($data['name']);

        Tag::create($data);

        return redirect()->route('admin.tags.index')
            ->with('success', 'Tạo thẻ tag thành công.');
    }

    public function edit(Tag $tag)
    {
        return view('admin.tags.edit', compact('tag'));
    }

    public function update(UpdateTagRequest $request, Tag $tag)
    {
        $data = $request->validated();

        if ($data['name'] !== $tag->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name'], $tag->id);
        }

        $tag->update($data);

        return redirect()->route('admin.tags.index')
            ->with('success', 'Cập nhật thẻ tag thành công.');
    }

    public function destroy(Tag $tag)
    {
        $tag->delete();

        return redirect()->route('admin.tags.index')
            ->with('success', 'Xóa thẻ tag thành công.');
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $original = $slug;
        $i = 1;

        while (
            Tag::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$original}-{$i}";
            $i++;
        }

        return $slug;
    }
}
