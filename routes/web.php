<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LinkedInController;

// Pages publiques statiques (ajout Cascade)

// Route fallback pour éviter l'erreur Route [login] not defined
Route::get('/login', function () {
    return redirect('/');
})->name('login');

// Rediriger les anciens liens /about vers la bonne route /a-propos
Route::redirect('/about', '/a-propos', 302);
// Route directe pour /demande (sans préfixe de locale) - utilise directement le contrôleur
Route::get('/demande', [\App\Http\Controllers\Public\DemandeController::class, 'create'])->name('demande.create.direct');
Route::post('/demande', [\App\Http\Controllers\Public\DemandeController::class, 'store'])->name('demande.store.direct');
Route::post('/demande/lettre', [\App\Http\Controllers\Public\DemandeController::class, 'storeLettre'])->name('demande.store.lettre');
// Route directe pour /suivi et PDF (sans préfixe de locale)
Route::middleware([\App\Http\Middleware\PrivateRequestTracking::class, 'throttle:request-tracking'])->group(function () {
    Route::get('/suivi', [\App\Http\Controllers\Public\TrackController::class, 'index'])->name('suivi.direct');
    Route::post('/suivi', [\App\Http\Controllers\Public\TrackController::class, 'track'])->name('suivi.track.direct');
    Route::get('/telecharger-pdf/{code}', [\App\Http\Controllers\Public\TrackController::class, 'download'])->where('code', '[A-Za-z0-9\-]+')->name('track.download.direct');
    Route::get('/suivi/ticket/{token}', [\App\Http\Controllers\Public\TrackController::class, 'ticketPdf'])->where('token', '[A-Za-z0-9_\-]+')->name('suivi.ticket.pdf');
});
Route::get('/missions', [\App\Http\Controllers\Public\GalleryController::class, 'missions'])->name('missions_static');
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\InstitutionController;
use App\Http\Controllers\Public\NewsController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\ReportsController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\ActionController;
use App\Http\Controllers\Public\TrackController;
use App\Http\Controllers\Public\DemandeController;
use App\Http\Controllers\Public\PartnersController;
use App\Http\Controllers\Public\DonationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\NewsletterSubscriptionController;

// Contrôleurs Admin
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DemandesController;
use App\Http\Controllers\Admin\EntrepotsController;
use App\Http\Controllers\Admin\StockController;
// use App\Http\Controllers\Admin\PersonnelController; // Supprimé
// use App\Http\Controllers\Admin\ContenuController; // Supprimé - section non utilisée
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\ActualitesController;
use App\Http\Controllers\Admin\GalerieController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CommunicationController;
use App\Http\Controllers\Admin\MessagesController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\SimReportsController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationControllerNew;
use App\Http\Controllers\Admin\AdminMessageController;
use App\Http\Controllers\Admin\Distribution\CampaignController;
use App\Http\Controllers\Admin\Distribution\PlanningController;
use App\Http\Controllers\Admin\Distribution\BeneficiaireController;
use App\Http\Controllers\Admin\Distribution\BonMatiereController;
use App\Http\Controllers\Admin\Distribution\TicketController;
use App\Http\Controllers\Admin\Distribution\DoublonController;
use App\Http\Controllers\Admin\Distribution\DashboardController as DistributionDashboardController;
use App\Http\Controllers\Admin\Distribution\ExportController;
use App\Http\Controllers\Admin\Distribution\ReportController;

// Contrôleurs DG
use App\Http\Controllers\DG\DashboardController as DGDashboardController;

// Contrôleurs Auth
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\DGLoginController;

// Ancien portail DSAR legacy : remplace par le vrai portail direction (/dsar).
// Les anciennes URLs redirigent vers le nouveau portail dedie.
Route::prefix('Dsar')->group(function () {
    Route::get('/login', fn () => redirect()->route('dsar.login'))->name('dsar.legacy-login');
    Route::get('/', fn () => redirect()->route('dsar.login'))->name('dsar.legacy-home');
});

// Contrôleurs Public
use App\Http\Controllers\Public\AboutController as PublicAboutController;
use App\Http\Controllers\Public\ActualitesController as PublicActualitesController;
use App\Http\Controllers\Public\GalerieController as PublicGalerieController;

// Contrôleurs Admin et DG (déjà importés plus haut)

// Password reset routes (global)
use App\Http\Controllers\Auth\PasswordResetController;

// Connexions legacy /simple-login et /universal-login désactivées : aucune limitation de tentatives
// ni contrôle is_active (audit sécurité). Utiliser les portails dédiés.

// Endpoint pour collecter les violations CSP (utilisé par report-uri)
Route::post('/csp-violations', \App\Http\Controllers\Security\CspReportController::class)
    ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class])
    ->name('csp.report');

// Language switching routes
Route::get('/set-locale/{locale}', [LanguageController::class, 'setLocale'])->name('set-locale');

// Téléchargement des applications mobiles CSAR
Route::get('/telecharger-app', function () {
    $applications = [
        [
            'name' => 'SIM Agricole',
            'role' => 'Collecte hebdomadaire des prix sur les marchés : céréales, bétail, statistiques, notifications',
            'version' => '2.0.0',
            'files' => ['sim-collecte.apk', 'sim-csar.apk'],
            'route' => 'app.download.apk',
            'size' => '≈ 49 Mo',
        ],
        [
            'name' => 'CSAR Distribution',
            'role' => 'Distribution alimentaire et tickets QR des bénéficiaires',
            'version' => '1.0.0',
            'files' => ['csar-distribution.apk'],
            'route' => 'app.distribution.download.apk',
            'size' => '≈ 73 Mo',
        ],
        [
            'name' => 'CSAR Scanner',
            'role' => 'Scan des tickets QR et suivi des collectes',
            'version' => '1.0.0',
            'files' => ['csar-scanner.apk'],
            'route' => 'app.scanner.download.apk',
            'size' => '≈ 65 Mo',
        ],
        [
            'name' => 'CSAR Magasinier',
            'role' => 'Gestion des stocks, mouvements, missions DTL et kits demandeurs',
            'version' => '2.1.0',
            'files' => ['csar-magasinier.apk', 'csar-warehouse.apk'],
            'route' => 'app.magasinier.download.apk',
            'size' => '≈ 65 Mo',
        ],
        [
            'name' => 'CSAR Inspecteur',
            'role' => 'Contrôle et vérification des stocks sur le terrain',
            'version' => '2.0.0',
            'files' => ['csar-inspecteur.apk'],
            'route' => 'app.inspecteur.download.apk',
            'size' => '≈ 50 Mo',
        ],
        [
            'name' => 'CSAR Comptable',
            'role' => 'Comptabilité des matières : mouvements, carburant, matériel',
            'version' => '1.0.0',
            'files' => ['csar-comptable.apk'],
            'route' => 'app.comptable.download.apk',
            'size' => '≈ 51 Mo',
        ],
    ];

    foreach ($applications as &$app) {
        $app['available'] = false;
        foreach ($app['files'] as $name) {
            if (file_exists(public_path('downloads/' . $name))) {
                $app['available'] = true;
                break;
            }
        }
    }
    unset($app);

    return view('public.download-app', ['applications' => $applications]);
})->name('app.download');

Route::get('/telecharger-app/apk', function () {
    // Le fichier peut porter l'un des deux noms selon l'environnement.
    foreach (['sim-collecte.apk', 'sim-csar.apk'] as $name) {
        $file = public_path('downloads/' . $name);
        if (file_exists($file)) {
            return response()->download($file, 'CSAR-SIM-Collecte.apk', [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }
    }
    abort(404, "L'application SIM Collecte n'est pas encore disponible au téléchargement.");
})->name('app.download.apk');

// Téléchargement de l'application Distribution
Route::get('/telecharger-distribution/apk', function () {
    $file = public_path('downloads/csar-distribution.apk');
    if (!file_exists($file)) {
        abort(404, "L'application CSAR Distribution n'est pas encore disponible au téléchargement.");
    }
    return response()->download($file, 'CSAR-Distribution.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('app.distribution.download.apk');

// Téléchargement de l'application Scanner
Route::get('/telecharger-scanner/apk', function () {
    $file = public_path('downloads/csar-scanner.apk');
    if (!file_exists($file)) {
        abort(404, "L'application CSAR Scanner n'est pas encore disponible au téléchargement.");
    }
    return response()->download($file, 'CSAR-Scanner.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('app.scanner.download.apk');

// Téléchargement de l'application Magasinier
Route::get('/telecharger-magasinier/apk', function () {
    foreach (['csar-magasinier.apk', 'csar-warehouse.apk'] as $name) {
        $file = public_path('downloads/' . $name);
        if (file_exists($file)) {
            return response()->download($file, 'CSAR-Magasinier.apk', [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }
    }
    abort(404, "L'application CSAR Magasinier n'est pas encore disponible au téléchargement.");
})->name('app.magasinier.download.apk');

// Téléchargement de l'application Inspecteur
Route::get('/telecharger-inspecteur/apk', function () {
    $file = public_path('downloads/csar-inspecteur.apk');
    if (!file_exists($file)) {
        abort(404, "L'application CSAR Inspecteur n'est pas encore disponible au téléchargement.");
    }
    return response()->download($file, 'CSAR-Inspecteur.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('app.inspecteur.download.apk');

// Téléchargement de l'application Comptable
Route::get('/telecharger-comptable/apk', function () {
    $file = public_path('downloads/csar-comptable.apk');
    if (!file_exists($file)) {
        abort(404, "L'application CSAR Comptable n'est pas encore disponible au téléchargement.");
    }
    return response()->download($file, 'CSAR-Comptable.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('app.comptable.download.apk');

// Redirect root to French by default
Route::get('/', function () {
    return redirect('/fr');
});

// Routes simples pour compatibilité (avant les routes localisées)
Route::get('/news', function () {
    return redirect('/fr/actualites');
})->name('news');

// Localized routes
Route::group(['prefix' => '{locale}', 'where' => ['locale' => 'fr|en|ar'], 'middleware' => ['web', \App\Http\Middleware\SetLocale::class]], function () {
    // Home route
    Route::get('/', [HomeController::class, 'index'])->name('home');

    // Public routes
    Route::get('/a-propos', [AboutController::class, 'index'])->name('about');
    Route::get('/institution', [InstitutionController::class, 'index'])->name('institution');
    Route::get('/actualites', [\App\Http\Controllers\Public\ActualitesController::class, 'index'])->name('news.index');
    Route::get('/actualites/{id}', [\App\Http\Controllers\Public\ActualitesController::class, 'show'])->name('news.show');
    Route::get('/actualites/{id}/download', [\App\Http\Controllers\Public\ActualitesController::class, 'downloadDocument'])->name('news.download');
    Route::post('/actualites/{id}/comment', [\App\Http\Controllers\Public\NewsCommentController::class, 'store'])->name('news.comment.store');
    Route::get('/rapports', [ReportsController::class, 'index'])->name('reports');
    Route::get('/rapports/{id}/telecharger', [ReportsController::class, 'download'])->name('reports.download');
    Route::get('/rapports/{id}/download', [\App\Http\Controllers\Public\ReportsController::class, 'download'])->name('public.reports.download');

    // Flipbook route
    Route::get('/flipbook/{id}', [\App\Http\Controllers\Public\FlipbookController::class, 'show'])->name('flipbook.show');

    // Contact routes
    Route::get('/contact', [ContactController::class, 'index'])->name('contact');
    Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');

    // Testimonials routes (public)
    Route::get('/temoignages', [\App\Http\Controllers\TestimonialController::class, 'index'])->name('testimonials.index');
    Route::get('/temoignages/create', [\App\Http\Controllers\TestimonialController::class, 'create'])->name('testimonials.create');
    Route::post('/temoignages', [\App\Http\Controllers\TestimonialController::class, 'store'])->name('testimonials.store');

    // Action routes
    Route::get('/effectuer-une-action', [ActionController::class, 'index'])->name('action');
    Route::post('/effectuer-une-action', [ActionController::class, 'submit'])->name('request.submit');

    // Track routes
    Route::middleware([\App\Http\Middleware\PrivateRequestTracking::class, 'throttle:request-tracking'])->group(function () {
        Route::get('/suivre-ma-demande', [TrackController::class, 'index'])->name('track');
        Route::post('/suivre-ma-demande', [TrackController::class, 'track'])->name('track.request');
        Route::get('/suivre-ma-demande/{code}/pdf', [TrackController::class, 'download'])->name('track.download');
        Route::get('/verifier/{code}', [TrackController::class, 'verify'])->name('track.verify');
    });

    // Gallery routes
    Route::get('/missions-en-images', [GalleryController::class, 'index'])->name('gallery');
    Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');

    // Public map
    Route::get('/carte-interactive', [HomeController::class, 'map'])->name('map');

    // Public partners
    Route::get('/partenaires', [PartnersController::class, 'index'])->name('partners.index');

    // Projets et interventions
    Route::get('/projets', [\App\Http\Controllers\Public\ProjetsController::class, 'index'])->name('projets.index');

    // Ressources (espace documentaire)
    Route::get('/ressources', [\App\Http\Controllers\Public\RessourcesController::class, 'index'])->name('ressources.index');

    // FAQ
    Route::get('/faq', [\App\Http\Controllers\Public\FaqController::class, 'index'])->name('faq.index');

    // Recherche (outil de recherche plateforme)
    Route::get('/recherche', [\App\Http\Controllers\Public\SearchController::class, 'index'])->name('search.index');

    // Faire un don - Nouveau système de donations
    Route::get('/faire-un-don', [DonationController::class, 'index'])->name('donations.index');
    Route::post('/faire-un-don/process', [DonationController::class, 'process'])->name('donations.process');
    Route::get('/faire-un-don/success/{donation}', [DonationController::class, 'success'])->name('donations.success');
    Route::get('/faire-un-don/cancel', [DonationController::class, 'cancel'])->name('donations.cancel');
    Route::post('/faire-un-don/callback', [DonationController::class, 'callback'])->name('donations.callback');
    Route::match(['get', 'post'], '/faire-un-don/bictorys/callback/{donation}', [DonationController::class, 'bictorysCallback'])->name('donations.bictorys.callback');
    Route::get('/faire-un-don/track', [DonationController::class, 'track'])->name('donations.track');

    // PayPal specific routes
    Route::get('/faire-un-don/paypal/success/{donation}', [DonationController::class, 'paypalSuccess'])->name('donations.paypal.success');
    Route::get('/faire-un-don/paypal/cancel', [DonationController::class, 'paypalCancel'])->name('donations.paypal.cancel');
    Route::post('/faire-un-don/paypal/webhook', [DonationController::class, 'paypalWebhook'])->name('donations.paypal.webhook');

    // API Routes pour donations
    Route::prefix('api/donations')->group(function () {
        Route::get('/statistics', [DonationController::class, 'statistics'])->name('donations.statistics');
        Route::get('/history', [DonationController::class, 'history'])->name('donations.history');
    });

    // Application Mobile - Téléchargement APK
    Route::get('/telecharger-apk', function () {
        $apkPath = public_path('downloads/csar-mobile.apk');
        $placeholderPath = public_path('downloads/csar-mobile.apk.placeholder');

        // Si l'APK réel existe, le télécharger
        if (file_exists($apkPath)) {
            return response()->download($apkPath, 'csar-mobile-v1.0.0.apk', [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }

        // Sinon, afficher la page placeholder
        if (file_exists($placeholderPath)) {
            return view('public.mobile-app.placeholder', [
                'content' => file_get_contents($placeholderPath)
            ]);
        }

        return redirect()->back()->with('info', 'L\'application mobile sera disponible prochainement.');
    })->name('mobile-app.download');

    // Legal pages
    Route::get('/politique-confidentialite', [\App\Http\Controllers\Public\LegalController::class, 'privacy'])->name('privacy');
    Route::get('/conditions-utilisation', [\App\Http\Controllers\Public\LegalController::class, 'terms'])->name('terms');

    // RGPD - Droits utilisateurs (Articles 15, 17, 20)
    Route::middleware(['auth'])->prefix('mes-donnees')->group(function () {
        Route::get('/', [\App\Http\Controllers\Public\GdprController::class, 'index'])->name('gdpr.index');
        Route::post('/exporter', [\App\Http\Controllers\Public\GdprController::class, 'exportData'])->name('gdpr.export');
        Route::delete('/supprimer-compte', [\App\Http\Controllers\Public\GdprController::class, 'deleteAccount'])->name('gdpr.delete');
    });


    // Newsletter - Routes publiques unifiées
    Route::post('/newsletter', [\App\Http\Controllers\Public\NewsletterController::class, 'subscribe'])->name('newsletter.store');
    Route::post('/newsletter/subscribe', [\App\Http\Controllers\Public\NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');
    Route::get('/newsletter/confirmation', [\App\Http\Controllers\Public\NewsletterController::class, 'confirmationPage'])->name('newsletter.confirmation');
    Route::get('/newsletter/confirm/{token}', [\App\Http\Controllers\Public\NewsletterController::class, 'confirm'])->name('newsletter.confirm');
    Route::get('/newsletter/unsubscribe', [\App\Http\Controllers\Public\NewsletterController::class, 'unsubscribePage'])->name('newsletter.unsubscribe');
    Route::post('/newsletter/unsubscribe', [\App\Http\Controllers\Public\NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe.submit');
    Route::get('/newsletter/check', [\App\Http\Controllers\Public\NewsletterController::class, 'checkSubscription'])->name('newsletter.check');

    // Success page for request submission
    Route::get('/demande-succes', [HomeController::class, 'requestSuccess'])->name('request.success');

    // SIM Reports Routes (routes spécifiques AVANT les routes avec paramètres)
    Route::middleware('throttle:90,1')->group(function () {
        Route::get('/sim', [\App\Http\Controllers\Public\SimController::class, 'index'])->name('sim.index');
        Route::get('/sim/presentation', [\App\Http\Controllers\Public\SimController::class, 'presentation'])->name('sim.presentation');
        Route::get('/sim/dashboard', [\App\Http\Controllers\Public\SimController::class, 'dashboard'])->name('sim.dashboard');
        Route::get('/sim/prices', [\App\Http\Controllers\Public\SimController::class, 'prices'])->name('sim.prices');
        Route::get('/sim/consultation-prix', [\App\Http\Controllers\Public\SimController::class, 'consultationPrix'])->name('sim.consultation-prix');
        Route::get('/sim/carte-marches', [\App\Http\Controllers\Public\SimController::class, 'carteMarches'])->name('sim.carte-marches');
        Route::get('/sim/request-access', [\App\Http\Controllers\Public\SimController::class, 'requestAccess'])->name('sim.request-access');
        Route::post('/sim/request-access', [\App\Http\Controllers\Public\SimController::class, 'storeAccessRequest'])->name('sim.request-access.store');
        Route::get('/sim/supply', [\App\Http\Controllers\Public\SimController::class, 'supply'])->name('sim.supply');
        Route::get('/sim/regional', [\App\Http\Controllers\Public\SimController::class, 'regional'])->name('sim.regional');
        Route::get('/sim/distributions', [\App\Http\Controllers\Public\SimController::class, 'distributions'])->name('sim.distributions');
        Route::get('/sim/magasins', [\App\Http\Controllers\Public\SimController::class, 'magasins'])->name('sim.magasins');
        Route::get('/sim/operations', [\App\Http\Controllers\Public\SimController::class, 'operations'])->name('sim.operations');
        Route::get('/sim/{simReport}/download', [\App\Http\Controllers\Public\SimController::class, 'download'])->name('sim.download');
        Route::get('/sim/{simReport}/view', [\App\Http\Controllers\Public\SimController::class, 'view'])->name('sim.view');
        Route::get('/sim/{simReport}', [\App\Http\Controllers\Public\SimController::class, 'show'])->name('sim.show');
    });

    // Public Routes - Formulaire de demande
    Route::get('/demande', [DemandeController::class, 'create'])->name('demande.create');
    Route::post('/demande', [DemandeController::class, 'store'])->name('demande.store');
    Route::post('/demande/lettre', [DemandeController::class, 'storeLettre'])->name('demande.lettre.store');
    Route::get('/demande-succes', [DemandeController::class, 'success'])->name('demande.success');

    // Alias pour les routes requests (compatibilité avec la navigation)
    Route::get('/demandes', [DemandeController::class, 'create'])->name('requests.index');
    Route::get('/demandes/create', [DemandeController::class, 'create'])->name('requests.create');

    // Alias pour la compatibilité avec les anciens liens
    Route::redirect('/demande-static', '/demande', 301);
});

// DRH — Interface Avances Tabaski
Route::prefix('drh')->name('drh.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Auth\DRHLoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\DRHLoginController::class, 'login'])->name('login.submit');
    Route::post('/logout', [\App\Http\Controllers\Auth\DRHLoginController::class, 'logout'])->name('logout');

    // 2FA Challenge (post-login DRH)
    Route::get('/2fa/challenge', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showChallenge'])->name('2fa.challenge');
    Route::post('/2fa/verify', [\App\Http\Controllers\Auth\TwoFactorController::class, 'verify'])
        ->middleware('throttle:10,1')->name('2fa.verify');

    Route::middleware(['drh-access', 'enforce.2fa:drh'])->group(function () {
        Route::get('/2fa/setup', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showSetup'])->name('2fa.setup');
        Route::post('/2fa/enable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'enable'])->name('2fa.enable');
        Route::post('/2fa/disable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'disable'])->name('2fa.disable');
        Route::get('/2fa/recovery-codes', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showRecoveryCodes'])->name('2fa.recovery');
    });

    Route::get('/', fn () => redirect()->route('drh.login'))->name('dashboard');
    Route::match(['get', 'post'], '/{path}', fn () => redirect()->route('drh.login'))->where('path', '.*')->name('fallback');
});

// Admin Routes - Supprimées (dupliquées avec le groupe ci-dessous)

// DG Routes
Route::prefix('dg')->name('dg.')->group(function () {
    // Pages d'authentification DG
    Route::get('/login', [App\Http\Controllers\Auth\DGLoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [App\Http\Controllers\Auth\DGLoginController::class, 'login'])->name('login.submit');
    Route::post('/logout', [App\Http\Controllers\Auth\DGLoginController::class, 'logout'])->name('logout');

    // 2FA Challenge (post-login DG)
    Route::get('/2fa/challenge', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showChallenge'])->name('2fa.challenge');
    Route::post('/2fa/verify', [\App\Http\Controllers\Auth\TwoFactorController::class, 'verify'])
        ->middleware('throttle:10,1')->name('2fa.verify');

    // Routes protégées DG (lecture seule)
    Route::middleware([\App\Http\Middleware\DGMiddleware::class, 'enforce.2fa:dg'])->group(function () {
        Route::get('/2fa/setup', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showSetup'])->name('2fa.setup');
        Route::post('/2fa/enable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'enable'])->name('2fa.enable');
        Route::post('/2fa/disable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'disable'])->name('2fa.disable');
        Route::get('/2fa/recovery-codes', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showRecoveryCodes'])->name('2fa.recovery');
        // Dashboard DG
        Route::get('/', [App\Http\Controllers\DG\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [App\Http\Controllers\DG\DashboardController::class, 'index'])->name('dashboard.alt');
        Route::get('/api/realtime', [App\Http\Controllers\DG\DashboardController::class, 'getRealtimeStats'])->name('api.realtime');
        Route::post('/api/generate-report', [App\Http\Controllers\DG\DashboardController::class, 'generateReport'])->name('api.generate-report');
        Route::get('/reports/download/{filename}', [App\Http\Controllers\DG\DashboardController::class, 'downloadReport'])->name('reports.download');

        // Gestion des demandes (système unifié)
        Route::get('/demandes', [App\Http\Controllers\DG\DemandeController::class, 'index'])->name('demandes.index');
        Route::get('/demandes/{id}', [App\Http\Controllers\DG\DemandeController::class, 'show'])->name('demandes.show');
        Route::put('/demandes/{id}', [App\Http\Controllers\DG\DemandeController::class, 'update'])->name('demandes.update');
        Route::post('/demandes/{id}/signature', [App\Http\Controllers\DG\DemandeController::class, 'uploadSignature'])->name('demandes.signature');
        Route::post('/demandes/{id}/scan', [App\Http\Controllers\DG\DemandeController::class, 'uploadScan'])->name('demandes.scan');
        Route::get('/demandes/{id}/document/{type}', [App\Http\Controllers\DG\DemandeController::class, 'document'])->name('demandes.document');

        // Archives transversales : lecture seule sur toutes les directions
        // (recherche globale, filtres, statistiques, historique de consultation)
        Route::get('/archives', [App\Http\Controllers\DG\ArchiveController::class, 'index'])->name('archives.index');

        // === COURRIER — lecture et fiche de circulation (DG) ===
        Route::get('/courrier', [App\Http\Controllers\DG\CourrierController::class, 'index'])->name('courrier.index');
        Route::get('/courrier/{id}', [App\Http\Controllers\DG\CourrierController::class, 'show'])->name('courrier.show');
        Route::post('/courrier/{id}/transmettre', [App\Http\Controllers\DG\CourrierController::class, 'transmettre'])->name('courrier.transmettre');
        Route::get('/courrier/{id}/document', [App\Http\Controllers\DG\CourrierController::class, 'document'])->name('courrier.document');
        Route::get('/courrier/{id}/reponse/{circulationId}', [App\Http\Controllers\DG\CourrierController::class, 'reponseDocument'])->name('courrier.reponse-document');
        Route::get('/archives/{archive}', [App\Http\Controllers\DG\ArchiveController::class, 'show'])->name('archives.show');
        Route::get('/archives/{archive}/download', [App\Http\Controllers\DG\ArchiveController::class, 'download'])->name('archives.download');

        // Consultation des entrepôts (lecture seule)
        Route::get('/warehouses', [App\Http\Controllers\DG\WarehouseController::class, 'index'])->name('warehouses.index');
        Route::get('/warehouses/{id}', [App\Http\Controllers\DG\WarehouseController::class, 'show'])->name('warehouses.show');

        // Consultation des stocks (lecture seule)
        Route::get('/situation-stocks', [App\Http\Controllers\DG\StockSituationController::class, 'index'])->name('situation-stocks.index');
        Route::get('/situation-stocks/data', [App\Http\Controllers\DG\StockSituationController::class, 'data'])->name('situation-stocks.data');
        Route::get('/situation-stocks/export.csv', [App\Http\Controllers\DG\StockSituationController::class, 'exportCsv'])->name('situation-stocks.export-csv');
        Route::get('/situation-stocks/export.pdf', [App\Http\Controllers\DG\StockSituationController::class, 'exportPdf'])->name('situation-stocks.export-pdf');

        // Vue nationale des stocks (pilotage exécutif DG)
        Route::get('/stocks-national', [App\Http\Controllers\DG\StockNationalController::class, 'index'])->name('stock-national');

        // Circuit opérationnel des stocks : instructions DG → DTL → Inspecteur → Magasinier
        Route::get('/stock-operations', [App\Http\Controllers\StockOperations\OperationController::class, 'index'])->name('stock-operations.index');
        Route::get('/stock-operations/create', [App\Http\Controllers\StockOperations\OperationController::class, 'create'])->name('stock-operations.create');
        Route::post('/stock-operations', [App\Http\Controllers\StockOperations\OperationController::class, 'store'])->name('stock-operations.store');
        Route::get('/stock-operations/{id}', [App\Http\Controllers\StockOperations\OperationController::class, 'show'])->name('stock-operations.show');
        Route::get('/stock-operations-pending', [App\Http\Controllers\StockOperations\OperationController::class, 'pending'])->name('stock-operations.pending');
        Route::post('/stock-operations-pending/{id}/verify', [App\Http\Controllers\StockOperations\OperationController::class, 'verifyMovement'])->name('stock-operations.pending.verify');
        Route::post('/stock-operations-pending/{id}/reject', [App\Http\Controllers\StockOperations\OperationController::class, 'rejectMovement'])->name('stock-operations.pending.reject');
        Route::post('/stock-operations-pending/{id}/confirm', [App\Http\Controllers\StockOperations\OperationController::class, 'confirmReceipt'])->name('stock-operations.pending.confirm');
        Route::post('/stock-operations/{id}/cancel', [App\Http\Controllers\StockOperations\OperationController::class, 'cancel'])->name('stock-operations.cancel');
        Route::post('/stock-operations/{id}/reject', [App\Http\Controllers\StockOperations\OperationController::class, 'reject'])->name('stock-operations.reject');

        // Notifications métier du portail (cloche, badge, page dédiée)
        Route::get('/notifications', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/feed', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'feed'])->name('notifications.feed');
        Route::get('/notifications/{id}/open', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'open'])->name('notifications.open');
        Route::post('/notifications/{id}/mark-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAsRead'])->name('notifications.mark-read');
        Route::post('/notifications/mark-all-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

        // Affectations inspecteurs ↔ magasins (périmètre de contrôle)
        Route::get('/inspecteur-affectations', [App\Http\Controllers\StockOperations\InspectorAssignmentController::class, 'index'])->name('inspector-assignments.index');
        Route::post('/inspecteur-affectations', [App\Http\Controllers\StockOperations\InspectorAssignmentController::class, 'store'])->name('inspector-assignments.store');
        Route::delete('/inspecteur-affectations/{assignment}', [App\Http\Controllers\StockOperations\InspectorAssignmentController::class, 'revoke'])->name('inspector-assignments.revoke');
        Route::get('/personnel-stock', [App\Http\Controllers\StockOperations\StockStaffController::class, 'index'])->name('stock-staff.index');
        Route::post('/personnel-stock', [App\Http\Controllers\StockOperations\StockStaffController::class, 'store'])->name('stock-staff.store');
        Route::put('/personnel-stock/{id}', [App\Http\Controllers\StockOperations\StockStaffController::class, 'update'])->name('stock-staff.update');
        Route::post('/personnel-stock/{id}/toggle', [App\Http\Controllers\StockOperations\StockStaffController::class, 'toggle'])->name('stock-staff.toggle');

        // Rapports et statistiques stocks (PDF + XLSX + historique)
        Route::get('/stock-reports', [App\Http\Controllers\Reports\StockReportController::class, 'index'])->name('stock-reports.index');
        Route::post('/stock-reports/generate', [App\Http\Controllers\Reports\StockReportController::class, 'generate'])->name('stock-reports.generate');
        Route::get('/stock-reports/{export}/download', [App\Http\Controllers\Reports\StockReportController::class, 'download'])->name('stock-reports.download');
        // Ancienne page « Stocks » fusionnée dans « Situation des stocks » (stats naïves basées sur les mouvements,
        // fonctionnalité redondante) — redirection conservée pour compatibilité des liens existants.
        Route::get('/stocks', fn () => redirect()->route('dg.situation-stocks.index'))->name('stocks.index');
        Route::get('/stocks/{id}', [App\Http\Controllers\DG\StockController::class, 'show'])->name('stocks.show');

        // Consultation du personnel (lecture seule)
        Route::get('/personnel', [App\Http\Controllers\DG\PersonnelController::class, 'index'])->name('personnel.index');
        Route::get('/personnel/{id}', [App\Http\Controllers\DG\PersonnelController::class, 'show'])->name('personnel.show');

        // Consultation des utilisateurs (lecture seule)
        Route::get('/users', [App\Http\Controllers\DG\UsersController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [App\Http\Controllers\DG\UsersController::class, 'show'])->name('users.show');

        // Rapports (lecture seule)
        Route::get('/reports', [App\Http\Controllers\DG\ReportsController::class, 'index'])->name('reports.index');
        Route::get('/reports/generate', [App\Http\Controllers\DG\ReportsController::class, 'generate'])->name('reports.generate');
        Route::get('/reports/export', [App\Http\Controllers\DG\ReportsController::class, 'export'])->name('reports.export');
        Route::get('/reports/{filename}', [App\Http\Controllers\DG\ReportsController::class, 'show'])->name('reports.show');

        // Carte interactive
        Route::get('/map', [App\Http\Controllers\DG\MapController::class, 'index'])->name('map');
        Route::get('/map/data', [App\Http\Controllers\DG\MapController::class, 'getData'])->name('map.data');

        // SIM (prix nationaux, évolution, alertes, comparaison régions)
        Route::get('/sim', [App\Http\Controllers\DG\SimController::class, 'index'])->name('sim.index');

        // SIM — Suivi collecteurs terrain temps réel (lecture seule)
        Route::prefix('sim-suivi')->name('sim-suivi.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Supervisor\SupervisorDashboardController::class, 'index'])->name('index');
            Route::get('/temps-reel', fn() => view('supervisor.live-tracking'))->name('live');
            Route::get('/collecteurs/{id}', [\App\Http\Controllers\Supervisor\SupervisorDashboardController::class, 'collectorDetails'])->name('collector');
            Route::get('/collectes', [\App\Http\Controllers\Supervisor\SupervisorDashboardController::class, 'collections'])->name('collectes');
        });

        // Donations (lecture seule)
        Route::get('/donations', [App\Http\Controllers\DG\DonationController::class, 'index'])->name('donations.index');
        Route::get('/donations/export', [App\Http\Controllers\DG\DonationController::class, 'export'])->name('donations.export');
        Route::get('/donations/{id}', [App\Http\Controllers\DG\DonationController::class, 'show'])->name('donations.show');

        // Profil DG
        // Routes à implémenter si nécessaire
    });
});

Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/password/reset/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/password/reset', [PasswordResetController::class, 'reset'])->name('password.update');

// Routes de test (uniquement en environnement local)
if (app()->environment('local', 'testing', 'development')) {
    Route::get('/test', [\App\Http\Controllers\Public\TestController::class, 'test'])->name('test');
    Route::get('/test-form', [\App\Http\Controllers\Public\TestController::class, 'testForm'])->name('test.form');
    Route::post('/test-submit', [\App\Http\Controllers\Public\TestController::class, 'testSubmit'])->name('test.submit');
}

// Public Routes - Formulaire de demande - Routes déjà définies dans le groupe {locale} (lignes 164-166)
// Route::get('/demande', [DemandeController::class, 'create'])->name('demande.create');
// Route::post('/demande', [DemandeController::class, 'store'])->name('demande.store');
// Route::get('/demande-succes', [DemandeController::class, 'success'])->name('demande.success');

// Route pour rafraîchir le token CSRF
Route::get('/csrf-token', [\App\Http\Controllers\CsrfController::class, 'getToken'])->name('csrf.token');

// Alias pour la compatibilité avec les anciens liens
Route::redirect('/demande-static', '/demande', 301);
// Route home déjà définie dans le groupe {locale} (ligne 95)
// Route::get('/', [HomeController::class, 'index'])->name('home');
// Route about déjà définie dans le groupe {locale} (ligne 98)
// Route::get('/a-propos', [AboutController::class, 'index'])->name('about');
// Route::get('/institution', [InstitutionController::class, 'index'])->name('institution');
// Routes rapports déjà définies dans le groupe {locale} (lignes 103-105)
// Route::get('/rapports', [ReportsController::class, 'index'])->name('reports');
// Route::get('/rapports/{id}/telecharger', [ReportsController::class, 'download'])->name('reports.download');


// Action Routes - Routes déjà définies dans le groupe {locale} (lignes 112-113)
// Route::get('/effectuer-une-action', [ActionController::class, 'index'])->name('action');
// Route::post('/effectuer-une-action', [ActionController::class, 'submit'])->name('request.submit');

// Track Routes - Routes déjà définies dans le groupe {locale} (lignes 116-118)
// Route::get('/suivre-ma-demande', [TrackController::class, 'index'])->name('track');
// Route::post('/suivre-ma-demande', [TrackController::class, 'track'])->name('track.request');
// Route::get('/suivre-ma-demande/{code}/pdf', [TrackController::class, 'download'])->name('track.download');

// Gallery Routes - Routes déjà définies dans le groupe {locale} (lignes 121-122)
// Route::get('/missions-en-images', [GalleryController::class, 'index'])->name('gallery');
// Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');

// Public Map - Route déjà définie dans le groupe {locale} (ligne 125)
// Route::get('/carte-interactive', [HomeController::class, 'map'])->name('map');

// Public Partners - Route déjà définie dans le groupe {locale} (ligne 128)
// Route::get('/partenaires', [PartnersController::class, 'index'])->name('partners.index');


// Success page for request submission - Route déjà définie dans le groupe {locale} (ligne 147)
// Route::get('/demande-succes', [HomeController::class, 'requestSuccess'])->name('request.success');

// SIM Reports Routes - Routes déjà définies dans le groupe {locale} (lignes 151-160)
// Ajout d'un throttling léger pour éviter les abus (90 req/min par IP)
// Route::middleware('throttle:90,1')->group(function () {
//     Route::get('/sim', [\App\Http\Controllers\Public\SimController::class, 'index'])->name('sim.index');
//     Route::get('/sim/dashboard', [\App\Http\Controllers\Public\SimController::class, 'dashboard'])->name('sim.dashboard');
//     Route::get('/sim/prices', [\App\Http\Controllers\Public\SimController::class, 'prices'])->name('sim.prices');
//     Route::get('/sim/supply', [\App\Http\Controllers\Public\SimController::class, 'supply'])->name('sim.supply');
//     Route::get('/sim/regional', [\App\Http\Controllers\Public\SimController::class, 'regional'])->name('sim.regional');
//     Route::get('/sim/distributions', [\App\Http\Controllers\Public\SimController::class, 'distributions'])->name('sim.distributions');
//     Route::get('/sim/magasins', [\App\Http\Controllers\Public\SimController::class, 'magasins'])->name('sim.magasins');
//     Route::get('/sim/operations', [\App\Http\Controllers\Public\SimController::class, 'operations'])->name('sim.operations');
//     Route::get('/sim/{simReport}/download', [\App\Http\Controllers\Public\SimController::class, 'download'])->name('sim.download');
//     Route::get('/sim/{simReport}', [\App\Http\Controllers\Public\SimController::class, 'show'])->name('sim.show');
// });

// Connexion dédiée chef cellule SIM (même traitement que la connexion admin)
Route::get('sim/login', function () {
    if (Illuminate\Support\Facades\Auth::guard('admin')->check()) {
        return redirect()->route('admin.sim.dashboard');
    }
    return view('auth.sim-login');
})->name('sim.login');

// Routes Admin
Route::prefix('admin')->name('admin.')->group(function () {
    // Authentification Admin
    Route::get('/login', [AdminLoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminLoginController::class, 'login'])->name('login.submit');
    Route::get('/login/google', [GoogleAuthController::class, 'redirect'])->name('login.google');
    Route::get('/login/google/callback', [GoogleAuthController::class, 'callback'])->name('login.google.callback');
    Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');

    // 2FA — Challenge (entre login et accès aux routes protégées)
    Route::get('/2fa/challenge', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showChallenge'])->name('2fa.challenge');
    Route::post('/2fa/verify', [\App\Http\Controllers\Auth\TwoFactorController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('2fa.verify');

    // Routes protégées Admin
    Route::middleware(['admin', 'enforce.2fa:admin'])->group(function () {
        // 2FA — Setup / désactivation (utilisateur déjà connecté)
        Route::get('/2fa/setup', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showSetup'])->name('2fa.setup');
        Route::post('/2fa/enable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'enable'])->name('2fa.enable');
        Route::get('/2fa/recovery-codes', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showRecoveryCodes'])->name('2fa.recovery');
        Route::post('/2fa/disable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'disable'])->name('2fa.disable');

        // Redirection de admin/ vers admin/dashboard
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        // Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard'); // Dupliquée - déjà définie ligne 342
        Route::get('/dashboard/realtime-stats', [AdminDashboardController::class, 'realtimeStats'])->name('dashboard.realtime-stats');
        Route::post('/dashboard/filter-map', [AdminDashboardController::class, 'filterMapData'])->name('dashboard.filter-map');
        Route::post('/dashboard/generate-report', [AdminDashboardController::class, 'generateReport'])->name('dashboard.generate-report');
        Route::get('/reports/download/{filename}', [AdminDashboardController::class, 'downloadReport'])->name('reports.download');

        // Gestion des demandes (sans création - les demandes viennent du public)
        Route::resource('demandes', DemandesController::class)->except(['create', 'store']);
        Route::get('/carte-demandes', [\App\Http\Controllers\Admin\CarteDemandesController::class, 'index'])->name('carte-demandes.index');
        Route::get('/carte-demandes/api', [\App\Http\Controllers\Admin\CarteDemandesController::class, 'getMapData'])->name('carte-demandes.api');
        Route::get('/demandes/{id}/pdf', [DemandesController::class, 'downloadPdf'])->name('demandes.pdf');
        Route::get('/demandes/{id}/lettre', [DemandesController::class, 'lettre'])->name('demandes.lettre');
        Route::get('/demandes/{id}/piece/{index}', [DemandesController::class, 'piece'])->name('demandes.piece');
        Route::get('/demandes/{id}/document/{type}', [DemandesController::class, 'document'])->name('demandes.document');
        Route::post('/demandes/export', [DemandesController::class, 'export'])->name('demandes.export');
        Route::post('/demandes/bulk-delete', [DemandesController::class, 'bulkDelete'])->name('demandes.bulk-delete');

        // Workflow avancé des demandes
        Route::post('/demandes/{id}/workflow', [DemandesController::class, 'advanceWorkflow'])->name('demandes.workflow');
        Route::post('/demandes/{id}/urgence', [DemandesController::class, 'toggleUrgency'])->middleware('workflow.role:admin,super_admin,assistant_dg')->name('demandes.urgence');
        Route::post('/demandes/{id}/signature', [DemandesController::class, 'uploadSignature'])->middleware('workflow.role:admin,super_admin,signataire,dg,directeur_general')->name('demandes.signature');
        Route::post('/demandes/{id}/scan', [DemandesController::class, 'uploadScan'])->middleware('workflow.role:admin,super_admin,scanneur,dg,directeur_general')->name('demandes.scan');
        Route::post('/demandes/{id}/dg-validate', [DemandesController::class, 'validateDg'])->middleware('workflow.role:admin,super_admin,dg')->name('demandes.dg-validate');
        Route::post('/demandes/{id}/duplicate', [DemandesController::class, 'markDuplicate'])->name('demandes.duplicate');
        Route::get('/demandes-duplicates', [DemandesController::class, 'duplicates'])->name('demandes.duplicates.index');
        Route::get('/demandes-dg-pending', [DemandesController::class, 'dgPending'])->middleware('workflow.role:admin,super_admin,dg')->name('demandes.dg-pending');
        Route::post('/demandes/bulk-workflow', [DemandesController::class, 'bulkWorkflow'])->name('demandes.bulk-workflow');
        Route::get('/dg-dashboard', [DemandesController::class, 'dgDashboard'])->name('demandes.dg-dashboard');
        Route::get('/workflow-history', [DemandesController::class, 'workflowHistory'])->name('demandes.workflow-history');

        // === GESTION DU COURRIER (bureau courrier : admin / assistant DG) ===
        Route::middleware('workflow.role:admin,super_admin,assistant_dg')->group(function () {
            Route::get('/courrier', [App\Http\Controllers\Admin\CourrierController::class, 'index'])->name('courrier.index');
            Route::get('/courrier/nouveau', [App\Http\Controllers\Admin\CourrierController::class, 'create'])->name('courrier.create');
            Route::post('/courrier', [App\Http\Controllers\Admin\CourrierController::class, 'store'])->name('courrier.store');
            Route::get('/courrier/{id}', [App\Http\Controllers\Admin\CourrierController::class, 'show'])->name('courrier.show');
            Route::post('/courrier/{id}/presenter-dg', [App\Http\Controllers\Admin\CourrierController::class, 'presenterDg'])->name('courrier.presenter-dg');
            Route::post('/courrier/{id}/classer', [App\Http\Controllers\Admin\CourrierController::class, 'classer'])->name('courrier.classer');
            Route::post('/courrier/{id}/echeance', [App\Http\Controllers\Admin\CourrierController::class, 'echeance'])->name('courrier.echeance');
            Route::get('/courrier/{id}/document', [App\Http\Controllers\Admin\CourrierController::class, 'document'])->name('courrier.document');
            Route::get('/courrier/{id}/fiche-pdf', [App\Http\Controllers\Admin\CourrierController::class, 'fichePdf'])->name('courrier.fiche-pdf');
        });

        // Distribution (ancien système : campagnes, bons-matière, doublons, exports)
        Route::prefix('distribution')->name('distribution.')->group(function () {
            Route::resource('campaigns', CampaignController::class);
            Route::resource('beneficiaires', BeneficiaireController::class);

            Route::resource('bon-matieres', BonMatiereController::class)->except(['create', 'store', 'edit', 'update']);
            Route::post('/bon-matieres/{bon_matiere}/cancel', [BonMatiereController::class, 'cancel'])->name('bon-matieres.cancel');

            Route::get('/tickets/scan', [TicketController::class, 'scan'])->name('tickets.scan');
            Route::post('/tickets/scan', [TicketController::class, 'processScan'])->name('tickets.scan.process');
            Route::post('/tickets/{ticket}/reissue', [TicketController::class, 'reissue'])->name('tickets.reissue');

            Route::resource('doublons', DoublonController::class)->only(['index', 'update']);

            Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
            Route::get('/exports/campaigns', [ExportController::class, 'campaignsCsv'])->name('exports.campaigns');
            Route::get('/exports/plannings', [ExportController::class, 'planningsCsv'])->name('exports.plannings');
            Route::get('/exports/beneficiaires', [ExportController::class, 'beneficiairesCsv'])->name('exports.beneficiaires');
            Route::get('/exports/bon-matieres', [ExportController::class, 'bonMatieresCsv'])->name('exports.bon-matieres');
            Route::get('/exports/tickets', [ExportController::class, 'ticketsCsv'])->name('exports.tickets');

            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        });

        // Gestion des entrepôts
        Route::resource('entrepots', EntrepotsController::class);
        Route::get('/entrepots/export', [EntrepotsController::class, 'export'])->name('entrepots.export');

        // Gestion des stocks
        Route::post('/stock/generate-reference', [\App\Http\Controllers\Admin\StockController::class, 'generateReference'])->name('stock.generate-reference');
        Route::resource('stock', \App\Http\Controllers\Admin\StockController::class);
        Route::get('/stock/{id}/receipt', [\App\Http\Controllers\Admin\StockController::class, 'downloadReceipt'])->name('stock.receipt');
        Route::post('/stock/export', [\App\Http\Controllers\Admin\StockController::class, 'export'])->name('stock.export');

        // Gestion des produits
        Route::resource('products', \App\Http\Controllers\Admin\ProductController::class);
        Route::get('/products-api', [\App\Http\Controllers\Admin\ProductController::class, 'getProducts'])->name('products.api');
        Route::post('/products/quick-create', [\App\Http\Controllers\Admin\ProductController::class, 'quickCreate'])->name('products.quick-create');


        // Gestion du personnel
        Route::resource('personnel', \App\Http\Controllers\Admin\PersonnelController::class);
        Route::post('/personnel/{id}/toggle-status', [\App\Http\Controllers\Admin\PersonnelController::class, 'toggleStatus'])->name('personnel.toggle-status');
        Route::post('/personnel/{id}/reset-password', [\App\Http\Controllers\Admin\PersonnelController::class, 'resetPassword'])->name('personnel.reset-password');
        Route::get('/personnel/export', [\App\Http\Controllers\Admin\PersonnelController::class, 'export'])->name('personnel.export');

        // Gestion du contenu
        Route::resource('content', \App\Http\Controllers\Admin\ContentController::class)->names([
            'index' => 'content.index',
            'create' => 'content.create',
            'store' => 'content.store',
            'show' => 'content.show',
            'edit' => 'content.edit',
            'update' => 'content.update',
            'destroy' => 'content.destroy',
        ]);
        Route::post('/content/{id}/toggle-status', [\App\Http\Controllers\Admin\ContentController::class, 'toggleStatus'])->name('content.toggle-status');

        // Gestion des actualités
        Route::resource('actualites', \App\Http\Controllers\Admin\ActualitesController::class);
        Route::get('actualites/{id}/download', [\App\Http\Controllers\Admin\ActualitesController::class, 'downloadDocument'])->name('actualites.download');
        Route::get('actualites/{id}/preview', [\App\Http\Controllers\Admin\ActualitesController::class, 'preview'])->name('actualites.preview');
        Route::post('actualites/upload-image', [\App\Http\Controllers\Admin\ActualitesController::class, 'uploadImage'])->name('actualites.upload-image');

        // Gestion de la galerie
        Route::resource('galerie', \App\Http\Controllers\Admin\GalerieController::class);
        Route::post('/galerie/{id}/toggle-status', [\App\Http\Controllers\Admin\GalerieController::class, 'toggleStatus'])->name('galerie.toggle-status');

        // QR Media Share - Partage de photos/vidéos par QR Code
        Route::resource('media-share', \App\Http\Controllers\Admin\MediaShareController::class);
        Route::post('/media-share/{id}/upload', [\App\Http\Controllers\Admin\MediaShareController::class, 'uploadMedia'])->name('media-share.upload');
        Route::delete('/media-share/{id}/files/{fileId}', [\App\Http\Controllers\Admin\MediaShareController::class, 'destroyMedia'])->name('media-share.files.destroy');
        Route::get('/media-share/{id}/qrcode', [\App\Http\Controllers\Admin\MediaShareController::class, 'downloadQr'])->name('media-share.qrcode');


        // Logs d'audit
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/{id}', [AuditController::class, 'show'])->name('audit.show');
        Route::post('/audit/export', [AuditController::class, 'export'])->name('audit.export');
        Route::post('/audit/clear', [AuditController::class, 'clearOldLogs'])->name('audit.clear');

        // Gestion des communications
        Route::get('/communications', [\App\Http\Controllers\Admin\CommunicationsController::class, 'index'])->name('communications.index');
        Route::get('/communications/realtime-stats', [\App\Http\Controllers\Admin\CommunicationsController::class, 'realtimeStats'])->name('communications.realtime-stats');

        // Gestion des utilisateurs
        Route::resource('users', UserController::class);

        // Gestion du contenu
        Route::resource('content', \App\Http\Controllers\Admin\ContentController::class);
        Route::post('/content/{id}/toggle-status', [\App\Http\Controllers\Admin\ContentController::class, 'toggleStatus'])->name('content.toggle-status');
        Route::get('/content-preview', [\App\Http\Controllers\Admin\ContentController::class, 'preview'])->name('content.preview');

        // Routes pour la gestion des statistiques de contenu (supprimées car non implémentées)
        // Route::get('/content/statistics', [\App\Http\Controllers\Admin\ContentController::class, 'statistics'])->name('content.statistics');
        // Route::post('/content/statistics/create', [\App\Http\Controllers\Admin\ContentController::class, 'createStatistic'])->name('content.statistics.create');
        // Route::post('/content/statistics/{id}/update', [\App\Http\Controllers\Admin\ContentController::class, 'updateStatistic'])->name('content.statistics.update');
        // Route::delete('/content/statistics/{id}/delete', [\App\Http\Controllers\Admin\ContentController::class, 'deleteStatistic'])->name('content.statistics.delete');

        // Routes pour les statistiques générales
        Route::get('/statistics', [\App\Http\Controllers\Admin\StatisticsController::class, 'index'])->name('statistics');
        Route::post('/statistics/export', [\App\Http\Controllers\Admin\StatisticsController::class, 'export'])->name('statistics.export');

        // Routes pour la gestion des chiffres clés
        Route::resource('chiffres-cles', \App\Http\Controllers\Admin\ChiffresClesController::class)->except(['create', 'show', 'destroy']);
        Route::post('/chiffres-cles/update-batch', [\App\Http\Controllers\Admin\ChiffresClesController::class, 'updateBatch'])->name('chiffres-cles.update-batch');
        Route::post('/chiffres-cles/{id}/toggle-status', [\App\Http\Controllers\Admin\ChiffresClesController::class, 'toggleStatus'])->name('chiffres-cles.toggle-status');
        Route::post('/chiffres-cles/reset', [\App\Http\Controllers\Admin\ChiffresClesController::class, 'reset'])->name('chiffres-cles.reset');
        Route::get('/chiffres-cles/api', [\App\Http\Controllers\Admin\ChiffresClesController::class, 'api'])->name('chiffres-cles.api');

        // Routes pour le nettoyage de la base de données
        Route::get('/database-cleanup', [\App\Http\Controllers\Admin\DatabaseCleanupController::class, 'index'])->name('database-cleanup');
        Route::post('/database-cleanup/cleanup', [\App\Http\Controllers\Admin\DatabaseCleanupController::class, 'cleanup'])->name('database-cleanup.cleanup');
        Route::get('/database-cleanup/check-connection', [\App\Http\Controllers\Admin\DatabaseCleanupController::class, 'checkConnection'])->name('database-cleanup.check-connection');

        // Gestion des actualités
        Route::resource('news', \App\Http\Controllers\Admin\NewsController::class);
        Route::post('/news/{id}/toggle-status', [\App\Http\Controllers\Admin\NewsController::class, 'toggleStatus'])->name('news.toggle-status');
        Route::post('/news/{id}/toggle-featured', [\App\Http\Controllers\Admin\NewsController::class, 'toggleFeatured'])->name('news.toggle-featured');
        Route::get('/news-preview', [\App\Http\Controllers\Admin\NewsController::class, 'preview'])->name('news.preview');
        Route::delete('/news-comments/{id}', [\App\Http\Controllers\Admin\NewsCommentController::class, 'destroy'])->name('news.comments.destroy');
        Route::get('/news/{id}/comments', [\App\Http\Controllers\Admin\NewsCommentController::class, 'index'])->name('news.comments.index');

        // Gestion de la galerie
        Route::resource('gallery', \App\Http\Controllers\Admin\GalleryController::class);
        Route::post('/gallery/upload', [\App\Http\Controllers\Admin\GalleryController::class, 'upload'])->name('gallery.upload');
        Route::post('/gallery/album', [\App\Http\Controllers\Admin\GalleryController::class, 'createAlbum'])->name('gallery.album');
        Route::get('/gallery/{id}/download', [\App\Http\Controllers\Admin\GalleryController::class, 'download'])->name('gallery.download');
        Route::post('/gallery/move', [\App\Http\Controllers\Admin\GalleryController::class, 'move'])->name('gallery.move');
        Route::post('/gallery/optimize', [\App\Http\Controllers\Admin\GalleryController::class, 'optimize'])->name('gallery.optimize');

        // Communication
        Route::resource('communication', \App\Http\Controllers\Admin\CommunicationController::class);
        Route::post('/communication/send-message', [\App\Http\Controllers\Admin\CommunicationController::class, 'sendMessage'])->name('communication.send-message');
        Route::post('/communication/create-channel', [\App\Http\Controllers\Admin\CommunicationController::class, 'createChannel'])->name('communication.create-channel');
        Route::post('/communication/create-template', [\App\Http\Controllers\Admin\CommunicationController::class, 'createTemplate'])->name('communication.create-template');
        Route::post('/communication/send-broadcast', [\App\Http\Controllers\Admin\CommunicationController::class, 'sendBroadcast'])->name('communication.send-broadcast');
        Route::get('/communication/stats', [\App\Http\Controllers\Admin\CommunicationController::class, 'getStats'])->name('communication.stats');
        Route::get('/communication/analytics', [\App\Http\Controllers\Admin\CommunicationController::class, 'getAnalytics'])->name('communication.analytics');

        // Messages (lecture seule - pas de création depuis l'admin)
        Route::get('/messages', [\App\Http\Controllers\Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('/messages/{id}', [\App\Http\Controllers\Admin\MessageController::class, 'show'])->name('messages.show');
        Route::delete('/messages/{id}', [\App\Http\Controllers\Admin\MessageController::class, 'destroy'])->name('messages.destroy');
        Route::post('/messages/{id}/mark-read', [\App\Http\Controllers\Admin\MessageController::class, 'markAsRead'])->name('messages.mark-read');
        Route::post('/messages/mark-all-read', [\App\Http\Controllers\Admin\MessageController::class, 'markAllAsRead'])->name('messages.mark-all-read');
        Route::post('/messages/{id}/reply', [\App\Http\Controllers\Admin\MessageController::class, 'reply'])->name('messages.reply');

        // Newsletter (lecture seule - pas de création depuis l'admin)
        Route::get('/newsletter', [\App\Http\Controllers\Admin\NewsletterController::class, 'index'])->name('newsletter.index');
        Route::get('/newsletter/export', [\App\Http\Controllers\Admin\NewsletterController::class, 'exportSubscribers'])->name('newsletter.export');
        Route::get('/newsletter/stats', [\App\Http\Controllers\Admin\NewsletterController::class, 'getStats'])->name('newsletter.stats');
        Route::get('/newsletter/analytics', [\App\Http\Controllers\Admin\NewsletterController::class, 'getAnalytics'])->name('newsletter.analytics');

        // Rapports SIM
        // Route::resource('sim-reports', \App\Http\Controllers\Admin\SimReportsController::class); // CONFLIT - remplacé par routes manuelles ci-dessous
        Route::get('/sim-reports', [\App\Http\Controllers\Admin\SimReportsController::class, 'index'])->name('sim-reports.index');
        Route::get('/sim-reports/create', [\App\Http\Controllers\Admin\SimReportsController::class, 'create'])->name('sim-reports.create');
        Route::post('/sim-reports', [\App\Http\Controllers\Admin\SimReportsController::class, 'store'])->name('sim-reports.store');
        Route::get('/sim-reports/{id}', [\App\Http\Controllers\Admin\SimReportsController::class, 'show'])->name('sim-reports.show');
        Route::get('/sim-reports/{id}/edit', [\App\Http\Controllers\Admin\SimReportsController::class, 'edit'])->name('sim-reports.edit');
        Route::put('/sim-reports/{id}', [\App\Http\Controllers\Admin\SimReportsController::class, 'update'])->name('sim-reports.update');
        Route::delete('/sim-reports/{id}', [\App\Http\Controllers\Admin\SimReportsController::class, 'destroy'])->name('sim-reports.destroy');
        Route::post('/sim-reports/upload', [\App\Http\Controllers\Admin\SimReportsController::class, 'uploadDocument'])->name('sim-reports.upload');
        Route::post('/sim-reports/generate', [\App\Http\Controllers\Admin\SimReportsController::class, 'generateReport'])->name('sim-reports.generate');
        Route::get('/sim-reports/{id}/download', [\App\Http\Controllers\Admin\SimReportsController::class, 'download'])->name('sim-reports.download');
        Route::post('/sim-reports/{id}/schedule', [\App\Http\Controllers\Admin\SimReportsController::class, 'schedule'])->name('sim-reports.schedule');
        Route::get('/sim-reports/{id}/status', [\App\Http\Controllers\Admin\SimReportsController::class, 'getStatus'])->name('sim-reports.status');
        Route::get('/sim-reports/export-all', [\App\Http\Controllers\Admin\SimReportsController::class, 'exportAll'])->name('sim-reports.export-all');
        Route::get('/sim-reports/stats', [\App\Http\Controllers\Admin\SimReportsController::class, 'getStats'])->name('sim-reports.stats');

        // Gestion des témoignages
        Route::prefix('testimonials')->name('testimonials.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AdminTestimonialController::class, 'index'])->name('index');
            Route::get('/{id}', [\App\Http\Controllers\Admin\AdminTestimonialController::class, 'show'])->name('show');
            Route::post('/{id}/approve', [\App\Http\Controllers\Admin\AdminTestimonialController::class, 'approve'])->name('approve');
            Route::post('/{id}/reject', [\App\Http\Controllers\Admin\AdminTestimonialController::class, 'reject'])->name('reject');
            Route::post('/{id}/toggle-featured', [\App\Http\Controllers\Admin\AdminTestimonialController::class, 'toggleFeatured'])->name('toggle-featured');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\AdminTestimonialController::class, 'destroy'])->name('destroy');
        });

        // Gestion opérationnelle du SIM
        Route::prefix('sim')->name('sim.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\SimPortalController::class, 'dashboard'])->name('dashboard');
            Route::get('/carte', [\App\Http\Controllers\Admin\SimPortalController::class, 'map'])->name('map');
            Route::get('/api-rest', [\App\Http\Controllers\Admin\SimPortalController::class, 'apiDocs'])->name('api');
            Route::get('/parametrage', [\App\Http\Controllers\Admin\SimPortalController::class, 'settings'])->name('settings');

            Route::get('/affectations', [\App\Http\Controllers\Admin\SimPortalController::class, 'affectations'])->name('affectations');
            Route::post('/affectations/{collector}', [\App\Http\Controllers\Admin\SimPortalController::class, 'saveAffectations'])->name('affectations.save');
            Route::post('/collectors/{collector}/toggle', [\App\Http\Controllers\Admin\SimPortalController::class, 'toggleCollector'])->name('collectors.toggle');
            Route::post('/collectors/{collector}/reset-password', [\App\Http\Controllers\Admin\SimPortalController::class, 'resetCollectorPassword'])->name('collectors.reset-password');

            Route::get('/comptes', [\App\Http\Controllers\Admin\SimPortalController::class, 'accounts'])->name('accounts');
            Route::post('/comptes', [\App\Http\Controllers\Admin\SimPortalController::class, 'storeAccount'])->name('accounts.store');
            Route::put('/comptes/{user}', [\App\Http\Controllers\Admin\SimPortalController::class, 'updateAccount'])->name('accounts.update');
            Route::post('/comptes/{user}/toggle', [\App\Http\Controllers\Admin\SimPortalController::class, 'toggleAccount'])->name('accounts.toggle');
            Route::post('/comptes/{user}/reset-password', [\App\Http\Controllers\Admin\SimPortalController::class, 'resetAccountPassword'])->name('accounts.reset-password');

            Route::prefix('fiches')->name('fiches.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\SimFicheController::class, 'index'])->name('index');
                Route::get('/releves', [\App\Http\Controllers\Admin\SimFicheController::class, 'releves'])->name('releves');
                Route::get('/nouvelle', [\App\Http\Controllers\Admin\SimFicheController::class, 'create'])->name('create');
                Route::post('/', [\App\Http\Controllers\Admin\SimFicheController::class, 'store'])->name('store');
                Route::get('/exports', [\App\Http\Controllers\Admin\SimFicheController::class, 'exports'])->name('exports');
                Route::get('/export/{format}', [\App\Http\Controllers\Admin\SimFicheController::class, 'export'])->name('export');
                Route::get('/{fiche}', [\App\Http\Controllers\Admin\SimFicheController::class, 'show'])->whereNumber('fiche')->name('show');
                Route::get('/{fiche}/modifier', [\App\Http\Controllers\Admin\SimFicheController::class, 'edit'])->whereNumber('fiche')->name('edit');
                Route::put('/{fiche}', [\App\Http\Controllers\Admin\SimFicheController::class, 'update'])->whereNumber('fiche')->name('update');
                Route::delete('/{fiche}', [\App\Http\Controllers\Admin\SimFicheController::class, 'destroy'])->whereNumber('fiche')->name('destroy');
                Route::post('/{fiche}/statut', [\App\Http\Controllers\Admin\SimFicheController::class, 'status'])->whereNumber('fiche')->name('status');
            });

            // Gestion des collecteurs (création identifiants APK)
            Route::get('/collectors', [\App\Http\Controllers\Admin\SimCollectorsController::class, 'index'])->name('collectors');
            Route::post('/collectors', [\App\Http\Controllers\Admin\SimCollectorsController::class, 'store'])->name('collectors.store');
            Route::put('/collectors/{id}', [\App\Http\Controllers\Admin\SimCollectorsController::class, 'update'])->name('collectors.update');
            Route::delete('/collectors/{id}', [\App\Http\Controllers\Admin\SimCollectorsController::class, 'destroy'])->name('collectors.destroy');
            Route::get('/live', [\App\Http\Controllers\Admin\SimManagementController::class, 'live'])->name('live');
            Route::get('/collectors/tracking', [\App\Http\Controllers\Admin\SimManagementController::class, 'collectorTracking'])->name('collectors.tracking');

            Route::get('/regions', [\App\Http\Controllers\Admin\SimManagementController::class, 'regions'])->name('regions');
            Route::post('/regions', [\App\Http\Controllers\Admin\SimManagementController::class, 'storeRegion'])->name('regions.store');
            Route::get('/regions/{simRegion}/edit', [\App\Http\Controllers\Admin\SimManagementController::class, 'editRegion'])->name('regions.edit');
            Route::put('/regions/{simRegion}', [\App\Http\Controllers\Admin\SimManagementController::class, 'updateRegion'])->name('regions.update');
            Route::delete('/regions/{simRegion}', [\App\Http\Controllers\Admin\SimManagementController::class, 'destroyRegion'])->name('regions.destroy');

            Route::get('/departments', [\App\Http\Controllers\Admin\SimManagementController::class, 'departments'])->name('departments');
            Route::post('/departments', [\App\Http\Controllers\Admin\SimManagementController::class, 'storeDepartment'])->name('departments.store');
            Route::get('/departments/{simDepartment}/edit', [\App\Http\Controllers\Admin\SimManagementController::class, 'editDepartment'])->name('departments.edit');
            Route::put('/departments/{simDepartment}', [\App\Http\Controllers\Admin\SimManagementController::class, 'updateDepartment'])->name('departments.update');
            Route::delete('/departments/{simDepartment}', [\App\Http\Controllers\Admin\SimManagementController::class, 'destroyDepartment'])->name('departments.destroy');

            Route::get('/assignments', [\App\Http\Controllers\Admin\SimManagementController::class, 'assignments'])->name('assignments');
            Route::post('/assignments', [\App\Http\Controllers\Admin\SimManagementController::class, 'storeAssignment'])->name('assignments.store');
            Route::put('/assignments/{simCollectorAssignment}', [\App\Http\Controllers\Admin\SimManagementController::class, 'updateAssignment'])->name('assignments.update');
            Route::delete('/assignments/{simCollectorAssignment}', [\App\Http\Controllers\Admin\SimManagementController::class, 'destroyAssignment'])->name('assignments.destroy');

            Route::get('/markets', [\App\Http\Controllers\Admin\SimManagementController::class, 'markets'])->name('markets');
            Route::post('/markets', [\App\Http\Controllers\Admin\SimManagementController::class, 'storeMarket'])->name('markets.store');
            Route::get('/markets/{simMarket}/edit', [\App\Http\Controllers\Admin\SimManagementController::class, 'editMarket'])->name('markets.edit');
            Route::put('/markets/{simMarket}', [\App\Http\Controllers\Admin\SimManagementController::class, 'updateMarket'])->name('markets.update');
            Route::delete('/markets/{simMarket}', [\App\Http\Controllers\Admin\SimManagementController::class, 'destroyMarket'])->name('markets.destroy');

            Route::get('/markets-geolocation', [\App\Http\Controllers\Admin\SimManagementController::class, 'geoMarkets'])->name('markets.geo');
            Route::post('/markets-geolocation/{simMarket}', [\App\Http\Controllers\Admin\SimManagementController::class, 'updateGeoMarket'])->name('markets.geo.update');

            Route::get('/categories', [\App\Http\Controllers\Admin\SimManagementController::class, 'categories'])->name('categories');
            Route::post('/categories', [\App\Http\Controllers\Admin\SimManagementController::class, 'storeCategory'])->name('categories.store');
            Route::get('/categories/{simProductCategory}/edit', [\App\Http\Controllers\Admin\SimManagementController::class, 'editCategory'])->name('categories.edit');
            Route::put('/categories/{simProductCategory}', [\App\Http\Controllers\Admin\SimManagementController::class, 'updateCategory'])->name('categories.update');
            Route::delete('/categories/{simProductCategory}', [\App\Http\Controllers\Admin\SimManagementController::class, 'destroyCategory'])->name('categories.destroy');

            Route::get('/products', [\App\Http\Controllers\Admin\SimManagementController::class, 'products'])->name('products');
            Route::post('/products', [\App\Http\Controllers\Admin\SimManagementController::class, 'storeProduct'])->name('products.store');
            Route::get('/products/{simProduct}/edit', [\App\Http\Controllers\Admin\SimManagementController::class, 'editProduct'])->name('products.edit');
            Route::put('/products/{simProduct}', [\App\Http\Controllers\Admin\SimManagementController::class, 'updateProduct'])->name('products.update');
            Route::delete('/products/{simProduct}', [\App\Http\Controllers\Admin\SimManagementController::class, 'destroyProduct'])->name('products.destroy');

            Route::get('/collections', [\App\Http\Controllers\Admin\SimManagementController::class, 'collections'])->name('collections');
            Route::get('/collections/{simCollection}', [\App\Http\Controllers\Admin\SimManagementController::class, 'showCollection'])->name('collections.show');
            Route::post('/collections/{simCollection}/validate', [\App\Http\Controllers\Admin\SimManagementController::class, 'validateCollection'])->name('collections.validate');
            Route::post('/collections/{simCollection}/reject', [\App\Http\Controllers\Admin\SimManagementController::class, 'rejectCollection'])->name('collections.reject');
            Route::post('/collections/{simCollection}/publish', [\App\Http\Controllers\Admin\SimManagementController::class, 'publishCollection'])->name('collections.publish');

            Route::get('/access-requests', [\App\Http\Controllers\Admin\SimManagementController::class, 'accessRequests'])->name('access-requests');
            Route::get('/access-requests/{simDataAccessRequest}', [\App\Http\Controllers\Admin\SimManagementController::class, 'showAccessRequest'])->name('access-requests.show');
            Route::post('/access-requests/{simDataAccessRequest}/decision', [\App\Http\Controllers\Admin\SimManagementController::class, 'decideAccessRequest'])->name('access-requests.decision');
        });

        // Routes API pour les notifications (pour le dropdown et AJAX)
        Route::get('/api/notifications', [\App\Http\Controllers\Admin\NotificationsController::class, 'getNotifications'])->name('notifications.api');
        Route::get('/api/notifications/count', [\App\Http\Controllers\Admin\NotificationsController::class, 'getUnreadCount'])->name('notifications.count');
        Route::post('/api/notifications/{id}/mark-read', [\App\Http\Controllers\Admin\NotificationsController::class, 'markAsRead'])->name('notifications.api.mark-read');
        Route::post('/api/notifications/{id}/mark-unread', [\App\Http\Controllers\Admin\NotificationsController::class, 'markAsUnread'])->name('notifications.api.mark-unread');
        Route::post('/api/notifications/mark-all-read', [\App\Http\Controllers\Admin\NotificationsController::class, 'markAllAsRead'])->name('notifications.api.mark-all-read');
        Route::delete('/api/notifications/{id}', [\App\Http\Controllers\Admin\NotificationsController::class, 'destroy'])->name('notifications.api.destroy');

        // Audit & Sécurité
        Route::get('/audit', [\App\Http\Controllers\Admin\AuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/logs', [\App\Http\Controllers\Admin\AuditController::class, 'getLogs'])->name('audit.logs');
        Route::get('/admin/audit/logs', function() { return view('admin.audit.logs'); })->name('admin.audit.logs');
        Route::post('/admin/audit/logs', [\App\Http\Controllers\Admin\AuditController::class, 'getLogs'])->name('admin.audit.logs.data');
        Route::get('/admin/audit/logs/{id}', [\App\Http\Controllers\Admin\AuditController::class, 'showLog'])->name('admin.audit.logs.show');
        Route::get('/audit/sessions', [\App\Http\Controllers\Admin\AuditController::class, 'getSessions'])->name('audit.sessions');
        Route::post('/audit/sessions/{id}/terminate', [\App\Http\Controllers\Admin\AuditController::class, 'terminateSession'])->name('audit.terminate-session');
        Route::post('/audit/sessions/terminate-all', [\App\Http\Controllers\Admin\AuditController::class, 'terminateAllSessions'])->name('audit.terminate-all-sessions');
        Route::post('/audit/security-report', [\App\Http\Controllers\Admin\AuditController::class, 'generateSecurityReport'])->name('audit.security-report');
        Route::post('/audit/clear-logs', [\App\Http\Controllers\Admin\AuditController::class, 'clearOldLogs'])->name('audit.clear-logs');
        Route::get('/audit/stats', [\App\Http\Controllers\Admin\AuditController::class, 'getStats'])->name('audit.stats');
        Route::get('/audit/chart-data', [\App\Http\Controllers\Admin\AuditController::class, 'getChartData'])->name('audit.chart-data');


        // Profil Utilisateur
        Route::get('/profile', [AdminDashboardController::class, 'profile'])->name('profile');
        Route::post('/profile/update', [AdminDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::get('/users/export', [UserController::class, 'export'])->name('users.export');

        // Communication
        Route::resource('communication', CommunicationController::class);

        // Stocks
        Route::get('/stocks', [\App\Http\Controllers\Admin\StockController::class, 'index'])->name('stocks.index');
        Route::get('/stocks/create', [\App\Http\Controllers\Admin\StockController::class, 'create'])->name('stocks.create');
        Route::post('/stocks', [\App\Http\Controllers\Admin\StockController::class, 'store'])->name('stocks.store');
        Route::get('/stocks/{stock}', [\App\Http\Controllers\Admin\StockController::class, 'show'])->name('stocks.show');
        Route::get('/stocks/{stock}/edit', [\App\Http\Controllers\Admin\StockController::class, 'edit'])->name('stocks.edit');
        Route::put('/stocks/{stock}', [\App\Http\Controllers\Admin\StockController::class, 'update'])->name('stocks.update');
        Route::delete('/stocks/{stock}', [\App\Http\Controllers\Admin\StockController::class, 'destroy'])->name('stocks.destroy');

        // Warehouses
        Route::get('/warehouses', [\App\Http\Controllers\Admin\WarehouseController::class, 'index'])->name('warehouses.index');
        Route::get('/warehouses/create', [\App\Http\Controllers\Admin\WarehouseController::class, 'create'])->name('warehouses.create');
        Route::post('/warehouses', [\App\Http\Controllers\Admin\WarehouseController::class, 'store'])->name('warehouses.store');
        Route::get('/warehouses/{warehouse}', [\App\Http\Controllers\Admin\WarehouseController::class, 'show'])->name('warehouses.show');
        Route::get('/warehouses/{warehouse}/edit', [\App\Http\Controllers\Admin\WarehouseController::class, 'edit'])->name('warehouses.edit');
        Route::put('/warehouses/{warehouse}', [\App\Http\Controllers\Admin\WarehouseController::class, 'update'])->name('warehouses.update');
        Route::delete('/warehouses/{warehouse}', [\App\Http\Controllers\Admin\WarehouseController::class, 'destroy'])->name('warehouses.destroy');

        // Affectations inspecteurs ↔ magasins (périmètre de contrôle)
        Route::get('/inspecteur-affectations', [\App\Http\Controllers\StockOperations\InspectorAssignmentController::class, 'index'])->name('inspector-assignments.index');
        Route::post('/inspecteur-affectations', [\App\Http\Controllers\StockOperations\InspectorAssignmentController::class, 'store'])->name('inspector-assignments.store');
        Route::delete('/inspecteur-affectations/{assignment}', [\App\Http\Controllers\StockOperations\InspectorAssignmentController::class, 'revoke'])->name('inspector-assignments.revoke');
        Route::get('/personnel-stock', [\App\Http\Controllers\StockOperations\StockStaffController::class, 'index'])->name('stock-staff.index');
        Route::post('/personnel-stock', [\App\Http\Controllers\StockOperations\StockStaffController::class, 'store'])->name('stock-staff.store');
        Route::put('/personnel-stock/{id}', [\App\Http\Controllers\StockOperations\StockStaffController::class, 'update'])->name('stock-staff.update');
        Route::post('/personnel-stock/{id}/toggle', [\App\Http\Controllers\StockOperations\StockStaffController::class, 'toggle'])->name('stock-staff.toggle');

        // Messages
        // Routes messages déjà définies plus haut dans le groupe admin (lignes 454-459)
        // Route::resource('messages', MessagesController::class); // CONFLIT - routes définies manuellement avec {id}
        // Route::post('/messages/{message}/reply', [MessagesController::class, 'reply'])->name('messages.reply');
        // Route::post('/messages/{message}/mark-read', [MessagesController::class, 'markAsRead'])->name('messages.mark-read');

        // Newsletter
        Route::resource('newsletter', NewsletterController::class);
        Route::post('/newsletter/{newsletter}/send', [NewsletterController::class, 'send'])->name('newsletter.send');

        // Rapports SIM - Routes déjà définies plus haut dans le groupe admin (lignes 468-476)
        // Route::resource('sim-reports', SimReportsController::class); // CONFLIT - déjà remplacé par routes manuelles ligne 468
        // Route::post('/sim-reports/generate', [SimReportsController::class, 'generate'])->name('sim-reports.generate'); // DÉJÀ DÉFINI ligne 470
        // Route::get('/sim-reports/{report}/download', [SimReportsController::class, 'download'])->name('sim-reports.download'); // DÉJÀ DÉFINI ligne 471

        // Routes pour les notifications (centre de notifications)
        Route::get('notifications', [\App\Http\Controllers\Admin\NotificationsController::class, 'index'])->name('notifications.index');
        Route::get('notifications/{id}', [\App\Http\Controllers\Admin\NotificationsController::class, 'show'])->name('notifications.show');
        Route::post('notifications/{id}/mark-read', [\App\Http\Controllers\Admin\NotificationsController::class, 'markAsRead'])->name('notifications.mark-read');
        Route::post('notifications/{id}/mark-unread', [\App\Http\Controllers\Admin\NotificationsController::class, 'markAsUnread'])->name('notifications.mark-unread');
        Route::post('notifications/mark-all-read', [\App\Http\Controllers\Admin\NotificationsController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        Route::post('notifications', [\App\Http\Controllers\Admin\NotificationsController::class, 'store'])->name('notifications.store');
        Route::delete('notifications/{id}', [\App\Http\Controllers\Admin\NotificationsController::class, 'destroy'])->name('notifications.destroy');

        // Routes messages déjà définies plus haut dans le groupe admin (lignes 454-460)
        // Route::get('messages', [AdminMessageController::class, 'index'])->name('messages.index');
        // Route::get('messages/{id}', [AdminMessageController::class, 'show'])->name('messages.show');
        // Route::post('messages/mark-read', [AdminMessageController::class, 'markAsRead'])->name('messages.mark-read');
        // Route::post('messages/mark-all-read', [AdminMessageController::class, 'markAllAsRead'])->name('messages.mark-all-read');
        Route::post('messages/{id}/reply', [AdminMessageController::class, 'reply'])->name('messages.reply');
        Route::delete('messages/{id}', [AdminMessageController::class, 'destroy'])->name('messages.destroy');

        // Donations (lecture + export)
        Route::get('/donations', [\App\Http\Controllers\Admin\DonationController::class, 'index'])->name('donations.index');
        Route::get('/donations/{id}', [\App\Http\Controllers\Admin\DonationController::class, 'show'])->name('donations.show');
        Route::delete('/donations/{id}', [\App\Http\Controllers\Admin\DonationController::class, 'destroy'])->name('donations.destroy');
        Route::get('/donations/export', [\App\Http\Controllers\Admin\DonationController::class, 'export'])->name('donations.export');

        // FAQ (CRUD complet)
        Route::resource('faqs', \App\Http\Controllers\Admin\FaqController::class)->except(['show']);
        Route::post('/faqs/{id}/toggle-published', [\App\Http\Controllers\Admin\FaqController::class, 'togglePublished'])->name('faqs.toggle-published');

        // Projets (CRUD complet)
        Route::resource('projets', \App\Http\Controllers\Admin\ProjetController::class)->except(['show']);

        // Documents publics (CRUD complet)
        Route::resource('documents', \App\Http\Controllers\Admin\DocumentController::class)->except(['show']);
        Route::get('/documents/{id}/download', [\App\Http\Controllers\Admin\DocumentController::class, 'download'])->name('documents.download');

        // Partenaires techniques (CRUD complet)
        Route::resource('partenaires', \App\Http\Controllers\Admin\PartenaireController::class)->except(['show']);

        // (routes DRH Tabaski déplacées vers groupe drh-access ci-dessous)

        // SIM — Suivi collecteurs terrain (admin général)
        Route::prefix('sim')->name('sim.')->group(function () {
            Route::get('/suivi', [\App\Http\Controllers\Supervisor\SupervisorDashboardController::class, 'index'])->name('suivi');
            Route::get('/suivi-temps-reel', fn() => view('supervisor.live-tracking'))->name('suivi-live');
            Route::get('/collecteurs/{id}', [\App\Http\Controllers\Supervisor\SupervisorDashboardController::class, 'collectorDetails'])->name('collector');
            Route::get('/collectes', [\App\Http\Controllers\Supervisor\SupervisorDashboardController::class, 'collections'])->name('collectes');
        });

        // Distribution d'aide alimentaire
        Route::prefix('distribution')->name('distribution.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\DistributionController::class, 'dashboard'])->name('dashboard');
            Route::get('/events', [\App\Http\Controllers\Admin\DistributionController::class, 'eventsIndex'])->name('events.index');
            Route::get('/events/create', [\App\Http\Controllers\Admin\DistributionController::class, 'eventsCreate'])->name('events.create');
            Route::post('/events', [\App\Http\Controllers\Admin\DistributionController::class, 'eventsStore'])->name('events.store');
            Route::get('/events/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'eventsShow'])->name('events.show');
            Route::get('/events/{id}/edit', [\App\Http\Controllers\Admin\DistributionController::class, 'eventsEdit'])->name('events.edit');
            Route::put('/events/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'eventsUpdate'])->name('events.update');
            Route::post('/events/{id}/status', [\App\Http\Controllers\Admin\DistributionController::class, 'eventsUpdateStatus'])->name('events.status');
            Route::delete('/events/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'eventsDestroy'])->name('events.destroy');

            Route::get('/plannings', [\App\Http\Controllers\Admin\DistributionController::class, 'planningsIndex'])->name('plannings.index');
            Route::get('/plannings/create', [\App\Http\Controllers\Admin\DistributionController::class, 'planningsCreate'])->name('plannings.create');
            Route::post('/plannings', [\App\Http\Controllers\Admin\DistributionController::class, 'planningsStore'])->name('plannings.store');
            Route::get('/plannings/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'planningsShow'])->name('plannings.show');
            Route::get('/plannings/{id}/edit', [\App\Http\Controllers\Admin\DistributionController::class, 'planningsEdit'])->name('plannings.edit');
            Route::put('/plannings/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'planningsUpdate'])->name('plannings.update');
            Route::delete('/plannings/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'planningsDestroy'])->name('plannings.destroy');

            Route::get('/beneficiaries', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesIndex'])->name('beneficiaries.index');
            Route::get('/beneficiaries/create', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesCreate'])->name('beneficiaries.create');
            Route::post('/beneficiaries', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesStore'])->name('beneficiaries.store');
            Route::get('/beneficiaries/import', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesImport'])->name('beneficiaries.import');
            Route::post('/beneficiaries/import', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesImportStore'])->name('beneficiaries.import.store');
            Route::post('/beneficiaries/import/confirm', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesImportConfirm'])->name('beneficiaries.import.confirm');
            Route::get('/beneficiaries/import/template', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesImportTemplate'])->name('beneficiaries.import.template');
            Route::post('/plannings/{id}/activate', [\App\Http\Controllers\Admin\DistributionController::class, 'planningsActivate'])->name('plannings.activate');
            Route::get('/beneficiaries/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesShow'])->name('beneficiaries.show');
            Route::post('/beneficiaries/{id}/validate', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesValidate'])->name('beneficiaries.validate');
            Route::post('/beneficiaries/{id}/generate-ticket', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesGenerateTicket'])->name('beneficiaries.generate-ticket');
            Route::get('/beneficiaries/{id}/edit', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesEdit'])->name('beneficiaries.edit');
            Route::put('/beneficiaries/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesUpdate'])->name('beneficiaries.update');
            Route::delete('/beneficiaries/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'beneficiariesDestroy'])->name('beneficiaries.destroy');

            Route::get('/tickets', [\App\Http\Controllers\Admin\DistributionController::class, 'ticketsIndex'])->name('tickets.index');
            Route::get('/tickets/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'ticketsShow'])->name('tickets.show');
            Route::put('/tickets/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'ticketsUpdate'])->name('tickets.update');
            Route::delete('/tickets/{id}', [\App\Http\Controllers\Admin\DistributionController::class, 'ticketsDestroy'])->name('tickets.destroy');

            Route::get('/reports', [\App\Http\Controllers\Admin\DistributionController::class, 'reports'])->name('reports');
            Route::get('/reports/export', [\App\Http\Controllers\Admin\DistributionController::class, 'exportReport'])->name('reports.export');
            Route::get('/reports/print', [\App\Http\Controllers\Admin\DistributionController::class, 'printReport'])->name('reports.print');
            Route::get('/alerts', [\App\Http\Controllers\Admin\DistributionController::class, 'alerts'])->name('alerts');
        });

        // Déblocage administratif du rate-limiter de connexion CTC (POST, throttlé, journalisé)
        Route::post('/ctc-login/reset-rate-limit', [\App\Http\Controllers\Auth\CTCLoginController::class, 'resetRateLimitForUser'])
            ->middleware('throttle:20,1')
            ->name('ctc.reset-rate-limit');
    });
});

// Routes CTC - Conseil Technique de la Communication (publications, actualités, rapports, newsletter, galerie)
Route::prefix('ctc')->name('ctc.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Auth\CTCLoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\CTCLoginController::class, 'login'])->name('login.submit');
    Route::post('/logout', [\App\Http\Controllers\Auth\CTCLoginController::class, 'logout'])->name('logout');

    // 2FA Challenge (post-login CTC)
    Route::get('/2fa/challenge', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showChallenge'])->name('2fa.challenge');
    Route::post('/2fa/verify', [\App\Http\Controllers\Auth\TwoFactorController::class, 'verify'])
        ->middleware('throttle:10,1')->name('2fa.verify');

    Route::middleware(['ctc-admin', 'enforce.2fa:ctc'])->group(function () {
        Route::get('/2fa/setup', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showSetup'])->name('2fa.setup');
        Route::post('/2fa/enable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'enable'])->name('2fa.enable');
        Route::post('/2fa/disable', [\App\Http\Controllers\Auth\TwoFactorController::class, 'disable'])->name('2fa.disable');
        Route::get('/2fa/recovery-codes', [\App\Http\Controllers\Auth\TwoFactorController::class, 'showRecoveryCodes'])->name('2fa.recovery');
        Route::get('/', [\App\Http\Controllers\Admin\CommunicationsController::class, 'index'])->name('dashboard');
        Route::get('/communications', [\App\Http\Controllers\Admin\CommunicationsController::class, 'index'])->name('communications.index');
        Route::get('/communications/realtime-stats', [\App\Http\Controllers\Admin\CommunicationsController::class, 'realtimeStats'])->name('communications.realtime-stats');

        Route::resource('actualites', \App\Http\Controllers\Admin\ActualitesController::class);
        Route::get('actualites/{id}/download', [\App\Http\Controllers\Admin\ActualitesController::class, 'downloadDocument'])->name('actualites.download');
        Route::get('actualites/{id}/preview', [\App\Http\Controllers\Admin\ActualitesController::class, 'preview'])->name('actualites.preview');
        Route::post('actualites/upload-image', [\App\Http\Controllers\Admin\ActualitesController::class, 'uploadImage'])->name('actualites.upload-image');

        Route::resource('galerie', \App\Http\Controllers\Admin\GalerieController::class);
        Route::post('/galerie/{id}/toggle-status', [\App\Http\Controllers\Admin\GalerieController::class, 'toggleStatus'])->name('galerie.toggle-status');

        // QR Media Share - Partage de photos/vidéos par QR Code
        Route::resource('media-share', \App\Http\Controllers\Admin\MediaShareController::class);
        Route::post('/media-share/{id}/upload', [\App\Http\Controllers\Admin\MediaShareController::class, 'uploadMedia'])->name('media-share.upload');
        Route::delete('/media-share/{id}/files/{fileId}', [\App\Http\Controllers\Admin\MediaShareController::class, 'destroyMedia'])->name('media-share.files.destroy');
        Route::get('/media-share/{id}/qrcode', [\App\Http\Controllers\Admin\MediaShareController::class, 'downloadQr'])->name('media-share.qrcode');

        Route::get('/newsletter', [\App\Http\Controllers\Admin\NewsletterController::class, 'index'])->name('newsletter.index');
        Route::get('/newsletter/export', [\App\Http\Controllers\Admin\NewsletterController::class, 'exportSubscribers'])->name('newsletter.export');
        Route::get('/newsletter/stats', [\App\Http\Controllers\Admin\NewsletterController::class, 'getStats'])->name('newsletter.stats');
        Route::get('/newsletter/analytics', [\App\Http\Controllers\Admin\NewsletterController::class, 'getAnalytics'])->name('newsletter.analytics');

        Route::get('/sim-reports', [\App\Http\Controllers\Admin\SimReportsController::class, 'index'])->name('sim-reports.index');
        Route::get('/sim-reports/create', [\App\Http\Controllers\Admin\SimReportsController::class, 'create'])->name('sim-reports.create');
        Route::post('/sim-reports', [\App\Http\Controllers\Admin\SimReportsController::class, 'store'])->name('sim-reports.store');
        Route::get('/sim-reports/{id}', [\App\Http\Controllers\Admin\SimReportsController::class, 'show'])->name('sim-reports.show');
        Route::get('/sim-reports/{id}/edit', [\App\Http\Controllers\Admin\SimReportsController::class, 'edit'])->name('sim-reports.edit');
        Route::put('/sim-reports/{id}', [\App\Http\Controllers\Admin\SimReportsController::class, 'update'])->name('sim-reports.update');
        Route::delete('/sim-reports/{id}', [\App\Http\Controllers\Admin\SimReportsController::class, 'destroy'])->name('sim-reports.destroy');
        Route::post('/sim-reports/upload', [\App\Http\Controllers\Admin\SimReportsController::class, 'uploadDocument'])->name('sim-reports.upload');
        Route::post('/sim-reports/generate', [\App\Http\Controllers\Admin\SimReportsController::class, 'generateReport'])->name('sim-reports.generate');
        Route::get('/sim-reports/{id}/download', [\App\Http\Controllers\Admin\SimReportsController::class, 'download'])->name('sim-reports.download');
    });
});

// Routes publiques
Route::get('/about', [\App\Http\Controllers\Public\AboutController::class, 'index'])->name('public.about');
Route::get('/about/stats', [\App\Http\Controllers\Public\AboutController::class, 'getStats'])->name('public.about.stats');

// Routes publiques - Actualités
Route::get('/actualites', [\App\Http\Controllers\Public\ActualitesController::class, 'index'])->name('public.actualites');
Route::get('/actualites/{id}', [\App\Http\Controllers\Public\ActualitesController::class, 'show'])->name('public.actualites.show');
Route::get('/actualites/{id}/download', [\App\Http\Controllers\Public\ActualitesController::class, 'downloadDocument'])->name('public.actualites.download');
Route::get('/actualites/stats', [\App\Http\Controllers\Public\ActualitesController::class, 'getStats'])->name('public.actualites.stats');

// Routes publiques - Galerie
Route::get('/galerie', [\App\Http\Controllers\Public\GalerieController::class, 'index'])->name('public.galerie');
Route::get('/galerie/stats', [\App\Http\Controllers\Public\GalerieController::class, 'getStats'])->name('public.galerie.stats');

// Routes publiques - Album média partagé par QR Code
Route::get('/event/{slug}', [\App\Http\Controllers\Public\MediaAlbumController::class, 'show'])->name('public.media.album');
Route::get('/event/{slug}/file/{fileId}', [\App\Http\Controllers\Public\MediaAlbumController::class, 'downloadFile'])->name('public.media.download');
Route::get('/event/{slug}/zip/{kind}', [\App\Http\Controllers\Public\MediaAlbumController::class, 'downloadZip'])
    ->where('kind', 'images|videos')->name('public.media.zip');

// Routes publiques - Messages et Newsletter (routes de test supprimées)

// Route sim-reports utilisant le contrôleur
Route::get('/sim-reports', [\App\Http\Controllers\Public\SimReportsController::class, 'index'])->name('sim-reports.index');

// Routes publiques - Rapports SIM (version originale commentée)
// Route::get('/sim-reports', [\App\Http\Controllers\Public\SimReportsController::class, 'index'])->name('sim-reports.index');
Route::get('/sim-reports/{id}', [\App\Http\Controllers\Public\SimReportsController::class, 'show'])->name('sim-reports.show');
Route::get('/sim-reports/{id}/download', [\App\Http\Controllers\Public\SimReportsController::class, 'download'])->name('sim-reports.download');

// Helper: mappe les codes WMO d'Open-Meteo vers (description FR, icône style OpenWeather)
if (!function_exists('csar_wmo_map')) {
    function csar_wmo_map(int $code, int $isDay = 1): array {
        $suffix = $isDay ? 'd' : 'n';
        $map = [
            0  => ['Ciel dégagé', '01'],
            1  => ['Plutôt dégagé', '02'],
            2  => ['Partiellement nuageux', '03'],
            3  => ['Couvert', '04'],
            45 => ['Brouillard', '50'],
            48 => ['Brouillard givrant', '50'],
            51 => ['Bruine légère', '09'],
            53 => ['Bruine modérée', '09'],
            55 => ['Bruine dense', '09'],
            56 => ['Bruine verglaçante légère', '09'],
            57 => ['Bruine verglaçante dense', '09'],
            61 => ['Pluie faible', '10'],
            63 => ['Pluie modérée', '10'],
            65 => ['Pluie forte', '10'],
            66 => ['Pluie verglaçante légère', '13'],
            67 => ['Pluie verglaçante forte', '13'],
            71 => ['Neige faible', '13'],
            73 => ['Neige modérée', '13'],
            75 => ['Neige forte', '13'],
            77 => ['Grains de neige', '13'],
            80 => ['Averses faibles', '09'],
            81 => ['Averses modérées', '09'],
            82 => ['Averses violentes', '09'],
            85 => ['Averses de neige faibles', '13'],
            86 => ['Averses de neige fortes', '13'],
            95 => ['Orage', '11'],
            96 => ['Orage avec grêle légère', '11'],
            99 => ['Orage avec grêle forte', '11'],
        ];
        $entry = $map[$code] ?? ['Conditions inconnues', '01'];
        return ['description' => $entry[0], 'icon' => $entry[1] . $suffix];
    }
}

// Helper: récupère le nom de ville via Open-Meteo Geocoding (gratuit, sans clé)
if (!function_exists('csar_reverse_geocode')) {
    function csar_reverse_geocode(float $lat, float $lon): array {
        $cacheKey = 'geocode_' . round($lat, 2) . '_' . round($lon, 2);
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function () use ($lat, $lon) {
            try {
                $url = "https://geocoding-api.open-meteo.com/v1/search?latitude={$lat}&longitude={$lon}&count=1&language=fr&format=json";
                $response = \Illuminate\Support\Facades\Http::timeout(5)->get($url);
                if ($response->successful()) {
                    $data = $response->json();
                    if (!empty($data['results'][0])) {
                        return [
                            'city'    => $data['results'][0]['name'] ?? 'Dakar',
                            'country' => $data['results'][0]['country_code'] ?? 'SN',
                        ];
                    }
                }
            } catch (\Throwable $e) {}
            return ['city' => 'Dakar', 'country' => 'SN'];
        });
    }
}

// API météo publique — proxy Open-Meteo via WeatherController (gratuit, sans clé)
Route::get('/api/weather',          [\App\Http\Controllers\Public\WeatherController::class, 'show'])->name('api.weather');
Route::get('/api/weather/forecast', [\App\Http\Controllers\Public\WeatherController::class, 'forecast'])->name('api.weather.forecast');
Route::get('/api/weather/search',   [\App\Http\Controllers\Public\WeatherController::class, 'search'])->name('api.weather.search');
Route::get('/api/weather/cities',   [\App\Http\Controllers\Public\WeatherController::class, 'cities'])->name('api.weather.cities');

// Routes API partagées pour données temps réel (Admin et DG)
Route::prefix('api/shared')->name('api.shared.')->group(function () {
    Route::get('/realtime-data', [\App\Http\Controllers\Shared\RealtimeDataController::class, 'getSharedData'])->name('realtime-data');
    Route::get('/performance-stats', [\App\Http\Controllers\Shared\RealtimeDataController::class, 'getPerformanceStats'])->name('performance-stats');
    Route::get('/alerts', [\App\Http\Controllers\Shared\RealtimeDataController::class, 'getAlerts'])->name('alerts');
});

// Routes Admin et DG supprimées

// Routes DG supprimées

// Interfaces Agent et Responsable désactivées — Admin et DG uniquement pour le moment
Route::prefix('responsable')->name('responsable.')->group(function () {
    Route::get('/', fn () => view('auth.interface-desactivee'))->name('dashboard');
    Route::get('/login', fn () => view('auth.interface-desactivee'))->name('login');
    Route::post('/login', fn () => redirect()->route('responsable.login')->with('message', 'Interface désactivée.'));
    Route::match(['get', 'post'], '/{path}', fn () => view('auth.interface-desactivee'))->where('path', '.*')->name('fallback');
});

Route::prefix('agent')->name('agent.')->group(function () {
    Route::get('/', fn () => view('auth.interface-desactivee'))->name('dashboard');
    Route::get('/login', fn () => view('auth.interface-desactivee'))->name('login');
    Route::post('/login', fn () => redirect()->route('agent.login')->with('message', 'Interface désactivée.'));
    Route::match(['get', 'post'], '/{path}', fn () => view('auth.interface-desactivee'))->where('path', '.*')->name('fallback');
});

Route::get('/entrepot', fn () => view('auth.interface-desactivee'));
Route::match(['get', 'post'], '/entrepot/{path}', fn () => view('auth.interface-desactivee'))->where('path', '.*');

// Interface Collecteurs SIM (désactivée - utiliser l'app mobile)
Route::match(['get', 'post'], '/collecteur/{path?}', fn () => view('auth.interface-desactivee'))->where('path', '.*');

// API temps réel collecteurs (utilisée par dashboard superviseur + app mobile)
// Protégée : token Sanctum (app) ou session staff (admin/superviseur) — voir CollectorTrackingAuth
Route::prefix('api/mobile')->name('api.mobile.')->middleware('collector-tracking')->group(function () {
    Route::get('/collectors/locations', [App\Http\Controllers\Api\Mobile\CollectorLocationController::class, 'getActiveCollectors'])->name('collectors.locations');
    Route::post('/collectors/location', [App\Http\Controllers\Api\Mobile\CollectorLocationController::class, 'updateLocation'])->name('collectors.location.update');
});

// Routes publiques — Avance Tabaski 2026
Route::get('/avance-tabaski', [\App\Http\Controllers\Public\TabaskiController::class, 'form'])->name('tabaski.form');
Route::post('/avance-tabaski/search', [\App\Http\Controllers\Public\TabaskiController::class, 'search'])->name('tabaski.search');
Route::post('/avance-tabaski/submit', [\App\Http\Controllers\Public\TabaskiController::class, 'submit'])->name('tabaski.submit');

// Routes DRH — Espace Direction RH (accès drh + admin)
Route::prefix('admin/drh')->name('admin.drh.')->middleware(['drh-access', 'enforce.2fa:drh'])->group(function () {

    // 📊 Tableau de Bord RH
    Route::get('/',          [\App\Http\Controllers\Drh\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [\App\Http\Controllers\Drh\DashboardController::class, 'index'])->name('dashboard.alt');

    // 🔎 Consultation détaillée des indicateurs RH
    Route::prefix('analyse')->name('analytics.')->group(function () {
        Route::get('/departement/{nom}', [\App\Http\Controllers\Drh\AnalyticsController::class, 'departement'])->where('nom', '.*')->name('departement');
        Route::get('/service/{nom}',     [\App\Http\Controllers\Drh\AnalyticsController::class, 'service'])->where('nom', '.*')->name('service');
        Route::get('/{metric}',          [\App\Http\Controllers\Drh\AnalyticsController::class, 'show'])->name('show');
        Route::get('/{metric}/export',   [\App\Http\Controllers\Drh\AnalyticsController::class, 'exportCsv'])->name('export');
        Route::get('/{metric}/print',    [\App\Http\Controllers\Drh\AnalyticsController::class, 'print'])->name('print');
    });

    // 👥 Gestion du Personnel (CRUD complet)
    Route::resource('personnel', \App\Http\Controllers\Admin\PersonnelController::class);
    Route::post('/personnel/{id}/toggle-status', [\App\Http\Controllers\Admin\PersonnelController::class, 'toggleStatus'])->name('personnel.toggle-status');
    Route::post('/personnel/{id}/reset-password', [\App\Http\Controllers\Admin\PersonnelController::class, 'resetPassword'])->name('personnel.reset-password');
    Route::get('/personnel-export', [\App\Http\Controllers\Admin\PersonnelController::class, 'export'])->name('personnel.export');

    // 🕌 Avances Tabaski
    Route::get('/avances-tabaski', [\App\Http\Controllers\Drh\AvanceTabaskiController::class, 'index'])->name('tabaski.index');
    Route::post('/avances-tabaski/settings', [\App\Http\Controllers\Drh\AvanceTabaskiController::class, 'updateSettings'])->name('tabaski.settings');
    Route::get('/avances-tabaski/export-csv', [\App\Http\Controllers\Drh\AvanceTabaskiController::class, 'exportCsv'])->name('tabaski.export-csv');
    Route::get('/avances-tabaski/print', [\App\Http\Controllers\Drh\AvanceTabaskiController::class, 'exportPdf'])->name('tabaski.print');

    // 📋 Enquête Assurance Maladie
    Route::get('/enquete-assurance',           [\App\Http\Controllers\Drh\HealthSurveyController::class, 'index'])->name('health-survey.index');
    Route::get('/enquete-assurance/export',    [\App\Http\Controllers\Drh\HealthSurveyController::class, 'exportCsv'])->name('health-survey.export');
    Route::get('/enquete-assurance/{id}',      [\App\Http\Controllers\Drh\HealthSurveyController::class, 'show'])->name('health-survey.show');

    // � Formation, Recrutement, Relations sociales
    Route::get('/formation',   [\App\Http\Controllers\Drh\RessourcesHumainesController::class, 'formation'])->name('formation');
    Route::get('/recrutement', [\App\Http\Controllers\Drh\RessourcesHumainesController::class, 'recrutement'])->name('recrutement');
    Route::get('/relations',   [\App\Http\Controllers\Drh\RessourcesHumainesController::class, 'relations'])->name('relations');

    // Actualisation des rémunérations (import TXT avec prévisualisation obligatoire)
    Route::get('/remunerations',                  [\App\Http\Controllers\Drh\SalaryImportController::class, 'index'])->name('remunerations.index');
    Route::post('/remunerations',                 [\App\Http\Controllers\Drh\SalaryImportController::class, 'store'])->name('remunerations.store');
    Route::get('/remunerations/{import}',         [\App\Http\Controllers\Drh\SalaryImportController::class, 'show'])->whereNumber('import')->name('remunerations.show');
    Route::post('/remunerations/{import}/valider', [\App\Http\Controllers\Drh\SalaryImportController::class, 'apply'])->whereNumber('import')->name('remunerations.apply');

    // Contrats de travail versionnés (génération en lot, aperçu, ZIP, signature, avenants)
    Route::get('/contrats',                        [\App\Http\Controllers\Drh\ContractBatchController::class, 'index'])->name('contrats.index');
    Route::post('/contrats/generer',               [\App\Http\Controllers\Drh\ContractBatchController::class, 'generate'])->name('contrats.generate');
    Route::post('/contrats/tout-generer',          [\App\Http\Controllers\Drh\ContractBatchController::class, 'generateAllZip'])->name('contrats.generate-all');
    Route::post('/contrats/pdf-unique',            [\App\Http\Controllers\Drh\ContractBatchController::class, 'generateAllPdf'])->name('contrats.pdf-unique');
    Route::post('/contrats/zip',                   [\App\Http\Controllers\Drh\ContractBatchController::class, 'zip'])->name('contrats.zip');
    Route::get('/contrats/apercu/{personnel}',     [\App\Http\Controllers\Drh\ContractBatchController::class, 'preview'])->whereNumber('personnel')->name('contrats.preview');
    Route::get('/contrats/{document}/pdf',         [\App\Http\Controllers\Drh\ContractBatchController::class, 'download'])->whereNumber('document')->name('contrats.download');
    Route::post('/contrats/{document}/signer',     [\App\Http\Controllers\Drh\ContractBatchController::class, 'sign'])->whereNumber('document')->name('contrats.sign');
    Route::post('/contrats/{document}/valider',    [\App\Http\Controllers\Drh\ContractBatchController::class, 'validateAvenant'])->whereNumber('document')->name('contrats.validate');

    // �📝 Documents RH
    Route::get('/documents',                    [\App\Http\Controllers\Drh\DocumentController::class, 'selection'])->name('documents');
    Route::get('/documents/{type}/form',       [\App\Http\Controllers\Drh\DocumentController::class, 'showForm'])->name('documents.form');
    Route::post('/documents/{type}/save',      [\App\Http\Controllers\Drh\DocumentController::class, 'saveDocument'])->name('documents.save');
    Route::post('/documents/declaration-mouvement-travailleur/generer-tous', [\App\Http\Controllers\Drh\DocumentController::class, 'generateAllDmt'])->name('documents.dmt.generate-all');
    Route::post('/documents/{type}/generer-tous', [\App\Http\Controllers\Drh\DocumentController::class, 'generateAllDocuments'])->name('documents.generate-all');
    Route::get('/documents/historique',        [\App\Http\Controllers\Drh\DocumentController::class, 'historique'])->name('documents.historique');
    Route::delete('/documents/historique/{document}', [\App\Http\Controllers\Drh\DocumentController::class, 'destroyDocument'])->name('documents.destroy');
    Route::delete('/documents/historique', [\App\Http\Controllers\Drh\DocumentController::class, 'destroyAllDocuments'])->name('documents.destroyAll');
    Route::get('/documents/{document}/export', [\App\Http\Controllers\Drh\DocumentController::class, 'exportDocument'])->name('documents.export');

    // Génération PDF directe par type
    Route::get('/documents/certificat-travail',         [\App\Http\Controllers\Drh\DocumentController::class, 'certificatTravail'])->name('documents.certificat-travail');
    Route::get('/documents/note-service',                [\App\Http\Controllers\Drh\DocumentController::class, 'noteService'])->name('documents.note-service');
    Route::get('/documents/decision-conge',             [\App\Http\Controllers\Drh\DocumentController::class, 'decisionConge'])->name('documents.decision-conge');
    Route::get('/documents/domiciliation',               [\App\Http\Controllers\Drh\DocumentController::class, 'domiciliation'])->name('documents.domiciliation');
    Route::get('/documents/ordre-mission',               [\App\Http\Controllers\Drh\DocumentController::class, 'ordreMission'])->name('documents.ordre-mission');
    Route::get('/documents/autorisation-absence',        [\App\Http\Controllers\Drh\DocumentController::class, 'autorisationAbsence'])->name('documents.autorisation-absence');
    Route::get('/documents/contrat-cdi',                 [\App\Http\Controllers\Drh\DocumentController::class, 'contratCdi'])->name('documents.contrat-cdi');
    Route::get('/documents/contrat-cdd',                 [\App\Http\Controllers\Drh\DocumentController::class, 'contratCdd'])->name('documents.contrat-cdd');
    Route::get('/documents/attestation-travail',         [\App\Http\Controllers\Drh\DocumentController::class, 'attestationTravail'])->name('documents.attestation-travail');
    Route::get('/documents/attestation-travail-salaire', [\App\Http\Controllers\Drh\DocumentController::class, 'attestationTravailSalaire'])->name('documents.attestation-travail-salaire');
    Route::get('/documents/abandon-poste',               [\App\Http\Controllers\Drh\DocumentController::class, 'abandonPoste'])->name('documents.abandon-poste');
    Route::get('/documents/notification-absence',        [\App\Http\Controllers\Drh\DocumentController::class, 'notificationAbsence'])->name('documents.notification-absence');
    Route::get('/documents/avertissement',              [\App\Http\Controllers\Drh\DocumentController::class, 'avertissement'])->name('documents.avertissement');
    Route::get('/documents/contrat-pret',               [\App\Http\Controllers\Drh\DocumentController::class, 'contratPret'])->name('documents.contrat-pret');
    Route::get('/documents/avance-salaire',             [\App\Http\Controllers\Drh\DocumentController::class, 'avanceSalaire'])->name('documents.avance-salaire');
    Route::get('/documents/demande-recuperation',        [\App\Http\Controllers\Drh\DocumentController::class, 'demandeRecuperation'])->name('documents.demande-recuperation');
    Route::get('/documents/bon-sortie',                 [\App\Http\Controllers\Drh\DocumentController::class, 'bonSortie'])->name('documents.bon-sortie');
    Route::get('/documents/contrat-stagiaire',           [\App\Http\Controllers\Drh\DocumentController::class, 'contratStagiaire'])->name('documents.contrat-stagiaire');
});

// Formulaire public de l'enquête assurance maladie
Route::prefix('enquete-assurance-maladie')->name('public.health-survey.')->group(function () {
    Route::get('/',                        [\App\Http\Controllers\Public\HealthInsuranceSurveyController::class, 'show'])->name('show');
    Route::post('/',                       [\App\Http\Controllers\Public\HealthInsuranceSurveyController::class, 'store'])->name('submit');
    Route::get('/brouillon/{survey}',      [\App\Http\Controllers\Public\HealthInsuranceSurveyController::class, 'pending'])->name('pending');
    Route::post('/confirmer/{survey}',     [\App\Http\Controllers\Public\HealthInsuranceSurveyController::class, 'confirm'])->name('confirm');
    Route::get('/modifier/{survey}',      [\App\Http\Controllers\Public\HealthInsuranceSurveyController::class, 'editDraft'])->name('edit');
    Route::post('/modifier/{survey}',     [\App\Http\Controllers\Public\HealthInsuranceSurveyController::class, 'updateDraft'])->name('update');
    Route::get('/merci',                   [\App\Http\Controllers\Public\HealthInsuranceSurveyController::class, 'thanks'])->name('thanks');
});

// Redirect admin/sim/suivi et /collecteurs vers l'interface superviseur
Route::prefix('admin/sim')->middleware(['admin', 'enforce.2fa:admin'])->group(function () {
    Route::get('/suivi',       fn() => redirect('/superviseur/'))->name('admin.sim.suivi');
    Route::get('/collecteurs', fn() => redirect('/superviseur/'))->name('admin.sim.collecteurs');
});

// Interface Superviseur SIM (suivi des collecteurs)
Route::prefix('superviseur')->name('supervisor.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Auth\SupervisorLoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\SupervisorLoginController::class, 'login'])->name('login.submit');
    Route::post('/logout', [\App\Http\Controllers\Auth\SupervisorLoginController::class, 'logout'])->name('logout');

    Route::middleware(['supervisor'])->group(function () {
        Route::get('/', [\App\Http\Controllers\Supervisor\SupervisorDashboardController::class, 'index'])->name('dashboard');
        Route::get('/suivi-temps-reel', fn() => view('supervisor.live-tracking'))->name('live.tracking');
        Route::get('/collecteur/{id}', [\App\Http\Controllers\Supervisor\SupervisorDashboardController::class, 'collectorDetails'])->name('collector.details');
        Route::get('/collectes', [\App\Http\Controllers\Supervisor\SupervisorDashboardController::class, 'collections'])->name('collections');
    });
});

// Routes globales pour les nouvelles fonctionnalités
Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::post('/{id}/mark-read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('mark-read');
        Route::post('/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
        Route::post('/clear-read', [\App\Http\Controllers\NotificationController::class, 'clearRead'])->name('clear-read');
        Route::delete('/{id}', [\App\Http\Controllers\NotificationController::class, 'destroy'])->name('destroy');
        Route::get('/preferences', [\App\Http\Controllers\NotificationController::class, 'preferences'])->name('preferences');
        Route::post('/preferences', [\App\Http\Controllers\NotificationController::class, 'updatePreferences'])->name('update-preferences');
        Route::get('/unread', [\App\Http\Controllers\NotificationController::class, 'getUnread'])->name('unread');
    });

    // Recherche
    Route::prefix('search')->name('search.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SearchController::class, 'global'])->name('global');
        Route::get('/quick', [\App\Http\Controllers\SearchController::class, 'quickSearch'])->name('quick');
        Route::get('/suggestions', [\App\Http\Controllers\SearchController::class, 'suggestions'])->name('suggestions');
    });

    // Export
    Route::prefix('export')->name('export.')->group(function () {
        Route::get('/stocks', [\App\Http\Controllers\ExportController::class, 'exportStocks'])->name('stocks');
        Route::get('/reports', [\App\Http\Controllers\ExportController::class, 'exportReports'])->name('reports');
        Route::get('/template/{type}', [\App\Http\Controllers\ExportController::class, 'downloadTemplate'])->name('template');
    });
});

// === ARCHIVES PAR DIRECTION (DFC, DRH : panel admin partage) ===
Route::middleware(['admin'])->group(function () {
    Route::prefix('archives/dfc')->name('archives.dfc.')->group(function () {
        Route::get('/', [App\Http\Controllers\Dfc\ArchiveController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Dfc\ArchiveController::class, 'store'])->name('store');
        Route::get('/{archive}', [App\Http\Controllers\Dfc\ArchiveController::class, 'show'])->name('show');
        Route::put('/{archive}', [App\Http\Controllers\Dfc\ArchiveController::class, 'update'])->name('update');
        Route::delete('/{archive}', [App\Http\Controllers\Dfc\ArchiveController::class, 'destroy'])->name('destroy');
        Route::get('/{archive}/download', [App\Http\Controllers\Dfc\ArchiveController::class, 'download'])->name('download');
        Route::get('/{archive}/print', [App\Http\Controllers\Dfc\ArchiveController::class, 'print'])->name('print');
    });

});

// Dossiers d'archives : création possible par chaque direction dans SON
// espace (contrôle serveur dans ArchiveFolderController), renommage et
// suppression réservés aux admins par les vérifications du contrôleur.
Route::middleware(['any-portal'])->group(function () {
    Route::post('/archive-folders', [App\Http\Controllers\ArchiveFolderController::class, 'store'])->name('folders.store');
    Route::put('/archive-folders/{folder}', [App\Http\Controllers\ArchiveFolderController::class, 'update'])->name('folders.update');
    Route::delete('/archive-folders/{folder}', [App\Http\Controllers\ArchiveFolderController::class, 'destroy'])->name('folders.destroy');
});

// === ARCHIVES DRH (accès via portail DRH dédié ou admin) ===
Route::middleware(['direction:drh'])->prefix('archives/drh')->name('archives.drh.')->group(function () {
    Route::get('/', [App\Http\Controllers\Drh\ArchiveController::class, 'index'])->name('index');
    Route::post('/', [App\Http\Controllers\Drh\ArchiveController::class, 'store'])->name('store');
    Route::get('/{archive}', [App\Http\Controllers\Drh\ArchiveController::class, 'show'])->name('show');
    Route::put('/{archive}', [App\Http\Controllers\Drh\ArchiveController::class, 'update'])->name('update');
    Route::delete('/{archive}', [App\Http\Controllers\Drh\ArchiveController::class, 'destroy'])->name('destroy');
    Route::get('/{archive}/download', [App\Http\Controllers\Drh\ArchiveController::class, 'download'])->name('download');
    Route::get('/{archive}/print', [App\Http\Controllers\Drh\ArchiveController::class, 'print'])->name('print');
});

// === PORTAILS DEDIES CPM, DPSE, DTL ===
foreach (['cpm', 'dpse', 'dtl', 'dtc', 'sg', 'ct', 'dfc', 'dsar', 'drh'] as $directionSlug) {
    // DRH possede ses propres routes de connexion (avec 2FA) — ne pas les dupliquer.
    if ($directionSlug !== 'drh') {
        Route::prefix($directionSlug)->name("{$directionSlug}.")->group(function () use ($directionSlug) {
            Route::get('/login', fn () => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->showLoginForm($directionSlug))->name('login');
            Route::post('/login', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->login($request, $directionSlug))->name('login.submit');
            Route::post('/logout', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->logout($request, $directionSlug))->name('logout');
        });
    }

    Route::middleware(["direction:{$directionSlug}"])->group(function () use ($directionSlug) {
        // DRH possede deja sa propre route drh.dashboard — ne pas la dupliquer.
        if ($directionSlug !== 'drh') {
            Route::get("/admin/{$directionSlug}", fn () => app(\App\Http\Controllers\DirectionDashboardController::class)->index($directionSlug))->name($directionSlug === 'dtl' ? 'dtl.portal-dashboard' : "{$directionSlug}.dashboard");
        }

        // === COURRIER — espace direction (accusé, traitement, compte rendu) ===
        Route::prefix("courrier/{$directionSlug}")->name("courrier.{$directionSlug}.")->group(function () use ($directionSlug) {
            $ctrl = \App\Http\Controllers\DirectionCourrierController::class;
            Route::get('/', fn () => app($ctrl)->index($directionSlug))->name('index');
            Route::get('/{circulationId}', fn ($circulationId) => app($ctrl)->show($directionSlug, $circulationId))->name('show');
            Route::post('/{circulationId}/accuser', fn ($circulationId) => app($ctrl)->accuserReception($directionSlug, $circulationId))->name('accuser');
            Route::post('/{circulationId}/demarrer', fn ($circulationId) => app($ctrl)->demarrer($directionSlug, $circulationId))->name('demarrer');
            Route::post('/{circulationId}/repondre', fn (\Illuminate\Http\Request $request, $circulationId) => app($ctrl)->repondre($request, $directionSlug, $circulationId))->name('repondre');
            Route::post('/{circulationId}/difficulte', fn (\Illuminate\Http\Request $request, $circulationId) => app($ctrl)->signalerDifficulte($request, $directionSlug, $circulationId))->name('difficulte');
            Route::post('/{circulationId}/reprendre', fn ($circulationId) => app($ctrl)->reprendre($directionSlug, $circulationId))->name('reprendre');
            Route::post('/{circulationId}/cloturer', fn ($circulationId) => app($ctrl)->cloturer($directionSlug, $circulationId))->name('cloturer');
            Route::get('/{circulationId}/document', fn ($circulationId) => app($ctrl)->document($directionSlug, $circulationId))->name('document');
            Route::get('/{circulationId}/reponse-document', fn ($circulationId) => app($ctrl)->reponseDocument($directionSlug, $circulationId))->name('reponse-document');
        });

        Route::prefix("archives/{$directionSlug}")->name("archives.{$directionSlug}.")->group(function () use ($directionSlug) {
            $controller = 'App\\Http\\Controllers\\' . ucfirst($directionSlug) . '\\ArchiveController';
            Route::get('/', [$controller, 'index'])->name('index');
            Route::post('/', [$controller, 'store'])->name('store');
            Route::get('/{archive}', [$controller, 'show'])->name('show');
            Route::put('/{archive}', [$controller, 'update'])->name('update');
            Route::delete('/{archive}', [$controller, 'destroy'])->name('destroy');
            Route::get('/{archive}/download', [$controller, 'download'])->name('download');
            Route::get('/{archive}/print', [$controller, 'print'])->name('print');
        });
    });
}

// === PORTAIL CELLULE : courrier pour les cellules et organes (AC, CCG, CI, CAI, CT/COM, CT/J, PCA, ...) ===
Route::prefix('cellule')->name('cellule.')->group(function () {
    Route::get('/login', fn () => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->showLoginForm('cellule'))->name('login');
    Route::post('/login', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->login($request, 'cellule'))->name('login.submit');
    Route::post('/logout', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->logout($request, 'cellule'))->name('logout');
});

Route::middleware(['direction:cellule'])->group(function () {
    Route::get('/admin/cellule', fn () => app(\App\Http\Controllers\DirectionDashboardController::class)->index('cellule'))->name('cellule.dashboard');

    Route::prefix('courrier/cellule')->name('courrier.cellule.')->group(function () {
        $ctrl = \App\Http\Controllers\DirectionCourrierController::class;
        Route::get('/', fn () => app($ctrl)->index('cellule'))->name('index');
        Route::get('/{circulationId}', fn ($circulationId) => app($ctrl)->show('cellule', $circulationId))->name('show');
        Route::post('/{circulationId}/accuser', fn ($circulationId) => app($ctrl)->accuserReception('cellule', $circulationId))->name('accuser');
        Route::post('/{circulationId}/demarrer', fn ($circulationId) => app($ctrl)->demarrer('cellule', $circulationId))->name('demarrer');
        Route::post('/{circulationId}/repondre', fn (\Illuminate\Http\Request $request, $circulationId) => app($ctrl)->repondre($request, 'cellule', $circulationId))->name('repondre');
        Route::post('/{circulationId}/difficulte', fn (\Illuminate\Http\Request $request, $circulationId) => app($ctrl)->signalerDifficulte($request, 'cellule', $circulationId))->name('difficulte');
        Route::post('/{circulationId}/reprendre', fn ($circulationId) => app($ctrl)->reprendre('cellule', $circulationId))->name('reprendre');
        Route::post('/{circulationId}/cloturer', fn ($circulationId) => app($ctrl)->cloturer('cellule', $circulationId))->name('cloturer');
        Route::get('/{circulationId}/document', fn ($circulationId) => app($ctrl)->document('cellule', $circulationId))->name('document');
        Route::get('/{circulationId}/reponse-document', fn ($circulationId) => app($ctrl)->reponseDocument('cellule', $circulationId))->name('reponse-document');
    });
});

// === PORTAIL DTL : DOSSIERS TRANSMI & MISSIONS ===
Route::middleware(['direction:dtl'])->prefix('dtl')->name('dtl.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Dtl\StockDashboardController::class, 'index'])->name('dashboard');
    Route::get('/demandes', [\App\Http\Controllers\Dtl\DemandeController::class, 'index'])->name('demandes.index');
    Route::get('/demandes/{id}', [\App\Http\Controllers\Dtl\DemandeController::class, 'show'])->name('demandes.show');
    Route::get('/demandes/{id}/document/{type}', [\App\Http\Controllers\Admin\DemandesController::class, 'document'])->name('demandes.document');
    Route::post('/demandes/{id}/instruct', [\App\Http\Controllers\Dtl\DemandeController::class, 'instruct'])->name('demandes.instruct');
    Route::post('/demandes/{id}/ticket', [\App\Http\Controllers\Dtl\DemandeController::class, 'storeTicket'])->name('demandes.ticket.store');
    Route::post('/demandes/{id}/ticket/cancel', [\App\Http\Controllers\Dtl\DemandeController::class, 'cancelTicket'])->name('demandes.ticket.cancel');
    Route::post('/demandes/{id}/missions', [\App\Http\Controllers\Dtl\DemandeController::class, 'storeMission'])->name('demandes.missions.store');
    Route::post('/demandes/{id}/cloture', [\App\Http\Controllers\Dtl\DemandeController::class, 'cloture'])->name('demandes.cloture');
    Route::post('/missions/{missionId}/cancel', [\App\Http\Controllers\Dtl\DemandeController::class, 'cancelMission'])->name('missions.cancel');
    Route::post('/missions/{missionId}/validate', [\App\Http\Controllers\Dtl\DemandeController::class, 'validateMission'])->name('missions.validate');
    Route::post('/missions/{missionId}/correct', [\App\Http\Controllers\Dtl\DemandeController::class, 'requestCorrection'])->name('missions.correct');

    // Circuit opérationnel des stocks : le DTL affecte les instructions de la DG aux inspecteurs
    Route::get('/stock-operations', [\App\Http\Controllers\StockOperations\OperationController::class, 'index'])->name('stock-operations.index');
    Route::get('/stock-operations/{id}', [\App\Http\Controllers\StockOperations\OperationController::class, 'show'])->name('stock-operations.show');
    Route::get('/stock-operations-pending', [\App\Http\Controllers\StockOperations\OperationController::class, 'pending'])->name('stock-operations.pending');
    Route::post('/stock-operations-pending/{id}/verify', [\App\Http\Controllers\StockOperations\OperationController::class, 'verifyMovement'])->name('stock-operations.pending.verify');
    Route::post('/stock-operations-pending/{id}/reject', [\App\Http\Controllers\StockOperations\OperationController::class, 'rejectMovement'])->name('stock-operations.pending.reject');
    Route::post('/stock-operations-pending/{id}/confirm', [\App\Http\Controllers\StockOperations\OperationController::class, 'confirmReceipt'])->name('stock-operations.pending.confirm');
    Route::post('/stock-operations/{id}/assign-inspector', [\App\Http\Controllers\StockOperations\OperationController::class, 'assignInspector'])->name('stock-operations.assign-inspector');
    Route::post('/stock-operations/{id}/reject', [\App\Http\Controllers\StockOperations\OperationController::class, 'reject'])->name('stock-operations.reject');

    // Notifications métier du portail
    Route::get('/notifications', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'feed'])->name('notifications.feed');
    Route::get('/notifications/{id}/open', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/{id}/mark-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

    // Affectations inspecteurs ↔ magasins (périmètre de contrôle)
    Route::get('/inspecteur-affectations', [\App\Http\Controllers\StockOperations\InspectorAssignmentController::class, 'index'])->name('inspector-assignments.index');
    Route::post('/inspecteur-affectations', [\App\Http\Controllers\StockOperations\InspectorAssignmentController::class, 'store'])->name('inspector-assignments.store');
    Route::delete('/inspecteur-affectations/{assignment}', [\App\Http\Controllers\StockOperations\InspectorAssignmentController::class, 'revoke'])->name('inspector-assignments.revoke');
    Route::get('/personnel-stock', [\App\Http\Controllers\StockOperations\StockStaffController::class, 'index'])->name('stock-staff.index');
    Route::post('/personnel-stock', [\App\Http\Controllers\StockOperations\StockStaffController::class, 'store'])->name('stock-staff.store');
    Route::put('/personnel-stock/{id}', [\App\Http\Controllers\StockOperations\StockStaffController::class, 'update'])->name('stock-staff.update');
    Route::post('/personnel-stock/{id}/toggle', [\App\Http\Controllers\StockOperations\StockStaffController::class, 'toggle'])->name('stock-staff.toggle');

    // Rapports et statistiques stocks (PDF + XLSX + historique)
    Route::get('/stock-reports', [\App\Http\Controllers\Reports\StockReportController::class, 'index'])->name('stock-reports.index');
    Route::post('/stock-reports/generate', [\App\Http\Controllers\Reports\StockReportController::class, 'generate'])->name('stock-reports.generate');
    Route::get('/stock-reports/{export}/download', [\App\Http\Controllers\Reports\StockReportController::class, 'download'])->name('stock-reports.download');
});

// === PORTAIL COMPTABLE DES MATIÈMES ===
Route::prefix('comptable')->name('comptable.')->group(function () {
    Route::get('/login', fn () => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->showLoginForm('comptable'))->name('login');
    Route::post('/login', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->login($request, 'comptable'))->name('login.submit');
    Route::post('/logout', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->logout($request, 'comptable'))->name('logout');
});

Route::middleware(['direction:comptable'])->prefix('comptable')->name('comptable.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Comptable\PortailController::class, 'dashboard'])->name('dashboard');
    Route::get('/stocks', [\App\Http\Controllers\Comptable\PortailController::class, 'stocks'])->name('stocks');
    Route::get('/carburant', [\App\Http\Controllers\Comptable\FuelController::class, 'index'])->name('carburant');

// Gestion du carburant (entrées / sorties / remboursements / justificatifs)
Route::prefix('carburant')->name('carburant.')->group(function () {
    Route::get('/entrees', [\App\Http\Controllers\Comptable\FuelController::class, 'entriesIndex'])->name('entries.index');
    Route::get('/entrees/create', [\App\Http\Controllers\Comptable\FuelController::class, 'entriesCreate'])->name('entries.create');
    Route::post('/entrees', [\App\Http\Controllers\Comptable\FuelController::class, 'entriesStore'])->name('entries.store');
    Route::get('/entrees/{id}', [\App\Http\Controllers\Comptable\FuelController::class, 'entriesShow'])->name('entries.show');
    Route::post('/entrees/{id}/valider', [\App\Http\Controllers\Comptable\FuelController::class, 'entriesValidate'])->name('entries.validate');
    Route::post('/entrees/{id}/rejeter', [\App\Http\Controllers\Comptable\FuelController::class, 'entriesReject'])->name('entries.reject');

    Route::get('/sorties', [\App\Http\Controllers\Comptable\FuelController::class, 'exitsIndex'])->name('exits.index');
    Route::get('/sorties/create', [\App\Http\Controllers\Comptable\FuelController::class, 'exitsCreate'])->name('exits.create');
    Route::post('/sorties', [\App\Http\Controllers\Comptable\FuelController::class, 'exitsStore'])->name('exits.store');
    Route::get('/sorties/{id}', [\App\Http\Controllers\Comptable\FuelController::class, 'exitsShow'])->name('exits.show');
    Route::post('/sorties/{id}/autoriser', [\App\Http\Controllers\Comptable\FuelController::class, 'exitsAuthorize'])->name('exits.authorize');
    Route::post('/sorties/{id}/valider', [\App\Http\Controllers\Comptable\FuelController::class, 'exitsValidate'])->name('exits.validate');
    Route::post('/sorties/{id}/rejeter', [\App\Http\Controllers\Comptable\FuelController::class, 'exitsReject'])->name('exits.reject');

    Route::get('/remboursements', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsIndex'])->name('reimbs.index');
    Route::get('/remboursements/create', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsCreate'])->name('reimbs.create');
    Route::post('/remboursements', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsStore'])->name('reimbs.store');
    Route::get('/remboursements/{id}', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsShow'])->name('reimbs.show');
    Route::post('/remboursements/{id}/soumettre', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsSubmit'])->name('reimbs.submit');
    Route::post('/remboursements/{id}/instruction', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsReview'])->name('reimbs.review');
    Route::post('/remboursements/{id}/approuver', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsApprove'])->name('reimbs.approve');
    Route::post('/remboursements/{id}/rejeter', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsReject'])->name('reimbs.reject');
    Route::post('/remboursements/{id}/payer', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsPay'])->name('reimbs.pay');
    Route::post('/remboursements/{id}/cloturer', [\App\Http\Controllers\Comptable\FuelController::class, 'reimbsClose'])->name('reimbs.close');

    Route::post('/{type}/{id}/pieces', [\App\Http\Controllers\Comptable\FuelController::class, 'attachmentStore'])
        ->where('type', 'entry|exit|reimb')->name('attachments.store');
    Route::get('/pieces/{id}/telecharger', [\App\Http\Controllers\Comptable\FuelController::class, 'attachmentDownload'])->name('attachments.download');
    Route::delete('/pieces/{id}', [\App\Http\Controllers\Comptable\FuelController::class, 'attachmentDelete'])->name('attachments.delete');

    Route::get('/{type}/{id}/pdf', [\App\Http\Controllers\Comptable\FuelController::class, 'pdf'])
        ->where('type', 'entry|exit|reimb')->name('pdf');
    Route::get('/export/{type}.csv', [\App\Http\Controllers\Comptable\FuelController::class, 'exportCsv'])
        ->where('type', 'entry|exit|reimb')->name('export');
});
    Route::get('/materiel', [\App\Http\Controllers\Comptable\PortailController::class, 'materiel'])->name('materiel');
    Route::post('/materiel', [\App\Http\Controllers\Comptable\PortailController::class, 'storeMateriel'])->name('materiel.store');
    Route::post('/materiel/{id}/cloturer', [\App\Http\Controllers\Comptable\PortailController::class, 'cloturerMateriel'])->name('materiel.cloturer');
    Route::get('/mouvements', [\App\Http\Controllers\Comptable\MouvementController::class, 'index'])->name('mouvements.index');
    Route::get('/mouvements/export-csv', [\App\Http\Controllers\Comptable\MouvementController::class, 'exportCsv'])->name('mouvements.export');
    Route::get('/mouvements/{id}', [\App\Http\Controllers\Comptable\MouvementController::class, 'show'])->name('mouvements.show');
    Route::post('/mouvements/{id}/valider', [\App\Http\Controllers\Comptable\MouvementController::class, 'validateMovement'])->name('mouvements.valider');
    Route::post('/mouvements/{id}/rejeter', [\App\Http\Controllers\Comptable\MouvementController::class, 'reject'])->name('mouvements.rejeter');
});

Route::middleware(['direction:comptable'])->prefix('archives/comptable')->name('archives.comptable.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Comptable\ArchiveController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\Comptable\ArchiveController::class, 'store'])->name('store');
    Route::get('/{archive}', [\App\Http\Controllers\Comptable\ArchiveController::class, 'show'])->name('show');
    Route::put('/{archive}', [\App\Http\Controllers\Comptable\ArchiveController::class, 'update'])->name('update');
    Route::delete('/{archive}', [\App\Http\Controllers\Comptable\ArchiveController::class, 'destroy'])->name('destroy');
    Route::get('/{archive}/download', [\App\Http\Controllers\Comptable\ArchiveController::class, 'download'])->name('download');
    Route::get('/{archive}/print', [\App\Http\Controllers\Comptable\ArchiveController::class, 'print'])->name('print');
});

// === PORTAIL MAGASINIER (miroir de l'APK CSAR Magasin) ===
Route::prefix('magasinier')->name('magasinier.')->group(function () {
    Route::get('/login', fn () => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->showLoginForm('magasinier'))->name('login');
    Route::post('/login', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->login($request, 'magasinier'))->name('login.submit');
    Route::post('/logout', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->logout($request, 'magasinier'))->name('logout');
});

Route::middleware(['direction:magasinier'])->prefix('magasinier')->name('magasinier.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Magasinier\PortailController::class, 'dashboard'])->name('dashboard');
    Route::get('/magasins', [\App\Http\Controllers\Magasinier\PortailController::class, 'warehouses'])->name('warehouses.index');
    Route::get('/magasins/{warehouse}', [\App\Http\Controllers\Magasinier\PortailController::class, 'warehouseShow'])->name('warehouses.show');
    Route::get('/magasins/{warehouse}/etat-stock', [\App\Http\Controllers\Magasinier\PortailController::class, 'stockStatus'])->name('warehouses.stock-status');
    Route::get('/magasins/{warehouse}/mouvements/create', [\App\Http\Controllers\Magasinier\PortailController::class, 'movementCreate'])->name('mouvements.create');
    Route::post('/magasins/{warehouse}/mouvements', [\App\Http\Controllers\Magasinier\PortailController::class, 'movementStore'])->name('mouvements.store');
    Route::get('/transferts/create', [\App\Http\Controllers\Magasinier\PortailController::class, 'transferCreate'])->name('transferts.create');
    Route::post('/transferts', [\App\Http\Controllers\Magasinier\PortailController::class, 'transferStore'])->name('transferts.store');
    Route::get('/inventaires/create', [\App\Http\Controllers\Magasinier\PortailController::class, 'inventoryCreate'])->name('inventaires.create');
    Route::post('/inventaires', [\App\Http\Controllers\Magasinier\PortailController::class, 'inventoryStore'])->name('inventaires.store');
    Route::get('/missions', [\App\Http\Controllers\Magasinier\PortailController::class, 'missions'])->name('missions.index');
    Route::post('/missions/{id}/report', [\App\Http\Controllers\Magasinier\PortailController::class, 'missionReport'])->name('missions.report');
    Route::get('/recus/{reference}', [\App\Http\Controllers\Magasinier\PortailController::class, 'receipt'])->name('receipts.show');

    // Opérations de stock transmises par l'inspecteur (circuit DG→DTL→Inspecteur→Magasinier)
    Route::get('/operations', [\App\Http\Controllers\StockOperations\OperationController::class, 'index'])->name('stock-operations.index');
    Route::get('/operations/{id}', [\App\Http\Controllers\StockOperations\OperationController::class, 'show'])->name('stock-operations.show');
    Route::post('/operations/{id}/execute', [\App\Http\Controllers\StockOperations\OperationController::class, 'execute'])->name('stock-operations.execute');
    Route::get('/operations-pending', [\App\Http\Controllers\StockOperations\OperationController::class, 'pending'])->name('stock-operations.pending');
    Route::post('/operations-pending/{id}/confirm-receipt', [\App\Http\Controllers\StockOperations\OperationController::class, 'confirmReceipt'])->name('stock-operations.pending.confirm');

    // Notifications métier du portail
    Route::get('/notifications', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'feed'])->name('notifications.feed');
    Route::get('/notifications/{id}/open', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/{id}/mark-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
});

// === PORTAIL INSPECTEUR ===
Route::prefix('inspecteur')->name('inspecteur.')->group(function () {
    Route::get('/login', fn () => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->showLoginForm('inspecteur'))->name('login');
    Route::post('/login', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->login($request, 'inspecteur'))->name('login.submit');
    Route::post('/logout', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->logout($request, 'inspecteur'))->name('logout');
});

Route::middleware(['direction:inspecteur'])->prefix('inspecteur')->name('inspecteur.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Inspecteur\StockDashboardController::class, 'index'])->name('dashboard');
    Route::get('/magasins', [\App\Http\Controllers\Inspecteur\StockDashboardController::class, 'magasins'])->name('magasins.index');
    Route::get('/missions', [\App\Http\Controllers\Inspecteur\MissionController::class, 'index'])->name('missions.index');
    Route::get('/missions/{id}', [\App\Http\Controllers\Inspecteur\MissionController::class, 'show'])->name('missions.show');
    Route::post('/missions/{id}/start', [\App\Http\Controllers\Inspecteur\MissionController::class, 'start'])->name('missions.start');
    Route::post('/missions/{id}/report', [\App\Http\Controllers\Inspecteur\MissionController::class, 'submitReport'])->name('missions.report');

    // Opérations de stock affectées : consignes magasinier, vérification, anomalies
    Route::get('/operations', [\App\Http\Controllers\StockOperations\OperationController::class, 'index'])->name('stock-operations.index');
    Route::get('/operations/{id}', [\App\Http\Controllers\StockOperations\OperationController::class, 'show'])->name('stock-operations.show');
    Route::post('/operations/{id}/transmit', [\App\Http\Controllers\StockOperations\OperationController::class, 'transmit'])->name('stock-operations.transmit');
    Route::post('/operations/{id}/verify', [\App\Http\Controllers\StockOperations\OperationController::class, 'verify'])->name('stock-operations.verify');
    Route::post('/operations/{id}/anomaly', [\App\Http\Controllers\StockOperations\OperationController::class, 'anomaly'])->name('stock-operations.anomaly');
    Route::post('/operations/{id}/reject', [\App\Http\Controllers\StockOperations\OperationController::class, 'reject'])->name('stock-operations.reject');
    Route::get('/operations-pending', [\App\Http\Controllers\StockOperations\OperationController::class, 'pending'])->name('stock-operations.pending');
    Route::post('/operations-pending/{id}/verify', [\App\Http\Controllers\StockOperations\OperationController::class, 'verifyMovement'])->name('stock-operations.pending.verify');
    Route::post('/operations-pending/{id}/reject', [\App\Http\Controllers\StockOperations\OperationController::class, 'rejectMovement'])->name('stock-operations.pending.reject');
    Route::post('/operations-pending/{id}/confirm-receipt', [\App\Http\Controllers\StockOperations\OperationController::class, 'confirmReceipt'])->name('stock-operations.pending.confirm');

    // Notifications métier du portail
    Route::get('/notifications', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'feed'])->name('notifications.feed');
    Route::get('/notifications/{id}/open', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/{id}/mark-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
});

// === COURRIER — inspections régionales (IR/xx) : chaque inspecteur voit les courriers de sa région ===
Route::middleware(['direction:inspecteur'])->prefix('courrier/inspecteur')->name('courrier.inspecteur.')->group(function () {
    $ctrl = \App\Http\Controllers\DirectionCourrierController::class;
    Route::get('/', fn () => app($ctrl)->index('inspecteur'))->name('index');
    Route::get('/{circulationId}', fn ($circulationId) => app($ctrl)->show('inspecteur', $circulationId))->name('show');
    Route::post('/{circulationId}/accuser', fn ($circulationId) => app($ctrl)->accuserReception('inspecteur', $circulationId))->name('accuser');
    Route::post('/{circulationId}/demarrer', fn ($circulationId) => app($ctrl)->demarrer('inspecteur', $circulationId))->name('demarrer');
    Route::post('/{circulationId}/repondre', fn (\Illuminate\Http\Request $request, $circulationId) => app($ctrl)->repondre($request, 'inspecteur', $circulationId))->name('repondre');
    Route::post('/{circulationId}/difficulte', fn (\Illuminate\Http\Request $request, $circulationId) => app($ctrl)->signalerDifficulte($request, 'inspecteur', $circulationId))->name('difficulte');
    Route::post('/{circulationId}/reprendre', fn ($circulationId) => app($ctrl)->reprendre('inspecteur', $circulationId))->name('reprendre');
    Route::post('/{circulationId}/cloturer', fn ($circulationId) => app($ctrl)->cloturer('inspecteur', $circulationId))->name('cloturer');
    Route::get('/{circulationId}/document', fn ($circulationId) => app($ctrl)->document('inspecteur', $circulationId))->name('document');
    Route::get('/{circulationId}/reponse-document', fn ($circulationId) => app($ctrl)->reponseDocument('inspecteur', $circulationId))->name('reponse-document');
});

// === MODULE GESTION DU CONTRÔLE — centralisation nationale (consultation & reporting) ===
// Distinct du portail Inspecteur : vision nationale en lecture seule.
// Accessible au rôle « controle » ainsi qu'à la DG/DTL/admin pour supervision —
// SANS aucun droit de validation ou d'exécution opérationnelle.
Route::prefix('controle')->name('controle.')->group(function () {
    Route::get('/login', fn () => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->showLoginForm('controle'))->name('login');
    Route::post('/login', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->login($request, 'controle'))->name('login.submit');
    Route::post('/logout', fn (\Illuminate\Http\Request $request) => app(\App\Http\Controllers\Auth\DirectionLoginController::class)->logout($request, 'controle'))->name('logout');
});

Route::middleware(['direction:controle'])->prefix('controle')->name('controle.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Controle\ControleController::class, 'dashboard'])->name('dashboard');
    Route::get('/operations', [\App\Http\Controllers\Controle\ControleController::class, 'operations'])->name('operations.index');
    Route::get('/operations/{id}', [\App\Http\Controllers\Controle\ControleController::class, 'operationShow'])->name('operations.show');
    Route::get('/mouvements', [\App\Http\Controllers\Controle\ControleController::class, 'mouvements'])->name('mouvements.index');
    Route::get('/inspections', [\App\Http\Controllers\Controle\ControleController::class, 'inspections'])->name('inspections.index');
    Route::get('/anomalies', [\App\Http\Controllers\Controle\ControleController::class, 'anomalies'])->name('anomalies.index');
    Route::get('/historique', [\App\Http\Controllers\Controle\ControleController::class, 'historique'])->name('historique.index');

    // Notifications métier du module
    Route::get('/notifications', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'feed'])->name('notifications.feed');
    Route::get('/notifications/{id}/open', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/{id}/mark-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\StockOperations\PortalNotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
});

Route::middleware(['direction:inspecteur'])->prefix('archives/inspecteur')->name('archives.inspecteur.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Inspecteur\ArchiveController::class, 'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\Inspecteur\ArchiveController::class, 'store'])->name('store');
    Route::get('/{archive}', [\App\Http\Controllers\Inspecteur\ArchiveController::class, 'show'])->name('show');
    Route::put('/{archive}', [\App\Http\Controllers\Inspecteur\ArchiveController::class, 'update'])->name('update');
    Route::delete('/{archive}', [\App\Http\Controllers\Inspecteur\ArchiveController::class, 'destroy'])->name('destroy');
    Route::get('/{archive}/download', [\App\Http\Controllers\Inspecteur\ArchiveController::class, 'download'])->name('download');
    Route::get('/{archive}/print', [\App\Http\Controllers\Inspecteur\ArchiveController::class, 'print'])->name('print');
});

// === ADMIN : CONTRÔLE TOTAL ===
Route::middleware(['admin'])->prefix('admin/archives')->name('admin.archives.')->group(function () {
    Route::get('/', [App\Http\Controllers\Admin\ArchiveController::class, 'index'])->name('index');
    Route::delete('/{archive}', [App\Http\Controllers\Admin\ArchiveController::class, 'destroy'])->name('destroy');
    Route::post('/{archive}/restore', [App\Http\Controllers\Admin\ArchiveController::class, 'restore'])->name('restore');
    Route::get('/logs', [App\Http\Controllers\Admin\ArchiveController::class, 'logs'])->name('logs');
});

// LinkedIn OAuth routes
Route::prefix('linkedin')->name('linkedin.')->group(function () {
    Route::get('/auth',     [LinkedInController::class, 'redirect'])->name('auth');
    Route::get('/callback', [LinkedInController::class, 'callback'])->name('callback');
    Route::get('/posts',    [LinkedInController::class, 'posts'])->name('posts');
    Route::post('/refresh', [LinkedInController::class, 'refresh'])->name('refresh');
});

// ===== Profil utilisateur (tous les connectés, tous les guards) =====
Route::get('/mon-compte', [App\Http\Controllers\Auth\ProfileController::class, 'show'])->name('profile.show');
Route::post('/mon-compte/update', [App\Http\Controllers\Auth\ProfileController::class, 'update'])->name('profile.update');

