<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController; // Make sure this is imported
use App\Http\Controllers\Admin; // Import Admin namespace
use App\Http\Controllers\Admin\DirectorMessageController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Local previews can use public uploads absent from a SQL-only snapshot.
if (app()->environment('local') && config('filesystems.public_media_origin')) {
    Route::get('/storage/{mediaPath}', function (string $mediaPath) {
        abort_if(str_contains($mediaPath, '..'), 404);
        $url = rtrim(config('filesystems.public_media_origin'), '/').'/storage/'
            .implode('/', array_map('rawurlencode', explode('/', $mediaPath)));

        return redirect()->away($url);
    })->where('mediaPath', '(?:posts/(?:images|pdfs)|director)/[^/]+');
}

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/post/{post}', [HomeController::class, 'show'])->name('post.show');
Route::get('/category/{category}', [HomeController::class, 'category'])->name('category.show');
Route::get('/thumb/{post}/{width}-{version}.webp', \App\Http\Controllers\PublicThumbnail::class)
    ->whereNumber('post')->where('width', '360|720')->where('version', '[a-f0-9]{16}')->name('site.thumb')
    ->withoutMiddleware([\Illuminate\Session\Middleware\StartSession::class, \Illuminate\View\Middleware\ShareErrorsFromSession::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
Route::get('/search', [HomeController::class, 'search'])->name('site.search');
Route::get('/sitemap.xml', [HomeController::class, 'sitemap'])->name('site.sitemap');
Route::get('/posts', [HomeController::class, 'allPosts'])->name('posts.index');
// --- End ---


// Authenticated User Routes (Dashboard, Profile)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->middleware(['verified'])->name('dashboard'); // Assuming dashboard is for general users

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


// Admin Routes
// Prefix '/admin', Name Prefix 'admin.', Middleware 'auth' (and potentially 'admin' role middleware)
Route::middleware(['auth', /* 'admin' */])->prefix('admin')->name('admin.')->group(function () {

    Route::view('/', 'dashboard')->name('dashboard');

    // Resource Controllers for Admin
    Route::resource('categories', Admin\CategoryController::class);
    Route::delete('posts/bulk-destroy', [Admin\PostController::class, 'bulkDestroy'])->name('posts.bulkDestroy');
    Route::resource('posts', Admin\PostController::class);
    Route::get('menu-post-options', [Admin\MenuController::class, 'postOptions'])->name('menus.post-options');
    Route::get('menu-preview', [Admin\MenuController::class, 'preview'])->name('menus.preview');
    Route::resource('menus', Admin\MenuController::class);
    Route::resource('users', Admin\UserController::class); // Assuming you have this


    Route::get('home-news', [Admin\HomeNewsController::class, 'edit'])->name('home-news.edit');
    Route::put('home-news', [Admin\HomeNewsController::class, 'update'])->name('home-news.update');
    Route::get('popup', [Admin\PopupController::class, 'edit'])->name('popup.edit');
    Route::put('popup', [Admin\PopupController::class, 'update'])->name('popup.update');

    Route::get('/director/edit', [DirectorMessageController::class, 'edit'])->name('director.edit');
    Route::put('/director/update', [DirectorMessageController::class, 'update'])->name('director.update');

});


require __DIR__ . '/auth.php';
