<?php

use App\Models\Chapter;
use App\Models\Story;
use App\Models\StoryImage;
use App\Models\User;
use App\Services\StoryDeletionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

function galleryStory(?User $owner = null): Story
{
    $owner ??= User::factory()->create(['status' => true]);

    return Story::factory()->create(['user_id' => $owner->id, 'status_publish' => true]);
}

test('an author uploads several images at once and they show on the story page', function () {
    $story = galleryStory();

    $this->actingAs($story->user)->post(route('writer.stories.images.store', $story), [
        'images' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.png')],
        'caption' => 'Cảnh mở đầu',
    ])->assertRedirect(route('writer.stories.images.index', $story));

    $images = $story->images()->get();
    expect($images)->toHaveCount(3);
    $images->each(fn ($image) => Storage::disk('public')->assertExists($image->path));

    $html = $this->get(route('stories.show', $story))->assertOk()->getContent();
    expect($html)->toContain('Hình ảnh (3)')
        ->toContain($images->first()->url())
        ->toContain('Cảnh mở đầu');
    expect($images->first()->url())->toStartWith('/storage/');
});

test('the story page shows an empty image section without images', function () {
    $story = galleryStory();

    $this->get(route('stories.show', $story))->assertOk()->assertSee('Chưa có hình ảnh nào.');
});

test('only the owner can manage the images of a story', function () {
    $story = galleryStory();
    $other = User::factory()->create(['status' => true]);
    $image = $story->images()->create(['path' => 'story-images/x.jpg', 'sort_order' => 1]);

    $this->actingAs($other)->get(route('writer.stories.images.index', $story))->assertForbidden();
    $this->actingAs($other)->post(route('writer.stories.images.store', $story), [
        'images' => [UploadedFile::fake()->image('a.png')],
    ])->assertForbidden();
    $this->actingAs($other)->delete(route('writer.stories.images.destroy', [$story, $image]))->assertForbidden();

    expect($story->images()->count())->toBe(1);

    auth()->logout();
    $this->get(route('writer.stories.images.index', $story))->assertRedirect(route('login'));
});

test('only real images up to the size limit are accepted', function (Closure $files) {
    $story = galleryStory();

    $this->actingAs($story->user)->post(route('writer.stories.images.store', $story), ['images' => $files()])
        ->assertSessionHasErrors();

    expect($story->images()->count())->toBe(0);
})->with([
    'svg' => [fn () => [UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')]],
    'text file' => [fn () => [UploadedFile::fake()->create('x.txt', 5, 'text/plain')]],
    'over 3 MB' => [fn () => [UploadedFile::fake()->image('big.png')->size(3073)]],
    'one bad among good' => [fn () => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->create('x.php', 5, 'text/plain')]],
    'too many in one go' => [fn () => array_map(fn ($i) => UploadedFile::fake()->image("$i.png"), range(1, 11))],
]);

test('a story holds at most 30 images and nothing is stored when the limit would be passed', function () {
    $story = galleryStory();
    foreach (range(1, 28) as $i) {
        $story->images()->create(['path' => "story-images/$i.jpg", 'sort_order' => $i]);
    }

    $this->actingAs($story->user)->post(route('writer.stories.images.store', $story), [
        'images' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.png')],
    ])->assertStatus(422);

    expect($story->images()->count())->toBe(28)
        ->and(Storage::disk('public')->allFiles('story-images'))->toBe([]);
});

test('an author deletes one image and its file', function () {
    $story = galleryStory();
    Storage::disk('public')->put('story-images/one.jpg', 'x');
    $image = $story->images()->create(['path' => 'story-images/one.jpg', 'sort_order' => 1]);

    $this->actingAs($story->user)->delete(route('writer.stories.images.destroy', [$story, $image]))
        ->assertRedirect(route('writer.stories.images.index', $story));

    expect(StoryImage::find($image->id))->toBeNull();
    Storage::disk('public')->assertMissing('story-images/one.jpg');
});

test('an image of another story cannot be deleted through this story', function () {
    $story = galleryStory();
    $otherStory = galleryStory($story->user);
    $image = $otherStory->images()->create(['path' => 'story-images/o.jpg', 'sort_order' => 1]);

    $this->actingAs($story->user)->delete(route('writer.stories.images.destroy', [$story, $image]))->assertNotFound();

    expect(StoryImage::find($image->id))->not->toBeNull();
});

test('soft deleting keeps the images and permanent deletion removes the files', function () {
    $story = galleryStory();
    Storage::disk('public')->put('story-images/keep.jpg', 'x');
    $story->images()->create(['path' => 'story-images/keep.jpg', 'sort_order' => 1]);

    app(StoryDeletionService::class)->delete($story, 'test');
    Storage::disk('public')->assertExists('story-images/keep.jpg');

    app(StoryDeletionService::class)->forceDelete($story, 'test');
    Storage::disk('public')->assertMissing('story-images/keep.jpg');
    expect(StoryImage::count())->toBe(0);
});

test('the writer story list links to the image manager', function () {
    $story = galleryStory();

    $this->actingAs($story->user)->get(route('writer.stories.index'))
        ->assertOk()->assertSee(route('writer.stories.images.index', $story), false);
});

test('an author edits and clears the caption of one image', function () {
    $story = galleryStory();
    $image = $story->images()->create(['path' => 'story-images/c.png', 'caption' => 'Cũ', 'sort_order' => 1]);
    $other = $story->images()->create(['path' => 'story-images/d.png', 'caption' => 'Giữ', 'sort_order' => 2]);

    $this->actingAs($story->user)->patch(route('writer.stories.images.update', [$story, $image]), ['caption' => 'Chú thích mới'])
        ->assertRedirect(route('writer.stories.images.index', $story));
    expect($image->fresh()->caption)->toBe('Chú thích mới')->and($other->fresh()->caption)->toBe('Giữ');

    $this->actingAs($story->user)->patch(route('writer.stories.images.update', [$story, $image]), ['caption' => ''])->assertRedirect();
    expect($image->fresh()->caption)->toBeNull();

    $this->actingAs($story->user)->patch(route('writer.stories.images.update', [$story, $image]), ['caption' => str_repeat('a', 151)])
        ->assertSessionHasErrors('caption');
});

test('only the owner edits captions and never through another story', function () {
    $story = galleryStory();
    $image = $story->images()->create(['path' => 'story-images/c.png', 'caption' => 'Cũ', 'sort_order' => 1]);
    $otherStory = galleryStory($story->user);

    $this->actingAs(User::factory()->create(['status' => true]))
        ->patch(route('writer.stories.images.update', [$story, $image]), ['caption' => 'X'])->assertForbidden();
    $this->actingAs($story->user)
        ->patch(route('writer.stories.images.update', [$otherStory, $image]), ['caption' => 'X'])->assertNotFound();

    expect($image->fresh()->caption)->toBe('Cũ');
});

test('the story page shows four images first with a button for the rest and next and previous controls', function () {
    $story = galleryStory();
    foreach (range(1, 9) as $i) {
        $story->images()->create(['path' => "story-images/$i.png", 'sort_order' => $i]);
    }

    $html = $this->get(route('stories.show', $story))->assertOk()->getContent();

    expect($html)->toContain('Hình ảnh (9)')
        ->toContain('Xem thêm 5 ảnh')
        ->toContain('id="galleryPrev"')
        ->toContain('id="galleryNext"')
        ->and(substr_count($html, 'story-gallery-extra d-none'))->toBe(5);
});

test('a story with a single image has no more button and no next or previous controls', function () {
    $story = galleryStory();
    $story->images()->create(['path' => 'story-images/1.png', 'sort_order' => 1]);

    $this->get(route('stories.show', $story))->assertOk()
        ->assertDontSee('id="galleryMore"', false)
        ->assertDontSee('id="galleryPrev"', false);
});

test('saving a caption and deleting an image answer JSON when the page asks for it', function () {
    $story = galleryStory();
    Storage::disk('public')->put('story-images/j.png', 'x');
    $image = $story->images()->create(['path' => 'story-images/j.png', 'sort_order' => 1]);
    $keep = $story->images()->create(['path' => 'story-images/k.png', 'sort_order' => 2]);

    $this->actingAs($story->user)->patchJson(route('writer.stories.images.update', [$story, $image]), ['caption' => 'Mới'])
        ->assertOk()->assertJson(['message' => 'Đã lưu chú thích.', 'caption' => 'Mới']);

    $this->actingAs($story->user)->patchJson(route('writer.stories.images.update', [$story, $image]), ['caption' => str_repeat('a', 151)])
        ->assertStatus(422)->assertJsonValidationErrors('caption');

    $this->actingAs($story->user)->deleteJson(route('writer.stories.images.destroy', [$story, $image]))
        ->assertOk()->assertJson(['message' => 'Đã xóa ảnh.', 'count' => 1, 'remaining' => 29]);

    Storage::disk('public')->assertMissing('story-images/j.png');
    expect(StoryImage::find($keep->id))->not->toBeNull();
});

test('the image manager page wires saving and deleting without reloading the page', function () {
    $story = galleryStory();
    $story->images()->create(['path' => 'story-images/1.png', 'sort_order' => 1]);

    $this->actingAs($story->user)->get(route('writer.stories.images.index', $story))->assertOk()
        ->assertSee('data-ajax-form', false)
        ->assertSee('id="imagesCount"', false)
        ->assertSee('X-Requested-With', false);
});

test('the images of a story also show inside its chapters', function () {
    $story = galleryStory();
    $chapter = Chapter::factory()->create(['story_id' => $story->id, 'status' => true]);
    $story->images()->create(['path' => 'story-images/1.png', 'caption' => 'Ảnh trong chương', 'sort_order' => 1]);

    $this->get(route('chapters.show', [$story, $chapter->slug]))->assertOk()
        ->assertSee('Hình ảnh (1)')
        ->assertSee('/storage/story-images/1.png', false)
        ->assertSee('Ảnh trong chương');
});

test('the image section always shows on story and chapter pages, with a message when there are none', function () {
    $story = galleryStory();
    $chapter = Chapter::factory()->create(['story_id' => $story->id, 'status' => true]);

    foreach ([route('stories.show', $story), route('chapters.show', [$story, $chapter->slug])] as $url) {
        $this->get($url)->assertOk()
            ->assertSee('Hình ảnh (0)')
            ->assertSee('Chưa có hình ảnh nào.')
            ->assertDontSee('id="galleryModal"', false);
    }
});
