<?php

use Illuminate\Support\Facades\Route;

// API Mobile pour l'application de collecte SIM
Route::prefix('v1')->name('mobile.api.v1.')->group(function () {

    // Authentification (publiques)
    Route::post('/login', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'login'])->name('login')
        ->middleware('throttle:5,1');
    // Routes protégées (token Sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'logout'])->name('logout');

        // Endpoints collecteur : jeton d'un collecteur SIM actif uniquement
        Route::middleware('sim.collector')->group(function () {
        // Données de référence (marchés, produits)
        Route::get('/markets', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'getMarkets'])->name('markets');
        Route::get('/products', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'getProducts'])->name('products');
        Route::get('/product-categories', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'getProductCategories'])->name('product-categories');

        // Profil collecteur
        Route::get('/profile', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'getProfile'])->name('profile');

        // Collectes
        Route::post('/collections', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'submitCollection'])->name('collections.submit');
        Route::get('/collections', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'getCollections'])->name('collections.index');
        Route::get('/collections/pending', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'getPendingCollections'])->name('collections.pending');

        // Synchronisation
        Route::post('/sync', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'syncPendingCollections'])->name('sync');
        Route::get('/sync/history', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'getSyncHistory'])->name('sync.history');

        // Localisation en temps réel
        Route::post('/location', [App\Http\Controllers\Api\Mobile\CollectorLocationController::class, 'updateLocation'])->name('location.update');

        // Application mobile SIM v2 (fiches complètes, statistiques, notifications)
        Route::get('/catalog', [App\Http\Controllers\Api\Mobile\SimMobileAppController::class, 'catalog'])->name('catalog');
        Route::get('/markets/status', [App\Http\Controllers\Api\Mobile\SimMobileAppController::class, 'marketsStatus'])->name('markets.status');
        Route::post('/fiches', [App\Http\Controllers\Api\Mobile\SimMobileAppController::class, 'submitFiche'])->name('fiches.submit');
        Route::get('/fiches', [App\Http\Controllers\Api\Mobile\SimMobileAppController::class, 'fiches'])->name('fiches.index');
        Route::get('/stats/dashboard', [App\Http\Controllers\Api\Mobile\SimMobileAppController::class, 'dashboardStats'])->name('stats.dashboard');
        Route::get('/notifications', [App\Http\Controllers\Api\Mobile\SimMobileAppController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [App\Http\Controllers\Api\Mobile\SimMobileAppController::class, 'markNotificationsRead'])->name('notifications.read');
        Route::put('/profile', [App\Http\Controllers\Api\Mobile\SimMobileAppController::class, 'updateProfile'])->name('profile.update');

        // Stats du collecteur
        Route::get('/stats', [App\Http\Controllers\Api\Mobile\SimCollectionController::class, 'getCollectorStats'])->name('stats');
        });

        // Distribution (aide alimentaire / bons-matière)
        // distribution.user : jeton d'un membre du personnel actif et non expiré (jamais un collecteur SIM).
        Route::prefix('distribution')->middleware('distribution.user')->group(function () {
            Route::post('/logout', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'logout']);
            Route::get('/sync', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'sync']);
            Route::post('/beneficiaires', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'storeBeneficiaire']);
            Route::post('/beneficiaries', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'storeBeneficiaryV2']);
            Route::post('/beneficiaires/batch', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'batch']);
            Route::post('/beneficiaries/batch', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'batchBeneficiaries']);
            Route::post('/scan', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'scan']);
            Route::get('/tickets/history', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'ticketsHistory']);
            Route::get('/scans/history', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'scansHistory']);
            Route::get('/tickets/{code}', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'ticket']);

            // Nouvelles routes pour le système complet
            Route::get('/events', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'events']);
            Route::get('/events/{id}/plannings', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'eventPlannings']);
            Route::get('/my-plannings', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'myPlannings']);
            Route::get('/plannings', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'myPlannings']);
            Route::get('/plannings/{id}/beneficiaries', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'planningBeneficiaries']);
            Route::post('/beneficiaries/{id}/validate', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'validateBeneficiary']);
            Route::post('/beneficiaries/{id}/generate-ticket', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'generateTicket']);
            Route::post('/tickets/{code}/verify', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'verifyTicket']);
            Route::post('/tickets/{qrToken}/collect', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'collectKit']);

            // APK Scanner : plannings affectes comme scanner (indépendant de l'affectation distributeur)
            Route::get('/scan/plannings', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'myScanPlannings']);
            Route::get('/scan/plannings/{id}/tickets', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'scanPlanningTickets']);
            Route::post('/check-duplicate', [App\Http\Controllers\Api\Mobile\DistributionController::class, 'checkDuplicate']);
        });
    });
});
