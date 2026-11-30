<?php

use App\Models\Story;
use App\Models\User;

function writerWithStories(): User
{
    $writer = User::factory()->create(['status' => true]);
    Story::factory()->create(['user_id' => $writer->id, 'title' => 'Kiếm Đạo Độc Tôn', 'author_name' => 'Lão Mặc']);
    Story::factory()->create(['user_id' => $writer->id, 'title' => 'Hồng Hoang Ký', 'author_name' => 'Thanh Vân']);
    Story::factory()->create(['user_id' => $writer->id, 'title' => 'Giảm 100% mỗi_ngày', 'author_name' => 'Bút Danh']);

    return $writer;
}

test('a writer finds their stories by title or pen name', function () {
    $writer = writerWithStories();

    $this->actingAs($writer)->get(route('writer.stories.index', ['q' => 'Kiếm Đạo']))
        ->assertOk()->assertSee('Kiếm Đạo Độc Tôn')->assertDontSee('Hồng Hoang Ký');

    $this->actingAs($writer)->get(route('writer.stories.index', ['q' => 'Thanh Vân']))
        ->assertOk()->assertSee('Hồng Hoang Ký')->assertDontSee('Kiếm Đạo Độc Tôn');
});

test('the search only covers the stories of the writer', function () {
    $writer = writerWithStories();
    Story::factory()->create(['title' => 'Kiếm Của Người Khác', 'author_name' => 'Ai Đó']);

    $this->actingAs($writer)->get(route('writer.stories.index', ['q' => 'Kiếm']))
        ->assertOk()->assertSee('Kiếm Đạo Độc Tôn')->assertDontSee('Kiếm Của Người Khác');
});

test('the search says so when nothing matches and offers to clear it', function () {
    $writer = writerWithStories();

    $this->actingAs($writer)->get(route('writer.stories.index', ['q' => 'không có truyện này']))
        ->assertOk()
        ->assertSee('Không có truyện nào khớp bộ lọc')
        ->assertSee('Xóa lọc');
});

test('percent and underscore are searched literally and arrays do not break the page', function () {
    $writer = writerWithStories();

    $this->actingAs($writer)->get(route('writer.stories.index', ['q' => '100%']))
        ->assertOk()->assertSee('Giảm 100%')->assertDontSee('Kiếm Đạo Độc Tôn');

    $this->actingAs($writer)->get(route('writer.stories.index', ['q' => '%']))
        ->assertOk()->assertDontSee('Kiếm Đạo Độc Tôn');

    $this->actingAs($writer)->get(route('writer.stories.index', ['q' => ['a']]))
        ->assertOk()->assertSee('Kiếm Đạo Độc Tôn')->assertSee('Hồng Hoang Ký');
});

test('an empty search lists everything and keeps the term while paging', function () {
    $writer = writerWithStories();

    $this->actingAs($writer)->get(route('writer.stories.index', ['q' => '']))
        ->assertOk()->assertSee('Kiếm Đạo Độc Tôn')->assertSee('Hồng Hoang Ký')->assertDontSee('Xóa lọc');

    foreach (range(1, 14) as $i) {
        Story::factory()->create(['user_id' => $writer->id, 'title' => "Kiếm số $i"]);
    }

    $this->actingAs($writer)->get(route('writer.stories.index', ['q' => 'Kiếm']))
        ->assertOk()->assertSee('q=K', false);
});
