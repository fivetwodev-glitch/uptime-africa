<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\DirectoryController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\UptimeRobotController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterAgencyController;
use App\Http\Controllers\CheckController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\SasPayController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SyncTriggerController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/tarifs', [PublicPageController::class, 'pricing'])->name('pricing');
Route::get('/a-propos', [PublicPageController::class, 'about'])->name('about');
Route::get('/contact', [PublicPageController::class, 'contact'])->name('contact');
Route::get('/mentions-legales', [PublicPageController::class, 'legal'])->name('legal');
Route::get('/confidentialite', [PublicPageController::class, 'privacy'])->name('privacy');
Route::get('/robots.txt', [PublicPageController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [PublicPageController::class, 'sitemap'])->name('sitemap');

// Webhook de statut WhatsApp Cloud API (vérification par jeton, contenu signé par Meta).
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:whatsapp-webhook');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])
    ->middleware('throttle:whatsapp-webhook')
    ->withoutMiddleware(ValidateCsrfToken::class)
    ->name('webhooks.whatsapp');

// Webhook SasPay (signature HMAC + horodatage, statut re-vérifié par l'API avant activation).
// Vérification de l'URL par SasPay (GET/HEAD) : simple accusé de réception.
Route::get('/webhooks/saspay', fn () => response('', 200))->middleware('throttle:saspay-webhook');
Route::post('/webhooks/saspay', [SasPayController::class, 'webhook'])
    ->middleware('throttle:saspay-webhook')
    ->withoutMiddleware(ValidateCsrfToken::class)
    ->name('webhooks.saspay');

// Déclencheur externe protégé par jeton (alternative au cron Hostinger). Désactivé sans UPTIME_SYNC_TRIGGER_TOKEN.
Route::post('/declencheur/synchronisation', SyncTriggerController::class)
    ->middleware('throttle:sync-trigger')
    ->withoutMiddleware(ValidateCsrfToken::class)
    ->name('sync.trigger');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [LoginController::class, 'create'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('/inscription', [RegisterAgencyController::class, 'create'])->name('register');
    Route::post('/inscription', [RegisterAgencyController::class, 'store'])->middleware('throttle:register');

    Route::get('/mot-de-passe-oublie', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordResetLinkController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reinitialisation/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reinitialisation', [NewPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.store');
});

// auth.session : une session dont le mot de passe a changé depuis est fermée.
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/deconnexion', [LoginController::class, 'destroy'])->name('logout');

    // Espace Super Admin : refusé (403) à tout autre rôle, y compris les administrateurs d'agence.
    Route::middleware('can:admin.access')->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
        Route::get('/admin/statistiques', [AdminController::class, 'stats'])->name('admin.stats');
        Route::patch('/admin/agences/{agency}/statut', [AdminController::class, 'toggleAgency'])->name('admin.agencies.toggle');
        Route::get('/admin/utilisateurs', [DirectoryController::class, 'users'])->name('admin.users');
        Route::patch('/admin/utilisateurs/{user}/statut', [DirectoryController::class, 'toggleUser'])->name('admin.users.toggle');
        Route::get('/admin/sites', [DirectoryController::class, 'sites'])->name('admin.sites');
        Route::get('/admin/incidents', [DirectoryController::class, 'incidents'])->name('admin.incidents');
        Route::get('/admin/journal', [DirectoryController::class, 'audit'])->name('admin.audit');
        Route::get('/admin/offres', [PlanController::class, 'index'])->name('admin.plans');
        Route::get('/admin/offres/{plan}/modifier', [PlanController::class, 'edit'])->name('admin.plans.edit');
        Route::put('/admin/offres/{plan}', [PlanController::class, 'update'])->name('admin.plans.update');
        Route::get('/admin/abonnements', [AdminSubscriptionController::class, 'index'])->name('admin.subscriptions');
        Route::post('/admin/abonnements', [AdminSubscriptionController::class, 'store'])->name('admin.subscriptions.store');
        Route::get('/admin/abonnements/{subscription}', [AdminSubscriptionController::class, 'show'])->name('admin.subscriptions.show');
        Route::post('/admin/abonnements/{subscription}/offre', [AdminSubscriptionController::class, 'changePlan'])->name('admin.subscriptions.change');
        Route::post('/admin/abonnements/{subscription}/renouveler', [AdminSubscriptionController::class, 'renew'])->name('admin.subscriptions.renew');
        Route::delete('/admin/abonnements/{subscription}', [AdminSubscriptionController::class, 'cancel'])->name('admin.subscriptions.cancel');
        Route::post('/admin/paiements/{payment}/confirmer', [AdminSubscriptionController::class, 'confirmPayment'])->name('admin.payments.confirm');
        Route::post('/admin/paiements/{payment}/annuler', [AdminSubscriptionController::class, 'cancelPayment'])->name('admin.payments.cancel');
    });
    Route::get('/admin/uptimerobot', [UptimeRobotController::class, 'index'])->name('admin.uptimerobot');
    Route::post('/admin/uptimerobot/test', [UptimeRobotController::class, 'test'])->middleware('throttle:6,1')->name('admin.uptimerobot.test');
    Route::post('/admin/uptimerobot/synchroniser', [UptimeRobotController::class, 'sync'])->middleware('throttle:3,1')->name('admin.uptimerobot.sync');

    Route::middleware('agency')->group(function () {
        Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');

        Route::patch('/sites/{site}/surveillance', [SiteController::class, 'toggle'])->name('sites.toggle');
        Route::post('/sites/synchroniser', [SiteController::class, 'syncAll'])->middleware('throttle:2,1')->name('sites.sync-all');
        Route::post('/sites/{site}/synchroniser', [SiteController::class, 'sync'])->middleware('throttle:6,1')->name('sites.sync');
        Route::resource('sites', SiteController::class);

        Route::resource('clients', ClientController::class);

        Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
        Route::get('/incidents/{incident}', [IncidentController::class, 'show'])->name('incidents.show');
        Route::post('/incidents/{incident}/prise-en-charge', [IncidentController::class, 'acknowledge'])->name('incidents.acknowledge');

        Route::get('/controles', [CheckController::class, 'index'])->name('checks.index');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/canaux', [NotificationController::class, 'store'])->name('notifications.channels.store');
        Route::put('/notifications/canaux/{channel}/preferences', [NotificationController::class, 'updatePreference'])->name('notifications.channels.preferences');
        Route::patch('/notifications/canaux/{channel}', [NotificationController::class, 'toggle'])->name('notifications.channels.toggle');
        Route::delete('/notifications/canaux/{channel}', [NotificationController::class, 'destroy'])->name('notifications.channels.destroy');
        Route::post('/notifications/canaux/{channel}/test', [NotificationController::class, 'test'])->middleware('throttle:notification-test')->name('notifications.channels.test');
        Route::put('/notifications/parametres', [NotificationController::class, 'updateSettings'])->name('notifications.settings');

        Route::get('/abonnement', [SubscriptionController::class, 'show'])->name('subscription.show');
        Route::post('/abonnement/formule', [SubscriptionController::class, 'requestPlan'])->middleware('throttle:6,1')->name('subscription.request');
        Route::post('/abonnement/renouveler', [SubscriptionController::class, 'requestRenewal'])->middleware('throttle:6,1')->name('subscription.renew');
        Route::delete('/abonnement/demandes/{payment}', [SubscriptionController::class, 'cancelRequest'])->name('subscription.request.cancel');
        Route::post('/abonnement/paiements/{payment}/saspay', [SasPayController::class, 'pay'])->middleware('throttle:6,1')->name('subscription.saspay.pay');
        Route::get('/abonnement/paiements/{payment}/retour', [SasPayController::class, 'return'])->name('subscription.saspay.return');

        Route::get('/parametres', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/parametres/agence', [SettingsController::class, 'updateAgency'])->name('settings.agency');
        Route::put('/parametres/profil', [SettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::put('/parametres/mot-de-passe', [SettingsController::class, 'updatePassword'])->name('settings.password');
        Route::get('/parametres/securite', [SettingsController::class, 'security'])->name('settings.security');
        Route::delete('/parametres/sessions', [SettingsController::class, 'logoutOtherSessions'])->name('settings.sessions.destroy');

        Route::get('/parametres/equipe', [TeamController::class, 'index'])->name('team.index');
        Route::get('/parametres/equipe/ajouter', [TeamController::class, 'create'])->name('team.create');
        Route::post('/parametres/equipe', [TeamController::class, 'store'])->name('team.store');
        Route::get('/parametres/equipe/{member}/modifier', [TeamController::class, 'edit'])->name('team.edit');
        Route::put('/parametres/equipe/{member}', [TeamController::class, 'update'])->name('team.update');
        Route::patch('/parametres/equipe/{member}/statut', [TeamController::class, 'toggle'])->name('team.toggle');
        Route::post('/parametres/equipe/{member}/invitation', [TeamController::class, 'resendInvitation'])->name('team.invitation');
        Route::delete('/parametres/equipe/{member}', [TeamController::class, 'destroy'])->name('team.destroy');
    });
});
