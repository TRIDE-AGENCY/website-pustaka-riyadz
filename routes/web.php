<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Route;

Route::name('user.')->group(function () {
    Route::get('/', User\MainController::class)->name('index');
    Route::get('/blogs', [User\BlogController::class, 'index'])->name('blogs.index');
    Route::get('/blogs/{blog:slug}', [User\BlogController::class, 'show'])->name('blogs.show');
    Route::get('/books', [User\BookController::class, 'index'])->name('books.index');
    Route::get('/books/{book:slug}', User\BookController::class)->name('books.show');

    Route::middleware('guest')->group(function () {
        Route::get('/login', [User\AuthController::class, 'login'])->name('login');
        Route::post('/login', [User\AuthController::class, 'authenticate'])->name('login.store');
        Route::get('/register', [User\AuthController::class, 'register'])->name('register');
        Route::post('/register', [User\AuthController::class, 'store'])->name('register.store');
        Route::get('/forgot-password', [User\PasswordResetController::class, 'request'])->name('password.request');
        Route::post('/forgot-password', [User\PasswordResetController::class, 'email'])->name('password.email');
        Route::get('/reset-password/{token}', [User\PasswordResetController::class, 'reset'])->name('password.reset');
        Route::post('/reset-password', [User\PasswordResetController::class, 'update'])->name('password.update');
    });
});

Route::post('/logout', [User\AuthController::class, 'logout'])->middleware('auth')->name('user.logout');

Route::prefix('/member')->middleware(['auth', 'member'])->name('member.')->group(function () {
    Route::get('/dashboard', Member\DashboardController::class)->name('dashboard');
    Route::get('/profile', [Member\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Member\ProfileController::class, 'update'])->name('profile.update');
    Route::get('/regions/provinces', [Member\RegionController::class, 'provinces'])->name('regions.provinces');
    Route::get('/regions/regencies/{province}', [Member\RegionController::class, 'regencies'])->name('regions.regencies');
    Route::get('/regions/districts/{regency}', [Member\RegionController::class, 'districts'])->name('regions.districts');
    Route::get('/regions/villages/{district}', [Member\RegionController::class, 'villages'])->name('regions.villages');
    Route::get('/regions/postal-codes/{postalCode}', [Member\RegionController::class, 'postalCode'])->name('regions.postal-code');
    Route::get('/service-requests', [Member\ServiceRequestController::class, 'index'])->name('service-requests.index');
    Route::get('/service-requests/create', [Member\ServiceRequestController::class, 'create'])->name('service-requests.create');
    Route::post('/service-requests', [Member\ServiceRequestController::class, 'store'])->name('service-requests.store');
    Route::get('/documents/{document:uuid}/download', [Member\ServiceRequestController::class, 'downloadDocument'])->name('documents.download');
    Route::get('/documents/{document:uuid}/preview', [Member\ServiceRequestController::class, 'previewDocument'])->name('documents.preview');
    Route::get('/service-requests/{serviceRequest:slug}', [Member\ServiceRequestController::class, 'show'])->name('service-requests.show');
    Route::get('/service-requests/{serviceRequest:slug}/payment-proof', [Member\ServiceRequestController::class, 'downloadPaymentProof'])->name('service-requests.payment-proof');
    Route::post('/service-requests/{serviceRequest:slug}/response', [Member\ServiceRequestController::class, 'respond'])->name('service-requests.respond');
    Route::post('/service-requests/{serviceRequest:slug}/confirmation', [Member\ServiceRequestController::class, 'confirmStage'])->name('service-requests.confirm-stage');
    Route::get('/documents', [Member\ServiceRequestController::class, 'documents'])->name('documents.index');
    Route::get('/notifications', [Member\ServiceRequestController::class, 'notifications'])->name('notifications.index');
    Route::put('/notifications/{notification}/read', [Member\ServiceRequestController::class, 'markNotificationRead'])->name('notifications.read');
    Route::put('/notifications/{notification}/open', [Member\ServiceRequestController::class, 'openNotification'])->name('notifications.open');
});

Route::prefix('/admin')->name('admin.')->group(function () {
    Route::group(['middleware' => ['auth', 'admin']], function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');

        Route::middleware('root.admin')->controller(Admin\ServiceRequestController::class)->name('service_requests.')->group(function () {
            Route::get('/service-requests', 'index')->name('index');
            Route::get('/service-requests-export', 'export')->name('export');
            Route::get('/service-request-documents/{document:uuid}/download', 'downloadDocument')->name('documents.download');
            Route::get('/service-requests/{serviceRequest:slug}/payment-proof', 'downloadPaymentProof')->name('payment-proof');
            Route::get('/service-requests/{serviceRequest:slug}', 'show')->name('show');
            Route::put('/service-requests/{serviceRequest:slug}', 'update')->name('update');
        });

        Route::middleware('root.admin')->controller(Admin\HeroSectionController::class)->name('hero_sections.')->group(function () {
            Route::get('/hero-sections', 'index')->name('index');
            Route::put('/hero-sections', 'update')->name('update');
        });

        Route::controller(Admin\BlogController::class)->name('blogs.')->group(function () {
            Route::get('/blogs', 'index')->name('index');
            Route::get('/blogs/create', 'create')->name('create');
            Route::post('/blogs', 'store')->name('store');
            Route::post('/blogs/upload-image', 'uploadImageEditor')->name('upload_image');
            Route::get('/blogs/{blog}/edit', 'edit')->name('edit');
            Route::put('/blogs/{blog}', 'update')->name('update');
            Route::delete('/blogs/{blog}', 'destroy')->name('destroy');
        });

        Route::controller(Admin\BlogAdController::class)->name('blog_ads.')->group(function () {
            Route::get('/blog-ads', 'index')->name('index');
            Route::post('/blog-ads', 'store')->name('store');
            Route::put('/blog-ads/{blogAd}', 'update')->name('update');
            Route::delete('/blog-ads/{blogAd}', 'destroy')->name('destroy');
        });

        Route::controller(Admin\BookController::class)->name('books.')->group(function () {
            Route::get('/books', 'index')->name('index');
            Route::get('/books/create', 'create')->name('create');
            Route::post('/books', 'store')->name('store');
            Route::get('/books/{book}/edit', 'edit')->name('edit');
            Route::put('/books/{book}', 'update')->name('update');
            Route::delete('/books/{book}', 'destroy')->name('destroy');
        });

        Route::controller(Admin\TestimonialController::class)->name('testimonials.')->group(function () {
            Route::get('/testimonials', 'index')->name('index');
            Route::post('/testimonials', 'store')->name('store');
            Route::put('/testimonials/{testimonial}', 'update')->name('update');
            Route::delete('/testimonials/{testimonial}', 'destroy')->name('destroy');
        });

        Route::middleware('root.admin')->controller(Admin\AdvantageController::class)->name('advantages.')->group(function () {
            Route::get('/advantages', 'index')->name('index');
            Route::post('/advantages', 'store')->name('store');
            Route::put('/advantages/{advantage}', 'update')->name('update');
            Route::delete('/advantages/{advantage}', 'destroy')->name('destroy');
        });

        Route::middleware('root.admin')->controller(Admin\ProcessStepController::class)->name('process_steps.')->group(function () {
            Route::get('/process-steps', 'index')->name('index');
            Route::put('/process-steps', 'update')->name('update');
        });

        Route::middleware('root.admin')->controller(Admin\FaqController::class)->name('faqs.')->group(function () {
            Route::get('/faqs', 'index')->name('index');
            Route::get('/faqs/create', 'create')->name('create');
            Route::post('/faqs', 'store')->name('store');
            Route::get('/faqs/{faq}/edit', 'edit')->name('edit');
            Route::put('/faqs/{faq}', 'update')->name('update');
            Route::delete('/faqs/{faq}', 'destroy')->name('destroy');
        });

        Route::middleware('root.admin')->controller(Admin\ManuscriptCategoryController::class)->name('manuscript_categories.')->group(function () {
            Route::get('/manuscript-categories', 'index')->name('index');
            Route::get('/manuscript-categories/create', 'create')->name('create');
            Route::post('/manuscript-categories', 'store')->name('store');
            Route::get('/manuscript-categories/{manuscriptCategory}/edit', 'edit')->name('edit');
            Route::put('/manuscript-categories/{manuscriptCategory}', 'update')->name('update');
            Route::delete('/manuscript-categories/{manuscriptCategory}', 'destroy')->name('destroy');
        });

        Route::middleware('root.admin')->controller(Admin\ServiceController::class)->name('services.')->group(function () {
            Route::get('/services', 'index')->name('index');
            Route::get('/services/create', 'create')->name('create');
            Route::post('/services', 'store')->name('store');
            Route::post('/services/upload-image', 'uploadImageEditor')->name('upload_image');
            Route::get('/services/{service}/edit', 'edit')->name('edit');
            Route::put('/services/{service}', 'update')->name('update');
            Route::delete('/services/{service}', 'destroy')->name('destroy');
        });

        Route::middleware('root.admin')->controller(Admin\UserController::class)->name('users.')->group(function () {
            Route::get('/users', 'index')->name('index');
            Route::post('/users', 'store')->name('store');
            Route::put('/users/{user}', 'update')->name('update');
            Route::delete('/users/{user}', 'destroy')->name('destroy');
        });

        Route::middleware('root.admin')->controller(Admin\SettingController::class)->name('settings.')->group(function () {
            Route::get('/settings', 'index')->name('index');
            Route::put('/settings', 'update')->name('update');
        });

        Route::controller(Admin\AccountController::class)->name('account.')->group(function () {
            Route::get('/account', 'index')->name('index');
            Route::put('/account/{account}', 'update')->name('update');
        });
    });
});
