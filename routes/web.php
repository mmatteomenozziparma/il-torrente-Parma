<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\EmailAuthController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\JsonApiController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\TaxonomyController;
use Illuminate\Support\Facades\Route;

// Landing "I nostri giornali" (WolfPress) e home de Il Torrente.
Route::get('/', [HomeController::class, 'landing'])->name('landing');
Route::get('/giornale', [HomeController::class, 'newspaper'])->name('home');
Route::get('/giornale/chi-siamo', [PageController::class, 'show'])->defaults('slug', 'chi-siamo')->name('about');

Route::get('/articolo/{slug}', [ArticleController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('article.show');
Route::get('/categoria/{slug}', [TaxonomyController::class, 'category'])->where('slug', '[a-z0-9-]+')->name('category.show');
Route::get('/tag/{slug}', [TaxonomyController::class, 'tag'])->where('slug', '[a-z0-9-]+')->name('tag.show');
Route::get('/cerca', [ArticleController::class, 'search'])->middleware('throttle:30,1')->name('search');

Route::get('/privacy-policy', [PageController::class, 'show'])->defaults('slug', 'privacy-policy')->name('privacy');
Route::get('/cookie-policy', [PageController::class, 'show'])->defaults('slug', 'cookie-policy')->name('cookies');

Route::post('/lingua', [LocaleController::class, 'update'])->middleware('throttle:20,1')->name('locale.update');

// Accesso lettori: social login oppure email e password.
Route::middleware('guest')->group(function () {
    Route::get('/accedi', [SocialLoginController::class, 'show'])->name('login');
    Route::get('/registrati', [SocialLoginController::class, 'show'])->name('register');
    Route::get('/auth/{provider}/redirect', [SocialLoginController::class, 'redirect'])
        ->middleware('throttle:10,1')->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialLoginController::class, 'callback'])
        ->middleware('throttle:10,1')->name('social.callback');
    // Apple rimanda indietro con un POST (response_mode=form_post), escluso dal CSRF in bootstrap/app.php.
    Route::post('/auth/{provider}/callback', [SocialLoginController::class, 'callback'])
        ->whereIn('provider', ['apple'])->middleware('throttle:10,1');

    Route::post('/accedi', [EmailAuthController::class, 'login'])->middleware('throttle:email-login')->name('login.email');
    Route::post('/registrati', [EmailAuthController::class, 'register'])->middleware('throttle:5,1')->name('register.email');
    Route::get('/password/dimenticata', [EmailAuthController::class, 'forgotForm'])->name('password.request');
    Route::post('/password/dimenticata', [EmailAuthController::class, 'sendResetLink'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/password/reimposta/{token}', [EmailAuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/password/reimposta', [EmailAuthController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});
Route::middleware('auth')->group(function () {
    Route::get('/email/verifica', [EmailAuthController::class, 'verifyNotice'])->name('verification.notice');
    Route::get('/email/verifica/{id}/{hash}', [EmailAuthController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verifica', [EmailAuthController::class, 'resendVerification'])
        ->middleware('throttle:3,1')->name('verification.send');
});
Route::post('/esci', [SocialLoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::post('/articolo/{slug}/commenti', [CommentController::class, 'store'])
    ->middleware(['auth', 'throttle:comments'])->name('comments.store');

// Feed, sitemap e API in formato JSON:API compatibile con Drupal.
Route::get('/feed', [FeedController::class, 'rss'])->name('feed');
Route::get('/sitemap.xml', [FeedController::class, 'sitemap'])->name('sitemap');
Route::prefix('jsonapi')->middleware('throttle:60,1')->group(function () {
    Route::get('/', [JsonApiController::class, 'index'])->name('jsonapi.index');
    Route::get('/node/{bundle}', [JsonApiController::class, 'nodes'])->whereIn('bundle', ['article', 'page'])->name('jsonapi.nodes');
    Route::get('/node/{bundle}/{uuid}', [JsonApiController::class, 'node'])->whereIn('bundle', ['article', 'page'])->whereUuid('uuid')->name('jsonapi.node');
    Route::get('/taxonomy_term/{vocabulary}', [JsonApiController::class, 'terms'])->whereIn('vocabulary', ['category', 'tags'])->name('jsonapi.terms');
    Route::get('/media/{bundle}', [JsonApiController::class, 'media'])->whereIn('bundle', ['image', 'document', 'video_file'])->name('jsonapi.media');
});

// Vecchi indirizzi WordPress → nuovi indirizzi (301), per non perdere link e posizionamento.
Route::get('/category/{slug}', [LegacyRedirectController::class, 'category'])->where('slug', '[a-z0-9-]+');
Route::get('/tag/{slug}/feed', fn () => redirect()->route('feed', status: 301));
Route::get('/giornali', fn () => redirect()->route('landing', status: 301));
Route::get('/{year}/{month}/{day}/{slug}', [LegacyRedirectController::class, 'post'])
    ->where(['year' => '\d{4}', 'month' => '\d{2}', 'day' => '\d{2}', 'slug' => '[a-z0-9-]+']);
