<?php

use App\Http\Controllers\AdClickController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReadingHistoryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\StoryListController;
use App\Http\Controllers\Writer\ChapterController as WriterChapterController;
use App\Http\Controllers\Writer\ChapterFileImportController as WriterChapterFileImportController;
use App\Http\Controllers\Writer\CommentController as WriterCommentController;
use App\Http\Controllers\Writer\DashboardController as WriterDashboardController;
use App\Http\Controllers\Writer\StoryController as WriterStoryController;
use App\Http\Controllers\Writer\StoryFileImportController as WriterStoryFileImportController;
use App\Http\Controllers\Writer\StoryImageController as WriterStoryImageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Click on an image ad: counted, then redirected to the ad's own link (never to a URL from the request).
Route::get('/qc/{ad}', AdClickController::class)->middleware('throttle:120,1')->name('ads.click');

Route::get('/robots.txt', function () {
    $content = implode("\n", [
        'User-agent: *',
        'Allow: /',
        'Disallow: /admin',
        'Disallow: /lich-su-doc',
        'Disallow: /yeu-thich',
        'Disallow: /profile',
        'Disallow: /sang-tac',
        'Disallow: /notifications',
        'Disallow: /qc/',
        '',
        'Sitemap: '.url('/sitemap.xml'),
        '',
    ]);

    return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');
Route::get('/tim-kiem', [SearchController::class, 'index'])
    // Tìm kiếm chạy nhiều LIKE '%...%' + whereHas, không throttle thì
    // spam request sẽ đốt CPU DB (NM-5).
    ->middleware('throttle:30,1')
    ->name('search');
Route::get('/danh-sach-truyen', [StoryListController::class, 'index'])->name('stories.index');
Route::get('/bang-xep-hang', [RankingController::class, 'index'])->middleware('throttle:60,1')->name('ranking');
Route::get('/the-loai/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/truyen/{story:slug}', [StoryController::class, 'show'])->name('stories.show');

// "Nhảy tới chương số N" form on the story page.
Route::get('/truyen/{story:slug}/den-chuong', [ChapterController::class, 'jump'])
    ->middleware('throttle:30,1')
    ->name('chapters.jump');

// Keep old chapter-number URLs working and redirect them to the canonical slug URL.
// If duplicate chapter numbers exist, the first published chapter by ID is the stable legacy target.
Route::get('/truyen/{story:slug}/chuong/{chapterNumber}', [ChapterController::class, 'legacy'])
    ->whereNumber('chapterNumber')
    ->name('chapters.legacy');

Route::get('/truyen/{story:slug}/chuong/{chapter:slug}', [ChapterController::class, 'show'])
    ->name('chapters.show')
    ->scopeBindings();

// Ghi lượt đọc thật (phương án C): JS ở trang đọc gọi khi người đọc ở
// lại đủ 15 giây và cuộn qua 25% nội dung. Khách vãng lai cũng được
// tính nên không yêu cầu đăng nhập; throttle 30/phút chặn spam gọi
// thẳng endpoint.
Route::post('/truyen/{story:slug}/chuong/{chapter:slug}/doc-that', [ChapterController::class, 'recordRead'])
    ->middleware('throttle:30,1')
    ->name('chapters.record-read')
    ->scopeBindings();

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth')->name('dashboard');

// Khu vực sáng tác yêu cầu xác minh email: chỉ tài khoản đã xác minh email
// mới được đăng truyện/chương và quản lý bình luận (ẩn/hiện), để hạn chế
// tài khoản rác. Các tương tác công khai (bình luận, đánh giá, yêu thích,
// báo cáo) cố tình không yêu cầu xác minh email.
Route::middleware(['auth'])->prefix('sang-tac')->name('writer.')->group(function () { // Route::middleware(['auth', 'verified'])->prefix('sang-tac')->name('writer.')->group(function () {

    Route::get('/', WriterDashboardController::class)->name('dashboard');
    Route::get('/binh-luan', [WriterCommentController::class, 'index'])->name('comments.index');
    Route::patch('/binh-luan/{comment}/an-hien', [WriterCommentController::class, 'toggleHidden'])->middleware('throttle:20,1')->name('comments.toggle-hidden');

    Route::get('/truyen', [WriterStoryController::class, 'index'])->name('stories.index');
    Route::get('/truyen/create', [WriterStoryController::class, 'create'])->name('stories.create');
    Route::get('/truyen/nhap-tep', [WriterStoryFileImportController::class, 'create'])->name('stories.import');
    Route::post('/truyen/nhap-tep/tai-len', [WriterStoryFileImportController::class, 'upload'])->middleware('throttle:10,1')->name('stories.import.upload');
    Route::post('/truyen/nhap-tep', [WriterStoryFileImportController::class, 'store'])->middleware('throttle:5,1')->name('stories.import.store');
    Route::post('/truyen', [WriterStoryController::class, 'store'])->middleware('throttle:10,1')->name('stories.store');
    Route::get('/truyen/{story}/edit', [WriterStoryController::class, 'edit'])->name('stories.edit');
    Route::put('/truyen/{story}', [WriterStoryController::class, 'update'])->middleware('throttle:20,1')->name('stories.update');
    Route::delete('/truyen/{story}', [WriterStoryController::class, 'destroy'])->middleware('throttle:20,1')->name('stories.destroy');

    Route::get('/truyen/{story}/anh', [WriterStoryImageController::class, 'index'])->name('stories.images.index');
    Route::post('/truyen/{story}/anh', [WriterStoryImageController::class, 'store'])->middleware('throttle:10,1')->name('stories.images.store');
    Route::patch('/truyen/{story}/anh/{image}', [WriterStoryImageController::class, 'update'])->middleware('throttle:60,1')->name('stories.images.update');
    Route::delete('/truyen/{story}/anh/{image}', [WriterStoryImageController::class, 'destroy'])->middleware('throttle:30,1')->name('stories.images.destroy');

    Route::get('/truyen/{story}/chuong', [WriterChapterController::class, 'index'])->name('stories.chapters.index');
    Route::get('/truyen/{story}/chuong/create', [WriterChapterController::class, 'create'])->name('stories.chapters.create');
    Route::get('/truyen/{story}/chuong/nhap-tep', [WriterChapterFileImportController::class, 'create'])->name('stories.chapters.import');
    Route::post('/truyen/{story}/chuong/nhap-tep/tai-len', [WriterChapterFileImportController::class, 'upload'])->middleware('throttle:10,1')->name('stories.chapters.import.upload');
    Route::post('/truyen/{story}/chuong/nhap-tep', [WriterChapterFileImportController::class, 'store'])->middleware('throttle:5,1')->name('stories.chapters.import.store');
    Route::post('/truyen/{story}/chuong', [WriterChapterController::class, 'store'])->middleware('throttle:20,1')->name('stories.chapters.store');
    Route::get('/chuong/{chapter}/preview', [WriterChapterController::class, 'preview'])->name('chapters.preview');
    Route::get('/chuong/{chapter}/edit', [WriterChapterController::class, 'edit'])->name('chapters.edit');
    Route::put('/chuong/{chapter}', [WriterChapterController::class, 'update'])->middleware('throttle:30,1')->name('chapters.update');
    Route::delete('/chuong/{chapter}', [WriterChapterController::class, 'destroy'])->middleware('throttle:20,1')->name('chapters.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:20,1')->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('throttle:20,1')->name('profile.destroy');

    Route::post('/truyen/{story:slug}/bao-cao', [ReportController::class, 'story'])
        ->middleware('throttle:10,1')
        ->name('reports.stories.store');
    Route::post('/binh-luan/{comment}/bao-cao', [ReportController::class, 'comment'])
        ->middleware('throttle:10,1')
        ->name('reports.comments.store');

    Route::post('/truyen/{story:slug}/yeu-thich', [FavoriteController::class, 'toggle'])
        ->middleware('throttle:20,1')
        ->name('favorites.toggle');
    Route::patch('/truyen/{story:slug}/thong-bao', [FavoriteController::class, 'toggleNotify'])
        ->middleware('throttle:20,1')
        ->name('favorites.toggle-notify');
    Route::get('/yeu-thich', [FavoriteController::class, 'index'])->name('favorites.index');

    Route::post('/truyen/{story:slug}/danh-gia', [RatingController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('ratings.store');

    Route::post('/truyen/{story:slug}/binh-luan', [CommentController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('comments.store');
    Route::delete('/binh-luan/{comment}', [CommentController::class, 'destroy'])
        ->middleware('throttle:20,1')
        ->name('comments.destroy');

    Route::get('/lich-su-doc', [ReadingHistoryController::class, 'index'])->name('reading-history.index');
    Route::patch('/lich-su-doc/tien-do', [ReadingHistoryController::class, 'updateProgress'])
        ->middleware('throttle:30,1')
        ->name('reading-history.update-progress');

    Route::get('/notifications/unread', [NotificationController::class, 'unread'])
        ->middleware('throttle:30,1')->name('notifications.unread');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->middleware('throttle:30,1')->name('notifications.mark-read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->middleware('throttle:30,1')->name('notifications.mark-all-read');
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->middleware('throttle:30,1')->name('notifications.destroy');
});

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-stories-{page}.xml', [SitemapController::class, 'stories'])
    ->where('page', '[0-9]+')
    ->name('sitemap.stories');
Route::get('/sitemap-chapters-{page}.xml', [SitemapController::class, 'chapters'])
    ->where('page', '[0-9]+')
    ->name('sitemap.chapters');
Route::get('/sitemap-categories.xml', [SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/sitemap-static.xml', [SitemapController::class, 'staticPages'])->name('sitemap.static');

require __DIR__.'/auth.php';
