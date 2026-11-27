<?php

use App\Http\Controllers\DownloadAppController;
use App\Http\Controllers\PrivatePropertyMediaController;
use App\Http\Controllers\PublicLegalController;
use App\Http\Controllers\PublicMapController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Livewire\Owners\OwnerPortalPage;
use App\Livewire\Owners\SubmitChangeRequestPage;
use App\Livewire\Owners\SubmitPropertyPage;
use App\Livewire\Owners\TrackSubmissionPage;
use App\Livewire\Public\CatalogPage;
use App\Livewire\Public\ContactCallbackPage;
use App\Livewire\Public\FavoritesComparePage;
use App\Livewire\Public\HomePage;
use App\Livewire\Public\ListingShowPage;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

Route::livewire('/', HomePage::class)->name('public.home');
Route::get('/map', PublicMapController::class)->name('public.map');
Route::get('/sitemap.xml', SitemapController::class)->name('public.sitemap');
Route::get('/download/app', DownloadAppController::class)->name('public.download-app');
Route::livewire('/sale', CatalogPage::class)->defaults('section', 'sale')->name('public.sale');
Route::livewire('/rent', CatalogPage::class)->defaults('section', 'rent')->name('public.rent');
Route::livewire('/installment', CatalogPage::class)->defaults('section', 'installment')->name('public.installment');
Route::livewire('/favorites', FavoritesComparePage::class)->name('public.favorites');
Route::livewire('/contact', ContactCallbackPage::class)->name('public.contact');
Route::get('/privacy', [PublicLegalController::class, 'privacy'])->name('public.privacy');
Route::get('/terms', [PublicLegalController::class, 'terms'])->name('public.terms');

Route::livewire('/owner/portal', OwnerPortalPage::class)->name('owners.portal');
Route::livewire('/owner/submit', SubmitPropertyPage::class)->name('owners.submit');
Route::livewire('/owner/request', SubmitChangeRequestPage::class)->name('owners.request');
Route::livewire('/owner/track', TrackSubmissionPage::class)->name('owners.track');

Route::get('/admin/properties/{property}/private-media/{media}', PrivatePropertyMediaController::class)
    ->middleware(['web', EnsureUserIsActive::class, Authenticate::class])
    ->name('properties.private-media.download');

Route::livewire('/{offerType}/{code}/{slug}', ListingShowPage::class)
    ->whereIn('offerType', ['sale', 'rent'])
    ->name('public.listing.show');
