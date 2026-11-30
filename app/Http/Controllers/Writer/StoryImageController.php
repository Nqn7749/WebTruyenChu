<?php

namespace App\Http\Controllers\Writer;

use App\Http\Controllers\Controller;
use App\Models\Story;
use App\Models\StoryImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class StoryImageController extends Controller
{
    public function index(Story $story)
    {
        $this->ensureOwner($story);

        return view('writer.stories.images', [
            'story' => $story,
            'images' => $story->images()->get(),
            'remaining' => max(0, StoryImage::MAX_PER_STORY - $story->images()->count()),
        ]);
    }

    public function store(Request $request, Story $story)
    {
        $this->ensureOwner($story);

        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:'.StoryImage::MAX_PER_UPLOAD],
            'images.*' => ['file', 'image', 'mimes:jpeg,png,webp', 'max:3072', 'dimensions:max_width=6000,max_height=6000'],
            'caption' => ['nullable', 'string', 'max:150'],
        ], [
            'images.required' => 'Hãy chọn ít nhất một ảnh.',
            'images.max' => 'Mỗi lần chỉ tải tối đa '.StoryImage::MAX_PER_UPLOAD.' ảnh.',
            'images.*.image' => 'Tệp phải là ảnh.',
            'images.*.mimes' => 'Ảnh phải là JPEG, PNG hoặc WebP.',
            'images.*.max' => 'Mỗi ảnh tối đa 3 MB.',
            'images.*.dimensions' => 'Ảnh quá lớn (tối đa 6000 × 6000 px).',
            'caption.max' => 'Chú thích tối đa 150 ký tự.',
        ]);

        $files = $request->file('images');
        $stored = [];

        try {
            DB::transaction(function () use ($story, $files, $request, &$stored) {
                // Lock the story so two parallel uploads cannot pass the limit together.
                Story::query()->lockForUpdate()->findOrFail($story->id);

                $count = $story->images()->count();
                if ($count + count($files) > StoryImage::MAX_PER_STORY) {
                    abort(422, 'Mỗi truyện tối đa '.StoryImage::MAX_PER_STORY.' ảnh (còn được thêm '.max(0, StoryImage::MAX_PER_STORY - $count).').');
                }

                $order = (int) $story->images()->max('sort_order');

                foreach ($files as $file) {
                    $path = $file->store('story-images', 'public');
                    if (! $path) {
                        throw new \RuntimeException('Không thể lưu ảnh.');
                    }
                    $stored[] = $path;

                    $story->images()->create([
                        'path' => $path,
                        'caption' => $request->input('caption') ?: null,
                        'sort_order' => ++$order,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            foreach ($stored as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('writer.stories.images.index', $story)
            ->with('success', 'Đã thêm '.count($files).' ảnh.');
    }

    public function update(Request $request, Story $story, StoryImage $image)
    {
        $this->ensureOwner($story);
        abort_unless($image->story_id === $story->id, 404);

        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:150'],
        ], [
            'caption.max' => 'Chú thích tối đa 150 ký tự.',
        ]);

        $image->update(['caption' => ($data['caption'] ?? null) ?: null]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã lưu chú thích.', 'caption' => $image->caption]);
        }

        return redirect()->route('writer.stories.images.index', $story)
            ->with('success', 'Đã lưu chú thích.');
    }

    public function destroy(Request $request, Story $story, StoryImage $image)
    {
        $this->ensureOwner($story);
        abort_unless($image->story_id === $story->id, 404);

        $path = $image->path;
        $image->delete();
        Storage::disk('public')->delete($path);

        if ($request->expectsJson()) {
            $count = $story->images()->count();

            return response()->json([
                'message' => 'Đã xóa ảnh.',
                'count' => $count,
                'remaining' => max(0, StoryImage::MAX_PER_STORY - $count),
            ]);
        }

        return redirect()->route('writer.stories.images.index', $story)
            ->with('success', 'Đã xóa ảnh.');
    }

    private function ensureOwner(Story $story): void
    {
        abort_unless($story->user_id === auth()->id(), 403);
    }
}
