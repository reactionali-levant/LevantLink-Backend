<?php

declare(strict_types=1);

use App\Http\Controllers\ExcelLab\ExcelLabController;
use App\Http\Controllers\Starlink\BillingAccountReservationsController;
use App\Http\Controllers\Starlink\IntakeController;
use App\Http\Controllers\Starlink\OperationsController;
use App\Http\Controllers\Starlink\ProviderBillingCaptureController;
use App\Http\Controllers\Starlink\ProviderBillingDailyController;
use App\Http\Controllers\Starlink\ProviderBillingReviewController;
use App\Http\Controllers\Starlink\StarlinkCodeController;
use App\Http\Controllers\Telegram\TelegramAccountLookupController;
use App\Platform\Tokens\Services\PairingService;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Starlink extension / provider-billing API surface
|--------------------------------------------------------------------------
|
| Bearer tokens from /api/platform/pairing/exchange. Auth is the
| `token.ability` middleware (Sanctum personal access tokens), not Passport.
|
*/

Route::prefix('starlink')->group(function () {
    Route::prefix('provider-billing')->middleware([
        'token.ability:'.PairingService::PROVIDER_BILLING_ABILITY.',strict',
        'throttle:starlink-provider-billing',
    ])->group(function () {
        Route::post('/context', [ProviderBillingCaptureController::class, 'context'])
            ->name('starlink.provider-billing.context');
        Route::post('/entries', [ProviderBillingCaptureController::class, 'store'])
            ->name('starlink.provider-billing.entries');
        Route::post('/daily-summary', [ProviderBillingDailyController::class, 'summary'])
            ->name('starlink.provider-billing.daily-summary');
        Route::post('/evidence', [ProviderBillingDailyController::class, 'upload'])
            ->name('starlink.provider-billing.evidence');
        Route::post('/review', [ProviderBillingReviewController::class, 'index'])
            ->name('starlink.provider-billing.review');
        Route::post('/entries/{entry}/cycle-proposal', [ProviderBillingReviewController::class, 'cycleProposal'])
            ->name('starlink.provider-billing.cycle-proposal');
        Route::post('/entries/{entry}/cycle-corrections', [ProviderBillingReviewController::class, 'cycleCorrection'])
            ->name('starlink.provider-billing.cycle-corrections');
    });

    Route::prefix('billing-account')->middleware([
        'token.ability:'.PairingService::OPERATIONS_ABILITY.',strict,starlink-operations.use',
        'throttle:starlink-extension-operations',
    ])->group(function () {
        Route::post('/verify', [BillingAccountReservationsController::class, 'verify'])
            ->name('starlink.billing-account.verify');
        Route::post('/reservations', [BillingAccountReservationsController::class, 'store'])
            ->name('starlink.billing-account.reservations.store');
        Route::post('/reservations/{reservation}/commit', [BillingAccountReservationsController::class, 'commit'])
            ->name('starlink.billing-account.reservations.commit');
        Route::delete('/reservations/{reservation}', [BillingAccountReservationsController::class, 'destroy'])
            ->name('starlink.billing-account.reservations.destroy');
    });

    Route::get('/operations/capabilities', [OperationsController::class, 'capabilities'])
        ->middleware('token.ability:'.PairingService::TOKEN_ABILITY.',strict')
        ->name('starlink.operations.capabilities');

    Route::prefix('operations')->middleware([
        'token.ability:'.PairingService::OPERATIONS_ABILITY.',strict,starlink-operations.use',
        'throttle:starlink-extension-operations',
    ])->group(function () {
        Route::post('/provider-products/catalog-capture', [OperationsController::class, 'captureProducts'])
            ->name('starlink.operations.provider-products.catalog-capture');
        Route::post('/report', [OperationsController::class, 'report'])
            ->middleware('throttle:starlink-extension-report')
            ->name('starlink.operations.report');
        Route::post('/provider-sync', [OperationsController::class, 'providerSync'])
            ->name('starlink.operations.provider-sync');
        Route::post('/events', [OperationsController::class, 'events'])
            ->name('starlink.operations.events');
        Route::post('/account-context', [OperationsController::class, 'accountContext'])
            ->name('starlink.operations.account-context');
        Route::post('/plan-change/executions', [OperationsController::class, 'planChangeExecutions'])
            ->name('starlink.operations.plan-change.executions');
        Route::post('/plan-change/executions/{execution}/result', [OperationsController::class, 'planChangeResult'])
            ->name('starlink.operations.plan-change.result');
    });

    Route::middleware([
        'token.ability:'.PairingService::TOKEN_ABILITY.',strict',
        'throttle:starlink-extension-mail',
    ])->group(function () {
        Route::post('/latest-code', [StarlinkCodeController::class, 'latestCode'])
            ->name('starlink.latest-code');
        Route::post('/fetch-reset-link', [StarlinkCodeController::class, 'fetchResetLink'])
            ->name('starlink.fetch-reset-link');
    });

    Route::prefix('intake')->middleware(
        'token.ability:'.PairingService::INTAKE_READ_ABILITY.',strict',
    )->group(function () {
        Route::get('/requests', [IntakeController::class, 'index'])
            ->name('starlink.intake.requests.index');
        Route::get('/requests/{id}', [IntakeController::class, 'show'])
            ->name('starlink.intake.requests.show');

        Route::middleware('token.ability:'.PairingService::INTAKE_OPERATE_ABILITY.',strict')->group(function () {
            Route::post('/requests', [IntakeController::class, 'store'])
                ->name('starlink.intake.requests.store');
            Route::post('/requests/{id}/claim', [IntakeController::class, 'claim'])
                ->name('starlink.intake.requests.claim');
            Route::post('/requests/{id}/supplier-handoff', [IntakeController::class, 'supplierHandoff'])
                ->name('starlink.intake.requests.supplier-handoff');
            Route::post('/requests/{id}/supplier-handoff/withdraw', [IntakeController::class, 'withdraw'])
                ->name('starlink.intake.requests.supplier-handoff.withdraw');
            Route::post('/requests/{id}/convert', [IntakeController::class, 'convert'])
                ->name('starlink.intake.requests.convert');
            Route::post('/requests/{id}/complete', [IntakeController::class, 'complete'])
                ->name('starlink.intake.requests.complete');
        });
    });
});

Route::prefix('telegram-account-lookup')->group(function () {
    Route::get('/health', [TelegramAccountLookupController::class, 'health'])
        ->name('telegram-account-lookup.health');
    Route::post('/telegram/webhook', [TelegramAccountLookupController::class, 'webhook'])
        ->name('telegram-account-lookup.webhook');
});

Route::prefix('excel-lab')->group(function () {
    Route::any('/{any?}', [ExcelLabController::class, 'disabled'])
        ->where('any', '.*')
        ->name('excel-lab.disabled');
});
