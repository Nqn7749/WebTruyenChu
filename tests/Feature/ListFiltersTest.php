<?php

use App\Models\Ad;
use App\Models\AdminActivityLog;
use App\Models\Category;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Role;
use App\Models\Story;
use App\Models\Tag;
use App\Models\User;

function listAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);

    return User::factory()->create(['role_id' => $role->id, 'status' => true, 'name' => 'Quản trị Một']);
}

// ---------------------------------------------------------------- admin: stories

test('the admin story list searches, filters and sorts', function () {
    $admin = listAdmin();
    $author = User::factory()->create(['name' => 'Tác Giả Bút']);
    Story::factory()->create(['title' => 'Kiếm Đạo', 'user_id' => $author->id, 'status_publish' => true, 'status' => 'ongoing', 'views' => 5, 'is_hot' => true]);
    Story::factory()->create(['title' => 'Hồng Hoang', 'status_publish' => false, 'status' => 'completed', 'views' => 50]);
    Story::factory()->create(['title' => 'Anh Sao', 'status_publish' => true, 'status' => 'completed', 'views' => 20]);

    $get = fn (array $q) => test()->actingAs($admin)->get(route('admin.stories.index', $q));

    $get(['q' => 'Kiếm'])->assertOk()->assertSee('Kiếm Đạo')->assertDontSee('Hồng Hoang');
    $get(['q' => 'Tác Giả Bút'])->assertOk()->assertSee('Kiếm Đạo')->assertDontSee('Anh Sao');
    $get(['publish' => 'hidden'])->assertOk()->assertSee('Hồng Hoang')->assertDontSee('Kiếm Đạo');
    $get(['state' => 'completed'])->assertOk()->assertSee('Anh Sao')->assertDontSee('Kiếm Đạo');
    $get(['flag' => 'hot'])->assertOk()->assertSee('Kiếm Đạo')->assertDontSee('Anh Sao');
    $get(['flag' => 'nochapter'])->assertOk()->assertSee('Anh Sao');
    $get(['sort' => 'views'])->assertOk()->assertSeeInOrder(['Hồng Hoang', 'Anh Sao', 'Kiếm Đạo']);
    $get(['sort' => 'title'])->assertOk()->assertSeeInOrder(['Anh Sao', 'Hồng Hoang', 'Kiếm Đạo']);
    $get(['q' => 'không có gì'])->assertOk()->assertSee('Không có truyện nào khớp bộ lọc.');
});

// ---------------------------------------------------------------- admin: categories and tags

test('the admin category list searches, filters by level and sorts by story count', function () {
    $admin = listAdmin();
    $parent = Category::factory()->create(['name' => 'Tiên Hiệp', 'parent_id' => null]);
    $child = Category::factory()->create(['name' => 'Huyền Huyễn', 'parent_id' => $parent->id]);
    $child->stories()->attach(Story::factory()->count(2)->create()->pluck('id'));

    $get = fn (array $q) => test()->actingAs($admin)->get(route('admin.categories.index', $q));

    $get(['q' => 'Huyền'])->assertOk()->assertSee('Huyền Huyễn');
    $get(['q' => 'Tiên'])->assertOk()->assertSee('Tiên Hiệp');
    $get(['level' => 'root'])->assertOk()->assertSee('Tiên Hiệp')->assertDontSee('Huyền Huyễn');
    $get(['level' => 'child'])->assertOk()->assertSee('Huyền Huyễn');
    $get(['sort' => 'stories'])->assertOk()->assertSeeInOrder(['Huyền Huyễn', 'Tiên Hiệp']);
});

test('the admin tag list searches and separates used and unused tags', function () {
    $admin = listAdmin();
    $used = Tag::factory()->create(['name' => 'xuyenkhong']);
    $unused = Tag::factory()->create(['name' => 'trongsinh']);
    $used->stories()->attach(Story::factory()->create()->id);

    $get = fn (array $q) => test()->actingAs($admin)->get(route('admin.tags.index', $q));

    $get(['q' => 'xuyen'])->assertOk()->assertSee('xuyenkhong')->assertDontSee('trongsinh');
    $get(['usage' => 'used'])->assertOk()->assertSee('xuyenkhong')->assertDontSee('trongsinh');
    $get(['usage' => 'unused'])->assertOk()->assertSee('trongsinh')->assertDontSee('xuyenkhong');
    $get(['sort' => 'name'])->assertOk()->assertSeeInOrder(['trongsinh', 'xuyenkhong']);
});

// ---------------------------------------------------------------- admin: users

test('the admin user list searches by name or email and filters by role and state', function () {
    $admin = listAdmin();
    $memberRole = Role::query()->firstOrCreate(['slug' => 'user'], ['name' => 'Thành viên']);
    User::factory()->create(['name' => 'Lan Anh', 'email' => 'lan@example.test', 'username' => 'lananh', 'role_id' => $memberRole->id, 'status' => true]);
    User::factory()->create(['name' => 'Bình Minh', 'email' => 'binh@example.test', 'username' => 'binhminh', 'role_id' => $memberRole->id, 'status' => false]);

    $get = fn (array $q) => test()->actingAs($admin)->get(route('admin.users.index', $q));

    $get(['q' => 'lan@example'])->assertOk()->assertSee('Lan Anh')->assertDontSee('Bình Minh');
    $get(['q' => 'binhminh'])->assertOk()->assertSee('Bình Minh')->assertDontSee('Lan Anh');
    $get(['state' => 'locked'])->assertOk()->assertSee('Bình Minh')->assertDontSee('Lan Anh');
    $get(['state' => 'active'])->assertOk()->assertSee('Lan Anh')->assertDontSee('Bình Minh');
    $get(['role' => (string) $admin->role_id])->assertOk()->assertSee('Quản trị Một')->assertDontSee('Lan Anh');
    $get(['sort' => 'name'])->assertOk()->assertSeeInOrder(['Bình Minh', 'Lan Anh']);
});

// ---------------------------------------------------------------- admin: comments

test('the admin comment list searches content, user and story and filters hidden ones', function () {
    $admin = listAdmin();
    $story = Story::factory()->create(['title' => 'Truyện Bị Bàn Luận']);
    $commenter = User::factory()->create(['name' => 'Người Bình Luận']);
    $parent = Comment::factory()->create(['story_id' => $story->id, 'user_id' => $commenter->id, 'content' => 'Hay quá đi mất']);
    Comment::factory()->create(['story_id' => $story->id, 'content' => 'Một lời trả lời', 'parent_id' => $parent->id]);
    Comment::factory()->create(['content' => 'Bình luận khác hẳn', 'is_hidden' => true]);

    $get = fn (array $q) => test()->actingAs($admin)->get(route('admin.comments.index', $q));

    $get(['q' => 'Hay quá'])->assertOk()->assertSee('Hay quá đi mất')->assertDontSee('Bình luận khác hẳn');
    $get(['q' => 'Người Bình Luận'])->assertOk()->assertSee('Hay quá đi mất')->assertDontSee('Bình luận khác hẳn');
    $get(['q' => 'Truyện Bị Bàn Luận'])->assertOk()->assertSee('Hay quá đi mất')->assertSee('Một lời trả lời');
    $get(['state' => 'hidden'])->assertOk()->assertSee('Bình luận khác hẳn')->assertDontSee('Hay quá đi mất');
    $get(['kind' => 'reply'])->assertOk()->assertSee('Một lời trả lời')->assertDontSee('Hay quá đi mất');
    $get(['sort' => 'oldest'])->assertOk()->assertSeeInOrder(['Hay quá đi mất', 'Một lời trả lời', 'Bình luận khác hẳn']);
});

// ---------------------------------------------------------------- admin: reports

test('the admin report list keeps its status filter and adds search, type and sort', function () {
    $admin = listAdmin();
    $reporter = User::factory()->create(['name' => 'Người Tố Cáo']);
    $story = Story::factory()->create();
    $comment = Comment::factory()->create();
    $story->reports()->create(['reporter_id' => $reporter->id, 'reason' => 'Nội dung vi phạm bản quyền']);
    $comment->reports()->create(['reporter_id' => User::factory()->create()->id, 'reason' => 'Spam quảng cáo']);

    $get = fn (array $q) => test()->actingAs($admin)->get(route('admin.reports.index', $q));

    $get([])->assertOk()->assertSee('Nội dung vi phạm bản quyền')->assertSee('Spam quảng cáo');
    $get(['q' => 'bản quyền'])->assertOk()->assertSee('Nội dung vi phạm bản quyền')->assertDontSee('Spam quảng cáo');
    $get(['q' => 'Người Tố Cáo'])->assertOk()->assertSee('Nội dung vi phạm bản quyền')->assertDontSee('Spam quảng cáo');
    $get(['type' => 'comment'])->assertOk()->assertSee('Spam quảng cáo')->assertDontSee('Nội dung vi phạm bản quyền');
    $get(['sort' => 'oldest'])->assertOk()->assertSeeInOrder(['Nội dung vi phạm bản quyền', 'Spam quảng cáo']);
    $get(['status' => 'resolved'])->assertOk()->assertDontSee('Spam quảng cáo');
    $get(['status' => 'nonsense'])->assertSessionHasErrors('status');
});

// ---------------------------------------------------------------- admin: chapters, ads, logs

test('the chapter lists of admin and writer search by title or number and filter drafts', function () {
    $admin = listAdmin();
    $story = Story::factory()->create();
    Chapter::factory()->create(['story_id' => $story->id, 'chapter_number' => 1, 'title' => 'Khởi đầu', 'status' => true]);
    Chapter::factory()->create(['story_id' => $story->id, 'chapter_number' => 2, 'title' => 'Bản nháp thử', 'status' => false]);
    Chapter::factory()->create(['story_id' => $story->id, 'chapter_number' => 30, 'title' => 'Cao trào', 'status' => true]);

    $pages = [
        [$admin, fn (array $q) => route('admin.stories.chapters.index', [$story] + $q)],
        [$story->user, fn (array $q) => route('writer.stories.chapters.index', [$story] + $q)],
    ];

    foreach ($pages as [$user, $url]) {
        $get = fn (array $q) => test()->actingAs($user)->get($url($q));

        $get(['q' => 'Khởi'])->assertOk()->assertSee('Khởi đầu')->assertDontSee('Cao trào');
        $get(['q' => '30'])->assertOk()->assertSee('Cao trào')->assertDontSee('Khởi đầu');
        $get(['state' => 'draft'])->assertOk()->assertSee('Bản nháp thử')->assertDontSee('Khởi đầu');
        $get(['sort' => 'number_desc'])->assertOk()->assertSeeInOrder(['Cao trào', 'Bản nháp thử', 'Khởi đầu']);
        $get([])->assertOk()->assertSeeInOrder(['Khởi đầu', 'Bản nháp thử', 'Cao trào']);
    }
});

test('the admin ad list searches and filters by placement, state and type', function () {
    $admin = listAdmin();
    Ad::query()->create(['name' => 'Banner Mùa Đông', 'placement' => 'home_left', 'type' => 'code', 'html_code' => '<i></i>', 'is_active' => true, 'sort_order' => 0]);
    Ad::query()->create(['name' => 'Khuyến mãi Tết', 'placement' => 'story_right', 'type' => 'code', 'html_code' => '<i></i>', 'is_active' => false, 'sort_order' => 0, 'clicks' => 9]);

    $get = fn (array $q) => test()->actingAs($admin)->get(route('admin.ads.index', $q));

    $get(['q' => 'Mùa Đông'])->assertOk()->assertSee('Banner Mùa Đông')->assertDontSee('Khuyến mãi Tết');
    $get(['placement' => 'story_right'])->assertOk()->assertSee('Khuyến mãi Tết')->assertDontSee('Banner Mùa Đông');
    $get(['state' => 'off'])->assertOk()->assertSee('Khuyến mãi Tết')->assertDontSee('Banner Mùa Đông');
    $get(['state' => 'running'])->assertOk()->assertSee('Banner Mùa Đông')->assertDontSee('Khuyến mãi Tết');
    $get(['type' => 'image'])->assertOk()->assertDontSee('Banner Mùa Đông');
    $get(['sort' => 'clicks'])->assertOk()->assertSeeInOrder(['Khuyến mãi Tết', 'Banner Mùa Đông']);
});

test('the admin activity log searches text and admin names and keeps the action filter', function () {
    $admin = listAdmin();
    AdminActivityLog::query()->create(['admin_id' => $admin->id, 'action' => 'story.deleted', 'description' => 'Xóa truyện Kiếm Đạo']);
    AdminActivityLog::query()->create(['admin_id' => $admin->id, 'action' => 'ad.created', 'description' => 'Tạo quảng cáo mới']);

    $get = fn (array $q) => test()->actingAs($admin)->get(route('admin.activity-logs.index', $q));

    $get(['q' => 'Kiếm Đạo'])->assertOk()->assertSee('Xóa truyện Kiếm Đạo')->assertDontSee('Tạo quảng cáo mới');
    $get(['q' => 'Quản trị Một'])->assertOk()->assertSee('Xóa truyện Kiếm Đạo')->assertSee('Tạo quảng cáo mới');
    $get(['action' => 'ad.created'])->assertOk()->assertSee('Tạo quảng cáo mới')->assertDontSee('Xóa truyện Kiếm Đạo');
    $get(['sort' => 'oldest'])->assertOk()->assertSeeInOrder(['Xóa truyện Kiếm Đạo', 'Tạo quảng cáo mới']);
});

// ---------------------------------------------------------------- writer: stories and comments

test('the writer story list filters by state and sorts', function () {
    $writer = User::factory()->create(['status' => true]);
    $public = Story::factory()->create(['user_id' => $writer->id, 'title' => 'Truyện Công Khai', 'status_publish' => true, 'views' => 1]);
    $hidden = Story::factory()->create(['user_id' => $writer->id, 'title' => 'Truyện Bị Gỡ', 'status_publish' => false, 'views' => 9]);
    $deleted = Story::factory()->create(['user_id' => $writer->id, 'title' => 'Truyện Đã Xóa']);
    $deleted->delete();
    Chapter::factory()->create(['story_id' => $public->id]);

    $get = fn (array $q) => test()->actingAs($writer)->get(route('writer.stories.index', $q));

    $get(['state' => 'public'])->assertOk()->assertSee('Truyện Công Khai')->assertDontSee('Truyện Bị Gỡ')->assertDontSee('Truyện Đã Xóa');
    $get(['state' => 'hidden'])->assertOk()->assertSee('Truyện Bị Gỡ')->assertDontSee('Truyện Công Khai');
    $get(['state' => 'deleted'])->assertOk()->assertSee('Truyện Đã Xóa')->assertDontSee('Truyện Công Khai');
    $get(['state' => 'nochapter'])->assertOk()->assertSee('Truyện Bị Gỡ')->assertDontSee('Truyện Công Khai');
    $get(['sort' => 'views'])->assertOk()->assertSeeInOrder(['Truyện Bị Gỡ', 'Truyện Công Khai']);
    $get(['sort' => 'chapters'])->assertOk()->assertSeeInOrder(['Truyện Công Khai', 'Truyện Bị Gỡ']);
});

test('the writer comment list searches and filters hidden comments of their own stories only', function () {
    $writer = User::factory()->create(['status' => true]);
    $story = Story::factory()->create(['user_id' => $writer->id, 'title' => 'Truyện Của Tôi']);
    Comment::factory()->create(['story_id' => $story->id, 'content' => 'Khen rất nhiều']);
    Comment::factory()->create(['story_id' => $story->id, 'content' => 'Chê khá nhiều', 'is_hidden' => true]);
    Comment::factory()->create(['content' => 'Của truyện người khác']);

    $get = fn (array $q) => test()->actingAs($writer)->get(route('writer.comments.index', $q));

    $get(['q' => 'Khen'])->assertOk()->assertSee('Khen rất nhiều')->assertDontSee('Chê khá nhiều');
    $get(['state' => 'hidden'])->assertOk()->assertSee('Chê khá nhiều')->assertDontSee('Khen rất nhiều');
    $get(['q' => 'người khác'])->assertOk()->assertDontSee('Của truyện người khác');
    $get(['sort' => 'oldest'])->assertOk()->assertSeeInOrder(['Khen rất nhiều', 'Chê khá nhiều']);
});

// ---------------------------------------------------------------- shared behaviour

test('every list ignores array or unknown filter values instead of failing', function () {
    $admin = listAdmin();
    $story = Story::factory()->create();

    $routes = [
        route('admin.stories.index'), route('admin.categories.index'), route('admin.tags.index'), route('admin.users.index'),
        route('admin.comments.index'), route('admin.reports.index'), route('admin.ads.index'), route('admin.activity-logs.index'),
        route('admin.stories.chapters.index', $story), route('writer.stories.index'), route('writer.comments.index'),
    ];

    foreach ($routes as $url) {
        $user = str_contains($url, '/admin') ? $admin : $story->user;
        foreach (['q[]=a', 'sort[]=x', 'sort=drop table', 'state[]=a&role=999&level=zzz&usage[]=1', 'q='.str_repeat('a', 500)] as $query) {
            test()->actingAs($user)->get($url.(str_contains($url, '?') ? '&' : '?').$query)->assertOk();
        }
    }
});

test('percent and underscore are searched literally in the admin lists', function () {
    $admin = listAdmin();
    Story::factory()->create(['title' => 'Giảm 100% hôm nay']);
    Story::factory()->create(['title' => 'Truyện thường']);

    test()->actingAs($admin)->get(route('admin.stories.index', ['q' => '100%']))->assertOk()->assertSee('Giảm 100%')->assertDontSee('Truyện thường');
    test()->actingAs($admin)->get(route('admin.stories.index', ['q' => '%']))->assertOk()->assertDontSee('Truyện thường');
});

test('the filter state is kept in the page links and a reset link appears only when something is set', function () {
    $admin = listAdmin();
    foreach (range(1, 20) as $i) {
        Story::factory()->create(['title' => "Kiếm số $i", 'status_publish' => true]);
    }

    $filtered = test()->actingAs($admin)->get(route('admin.stories.index', ['q' => 'Kiếm', 'publish' => 'public', 'sort' => 'title']))->assertOk();
    $filtered->assertSee('Xóa lọc');
    expect($filtered->getContent())->toContain('q=K')->toContain('publish=public')->toContain('sort=title')->toContain('page=2');

    test()->actingAs($admin)->get(route('admin.stories.index'))->assertOk()->assertDontSee('Xóa lọc');
});

test('only admins can open the admin lists', function () {
    $member = User::factory()->create(['status' => true]);

    test()->actingAs($member)->get(route('admin.stories.index', ['q' => 'a']))->assertForbidden();
});

test('active filters show as removable chips and a clear button with their count', function () {
    $admin = listAdmin();
    Story::factory()->create(['title' => 'Kiếm Đạo', 'status_publish' => true, 'status' => 'ongoing']);

    $html = test()->actingAs($admin)
        ->get(route('admin.stories.index', ['q' => 'Kiếm', 'publish' => 'public', 'sort' => 'views']))
        ->assertOk()->getContent();

    expect(substr_count($html, 'data-filter-chip'))->toBe(3)
        ->and($html)->toContain('Từ khóa: Kiếm')
        ->toContain('Công khai: Đã công khai')
        ->toContain('Sắp xếp: Lượt xem')
        ->toContain('data-clear-filters')
        ->toContain('text-bg-danger">3<');

    // A chip's link drops only its own parameter and keeps the rest.
    preg_match('#<a href="([^"]*)"[^>]*data-filter-chip>\s*Công khai#', $html, $match);
    $url = html_entity_decode($match[1] ?? '');
    expect($url)->toContain('q=')->toContain('sort=views')->not->toContain('publish=');
});

test('the default list has no chips and no clear button', function () {
    $admin = listAdmin();

    test()->actingAs($admin)->get(route('admin.stories.index'))->assertOk()
        ->assertDontSee('data-filter-chip', false)
        ->assertDontSee('data-clear-filters', false);
});
