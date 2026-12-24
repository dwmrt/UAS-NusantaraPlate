<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UtilityController;
use Illuminate\Support\Facades\Route;

// Halaman Publik
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/resep', [PublicController::class, 'articles'])->name('articles.index');
Route::get('/resep/{id}', [PublicController::class, 'articleDetail'])->whereNumber('id')->name('articles.show');
Route::post('/resep/{id}', [PublicController::class, 'articleAction'])->whereNumber('id')->name('articles.action');
Route::get('/peta-rasa', [PublicController::class, 'regions'])->name('regions');
Route::get('/galeri', [PublicController::class, 'gallery'])->name('gallery');
Route::get('/kontributor/{username}', [PublicController::class, 'contributor'])->name('contributors.show');
Route::get('/tentang', [PublicController::class, 'about'])->name('about');
Route::get('/kontak', [PublicController::class, 'contact'])->name('contact');
Route::post('/kontak', [PublicController::class, 'sendContact'])->name('contact.send');

// Autentikasi
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// API & Utilitas (Captcha, Cek Unik, Placeholder SVG)
Route::get('/cek-unik', [UtilityController::class, 'checkUnique'])->name('api.check');
Route::get('/api/cek', [UtilityController::class, 'checkUnique']);
Route::get('/api/cek.php', [UtilityController::class, 'checkUnique']);
Route::get('/captcha-img', [UtilityController::class, 'captchaImage'])->name('api.captcha');
Route::get('/api/captcha', [UtilityController::class, 'captchaImage']);
Route::get('/api/captcha_img.php', [UtilityController::class, 'captchaImage']);
Route::get('/placeholder', [UtilityController::class, 'placeholder'])->name('placeholder');
Route::get('/media/{folder}/{file}', [UtilityController::class, 'serveMedia'])
    ->whereIn('folder', ['artikel', 'galeri', 'profil'])
    ->where('file', '[\w.-]+')
    ->name('media.show');

// Area Kontributor (User Login)
Route::prefix('user')->name('user.')->middleware('np.auth')->group(function () {
    Route::get('/', [UserController::class, 'dashboard'])->name('dashboard');
    Route::get('/resep', [UserController::class, 'articles'])->name('articles');
    Route::post('/resep/hapus', [UserController::class, 'deleteArticle'])->name('articles.delete');
    Route::get('/resep/buat', [UserController::class, 'articleForm'])->name('articles.create');
    Route::post('/resep/buat', [UserController::class, 'saveArticle'])->name('articles.store');
    Route::get('/resep/{id}/edit', [UserController::class, 'articleForm'])->whereNumber('id')->name('articles.edit');
    Route::post('/resep/{id}/edit', [UserController::class, 'saveArticle'])->whereNumber('id')->name('articles.update');

    Route::get('/galeri', [UserController::class, 'galleries'])->name('galleries');
    Route::post('/galeri/hapus', [UserController::class, 'deleteGallery'])->name('galleries.delete');
    Route::get('/galeri/buat', [UserController::class, 'galleryForm'])->name('galleries.create');
    Route::post('/galeri/buat', [UserController::class, 'saveGallery'])->name('galleries.store');
    Route::get('/galeri/{id}/edit', [UserController::class, 'galleryForm'])->whereNumber('id')->name('galleries.edit');
    Route::post('/galeri/{id}/edit', [UserController::class, 'saveGallery'])->whereNumber('id')->name('galleries.update');

    Route::get('/favorit', [UserController::class, 'favorites'])->name('favorites');
    Route::post('/favorit/hapus', [UserController::class, 'removeFavorite'])->name('favorites.remove');

    Route::get('/profil', [UserController::class, 'profile'])->name('profile');
    Route::post('/profil', [UserController::class, 'updateProfile'])->name('profile.update');

    Route::get('/password', [UserController::class, 'password'])->name('password');
    Route::post('/password', [UserController::class, 'updatePassword'])->name('password.update');
});

// Area Administrator (Admin Login)
Route::prefix('admin')->name('admin.')->middleware(['np.auth', 'np.admin'])->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users/aksi', [AdminController::class, 'userAction'])->name('users.action');
    Route::get('/users/buat', [AdminController::class, 'userForm'])->name('users.create');
    Route::post('/users/buat', [AdminController::class, 'saveUser'])->name('users.store');
    Route::get('/users/{id}/edit', [AdminController::class, 'userForm'])->whereNumber('id')->name('users.edit');
    Route::post('/users/{id}/edit', [AdminController::class, 'saveUser'])->whereNumber('id')->name('users.update');

    Route::get('/resep', [AdminController::class, 'articles'])->name('articles');
    Route::post('/resep/aksi', [AdminController::class, 'articleAction'])->name('articles.action');
    Route::get('/resep/buat', [AdminController::class, 'articleForm'])->name('articles.create');
    Route::post('/resep/buat', [AdminController::class, 'saveArticle'])->name('articles.store');
    Route::get('/resep/{id}/edit', [AdminController::class, 'articleForm'])->whereNumber('id')->name('articles.edit');
    Route::post('/resep/{id}/edit', [AdminController::class, 'saveArticle'])->whereNumber('id')->name('articles.update');

    Route::get('/galeri', [AdminController::class, 'galleries'])->name('galleries');
    Route::post('/galeri/hapus', [AdminController::class, 'deleteGallery'])->name('galleries.delete');
    Route::get('/galeri/buat', [AdminController::class, 'galleryForm'])->name('galleries.create');
    Route::post('/galeri/buat', [AdminController::class, 'saveGallery'])->name('galleries.store');
    Route::get('/galeri/{id}/edit', [AdminController::class, 'galleryForm'])->whereNumber('id')->name('galleries.edit');
    Route::post('/galeri/{id}/edit', [AdminController::class, 'saveGallery'])->whereNumber('id')->name('galleries.update');

    Route::get('/pesan', [AdminController::class, 'messages'])->name('messages');
    Route::post('/pesan/hapus', [AdminController::class, 'deleteMessage'])->name('messages.delete');

    Route::get('/export', [AdminController::class, 'export'])->name('export');
});
