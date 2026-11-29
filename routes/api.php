<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Classification\ClassificationController;
use App\Http\Controllers\DashBoard\DashBoardController;
use App\Http\Controllers\Department\DepartmentController;
use App\Http\Controllers\Device\CustomerDeviceController;
use App\Http\Controllers\Device\DeviceAccountController;
use App\Http\Controllers\Device\DeviceController;
use App\Http\Controllers\Device\DeviceModelController;
use App\Http\Controllers\Device\DeviceTypeController;
use App\Http\Controllers\Invoice\InvoiceController;
use App\Http\Controllers\Order\OrderController;
use App\Http\Controllers\Region\AreaController;
use App\Http\Controllers\Region\CityController;
use App\Http\Controllers\Reports\ReportsController;
use App\Http\Controllers\Service\ServiceController;
use App\Http\Controllers\Supplier\SupplierBillAttachmentController;
use App\Http\Controllers\Supplier\SupplierBillController;
use App\Http\Controllers\Supplier\SupplierBillingController;
use App\Http\Controllers\Supplier\SupplierDailySettlementController;
use App\Http\Controllers\Supplier\SupplierExtensionController;
use App\Http\Controllers\Starlink\LevantOpsDownloadController;
use App\Http\Controllers\Ticket\TicketCategoryController;
use App\Http\Controllers\Ticket\TicketController;
use App\Http\Controllers\User\CustomerController;
use App\Http\Controllers\User\UserController;
use App\Http\Controllers\Warehouse\WarehouseController;
use App\Platform\Tokens\Controllers\PairingController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

/*
| Extension pairing exchange — public, throttled inside the controller.
| Start lives behind auth:api below.
*/
Route::post('/platform/pairing/exchange', [PairingController::class, 'exchange'])
    ->name('platform.api.pairing.exchange');

Route::middleware('auth:api')->group(function () {
    Route::controller(AuthController::class)->group(function () {
        Route::post('/logout', 'logout');
        Route::get('/me', 'me');
    });

    Route::post('/platform/pairing', [PairingController::class, 'start'])
        ->name('platform.api.pairing.start');

    Route::get('/platform/extension-tokens', [PairingController::class, 'devices']);
    Route::delete('/platform/extension-tokens/{token}', [PairingController::class, 'revoke'])->whereNumber('token');
    Route::get('/platform/extensions/levant-ops/download', LevantOpsDownloadController::class)
        ->middleware('throttle:10,1');

    Route::prefix('dashboard')->controller(DashBoardController::class)->group(function () {
        Route::get('/stats', 'stats')->middleware('permission:dashboard-stats');
        Route::get('/warehouses-devices-count', 'getDevicesCountPerWarehouse');
    });

    Route::prefix('users')->controller(UserController::class)->group(function () {
        Route::put('/change-password', 'changeMyPassword');
        Route::get('/roles', 'indexRoles')->middleware('permission:role-list');
        Route::get('/roles/{id}', 'showRole')->whereNumber('id')->middleware('permission:role-list');
        Route::post('/role', 'storeRole')->middleware('permission:role-create');
        Route::put('/roles/{id}/permissions', 'updateRolePermissions')->whereNumber('id')->middleware('permission:permission-edit');
        Route::get('/permissions', 'indexPermissions')->middleware('permission:permission-list');
        Route::get('/', 'index')->middleware('permission:user-list');
        Route::post('/', 'store')->middleware('permission:user-create');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:user-list');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:user-edit');
        Route::patch('/{id}/status/{status}', 'changeUserStatus')->whereNumber('id')->middleware('permission:user-edit');
        Route::patch('/{id}/password', 'updatePassword')->whereNumber('id')->middleware('permission:user-edit');
        Route::delete('/{id}', 'deleteUser')->whereNumber('id')->middleware('permission:user-delete');
        Route::put('/{id}/roles', 'syncRoles')->whereNumber('id')->middleware('permission:role-assign');
        Route::delete('/{id}/roles/{role}', 'removeRole')->whereNumber('id')->middleware('permission:role-remove');
    });

    Route::prefix('areas')->controller(AreaController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:area-list');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:area-list');
        Route::post('/', 'store')->middleware('permission:area-create');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:area-edit');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:area-delete');
    });

    Route::prefix('cities')->controller(CityController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:city-list');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:city-list');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:city-edit');
    });

    Route::prefix('departments')->controller(DepartmentController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:department-list');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:department-list');
        Route::post('/', 'store')->middleware('permission:department-create');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:department-edit');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:department-delete');
    });

    Route::prefix('classifications')->controller(ClassificationController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:classification-list');
        Route::get('/register-classifications', 'registerClassifications')->middleware('permission:classification-list');
        Route::get('/{id}/customers', 'getCustomers')->whereNumber('id')->middleware('permission:classification-list');
        Route::get('/{id}/agencies', 'getCustomers')->whereNumber('id')
            ->middleware('permission:classification-list')->name('classifications.agencies');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:classification-list');
        Route::post('/', 'store')->middleware('permission:classification-create');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:classification-edit');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:classification-delete');
        Route::post('/{classification}/recharge', 'recharge')->whereNumber('classification')->middleware('permission:classification-recharge-balance');
        Route::get('/{id}/transactions', 'getTransactions')->whereNumber('id');
        //            ->middleware('permission:transactions-list-by-classification_id');
        Route::get('/{id}/invoices', 'getInvoices')->whereNumber('id');
        Route::get('/{classification}/agency-invoices', 'getAgencyInvoices')->whereNumber('classification')
            ->middleware(['permission:classification-list', 'permission:invoice-list']);
        //            ->middleware('permission:invoices-list-by-classification_id');
        Route::post('/{id}/withdraw', 'withdraw')->whereNumber('id')->middleware('permission:classification-withdraw');
    });

    Route::get('/classifications/{classification}/orders', [OrderController::class, 'forClassification'])
        ->whereNumber('classification')->middleware(['permission:classification-list', 'permission:order-list']);
    Route::get('/classifications/{classification}/order-agencies', [OrderController::class, 'classificationAgencyOptions'])
        ->whereNumber('classification')->middleware(['permission:classification-list', 'permission:order-create']);

    Route::prefix('customers')->controller(CustomerController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:customer-list');
        Route::get('/search', 'search')->middleware('permission:customer-list');
        Route::post('/new-registration', 'newRegistration')->middleware('permission:customer-create');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:customer-list');
        Route::post('/', 'store')->middleware('permission:customer-create');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:customer-edit');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:customer-delete');
        Route::get('/{customerId}/orders', 'getOrders')->whereNumber('customerId')->middleware('permission:customer-orders');
        Route::get('/{customerId}/tickets', 'getTickets')->whereNumber('customerId')->middleware('permission:ticket-list');
        Route::post('/{customer}/recharge', 'recharge')->whereNumber('customer')->middleware('permission:customer-recharge-balance');
        Route::get('/types', 'customerTypes');
    });

    Route::prefix('tickets')->group(function () {
        Route::controller(TicketCategoryController::class)->group(function () {
            Route::get('/categories', 'index')->middleware('permission:ticket-list');
            Route::get('/categories/{id}', 'show')->whereNumber('id')->middleware('permission:ticket-category-list');
            Route::post('/categories', 'store')->middleware('permission:ticket-category-create');
            Route::put('/categories/{id}', 'update')->whereNumber('id')->middleware('permission:ticket-category-edit');
            Route::delete('/categories/{id}', 'destroy')->whereNumber('id')->middleware('permission:ticket-category-delete');
            Route::get('/sub-categories', 'subCategories')->middleware('permission:ticket-list');
            Route::get('/categories/{id}/sub-categories', 'subCategoriesByCategory')->whereNumber('id')->middleware('permission:ticket-list');
            Route::post('/sub-categories', 'storeSubCategory')->middleware('permission:ticket-category-create');
            Route::put('/sub-categories/{id}', 'updateSubCategory')->whereNumber('id')->middleware('permission:ticket-category-edit');
            Route::delete('/sub-categories/{id}', 'destroySubCategory')->whereNumber('id')->middleware('permission:ticket-category-delete');
            Route::get('/sub-categories/{id}', 'showSubCategory')->whereNumber('id')->middleware('permission:ticket-category-list');
        });

        Route::controller(TicketController::class)->group(function () {
            Route::get('/', 'index')->middleware('permission:ticket-list');
            Route::get('/my-tickets', 'myTickets')->middleware('permission:ticket-list');
            Route::get('/subscribed-to', 'subscribedTo')->middleware('permission:ticket-list');
            Route::post('/', 'store')->middleware('permission:ticket-create');
            Route::post('/close', 'close')->middleware('permission:ticket-edit');
            Route::post('/forward', 'forward')->middleware('permission:ticket-edit');
            Route::post('/assign', 'assign')->middleware('permission:ticket-edit');
            Route::post('/add-comment', 'addComment')->middleware('permission:ticket-edit');
            Route::post('/reopen', 'reopen')->middleware('permission:ticket-edit');
            Route::post('/add-subscriber', 'addSubscriber')->middleware('permission:ticket-edit');
            Route::post('/{id}/unsubscribe', 'unsubscribe')->whereNumber('id')->middleware('permission:ticket-list');
            Route::get('/{id}/forward-departments', 'departmentsForTicket')->whereNumber('id')->middleware('permission:ticket-list');
            Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:ticket-list');
        });
    });

    Route::prefix('services')->controller(ServiceController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:service-list');
        Route::get('/search/{search}', 'search')->middleware('permission:service-list');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:service-list');
        Route::post('/', 'store')->middleware('permission:service-create');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:service-edit');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:service-delete');
    });

    Route::prefix('customer-devices')->controller(CustomerDeviceController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/old-devices', 'getOldDevicesList')->middleware('permission:customer-device-list');
        //            ->middleware('permission:customer-device-list');
    });

    Route::prefix('devices')->controller(DeviceController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:device-list');
        Route::post('/', 'store')->middleware('permission:device-create');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:device-list');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:device-edit');
        Route::post('/bulk', 'storeBulk')->middleware('permission:device-create');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:device-delete');
        Route::get('/old-devices', 'getOldDevicesList')->middleware('permission:device-list');
    });

    Route::prefix('device-accounts')->controller(DeviceAccountController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:device-account-list');
        Route::post('/assign', 'assignToCustomer')->middleware('permission:device-account-assign');
        Route::post('/billing-reservations/{publicId}/commit', 'commitMailbox')->middleware('permission:device-account-assign');
        Route::delete('/billing-reservations/{publicId}', 'releaseMailbox')->middleware('permission:device-account-assign');
        Route::post('/{id}/billing-reservation', 'reserveMailbox')->whereNumber('id')->middleware('permission:device-account-assign');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:device-account-list');
        Route::patch('/{id}/acc-number', 'updateAccNumber')->whereNumber('id')->middleware('permission:device-account-assign');
        Route::patch('/{id}/alameen-code', 'updateAlameenCode')->whereNumber('id')->middleware('permission:device-account-assign');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:device-account-delete');
        Route::get('/{accountId}/orders', 'getOrders')->whereNumber('accountId')->middleware('permission:device-account-orders');
        Route::get('/{accountId}/invoices', 'getInvoices')->whereNumber('accountId')->middleware('permission:device-account-invoices');
    });

    Route::prefix('invoices')->controller(InvoiceController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:invoice-list');
        Route::get('/paymentWays', 'getAllPaymentWays')->middleware('permission:payment-way-list');
        Route::get('/customer/{customerId}', 'getInvoiceByCustomer')->whereNumber('customerId')->middleware('permission:invoice-list');
        Route::get('/customer/{customerId}/transactions', 'getTransactionByCustomer')->whereNumber('customerId')->middleware('permission:transaction-list');
        Route::get('/parent/{parentId}', 'getByParentId')->whereNumber('parentId')->middleware('permission:invoice-list');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:invoice-list');
        Route::post('/{id}/pay', 'payInvoice')->whereNumber('id')->middleware('permission:invoice-pay');
        Route::post('/{id}/add-discount', 'addDiscount')->whereNumber('id')->middleware('permission:add-discount');
        Route::get('/export/excel', 'exportExcel')->middleware('permission:invoices-export-excel');
        Route::get('/transactions/export/excel', 'export')->middleware('permission:transactions-export-excel');
        Route::get('/export/download-report', 'exportBiMonthly')->middleware('permission:invoices-export-excel');
        Route::post('/import', 'import')->middleware('permission:invoices-import-excel');
    });

    Route::prefix('orders')->controller(OrderController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:order-list');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:order-list');
        Route::post('/add-device-order', 'addDeviceOrder')->middleware('permission:order-create');
        Route::post('/{id}/step-forward', 'stepForward')->whereNumber('id')->middleware('permission:order-edit');
        Route::post('/create-purchase-order', 'createPurchaseOrder')->middleware('permission:order-create');
        Route::post('/add-customer-device-by-order', 'addCustomerDeviceByOrder')->middleware('permission:customer-device-create');
        Route::post('/add-bulk-customer-devices-by-order', 'addBulkCustomerDevicesByOrder')->middleware('permission:customer-device-create');
        Route::post('/{id}/cancel', 'cancelOrder')->whereNumber('id')->middleware('permission:order-cancel');
        Route::post('/activate-device', 'activateDevice')->middleware('permission:order-create');
        Route::post('/activate-external-device', 'activateExternalDevice')->middleware('permission:order-create');
        Route::post('/terminate', 'terminateDevice')->middleware('permission:order-terminate');
        Route::post('/suspend', 'createSuspendOrder')->middleware('permission:order-suspend');
        Route::post('/reactivate', 'createReactivationOrder')->middleware('permission:order-activate');
        Route::post('/installation', 'createInstallationOrder')->middleware('permission:order-installation');
        Route::post('/change-subscription', 'createChangeSubscriptionOrder')->middleware('permission:order-create');

        Route::get('/statuses', 'orderStatuses');
        Route::get('/types', 'orderTypes');
    });

    Route::prefix('warehouses')->controller(WarehouseController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:warehouse-list');
        Route::get('/{id}/devices', 'devices')->whereNumber('id')->middleware('permission:warehouse-list');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:warehouse-list');
        Route::post('/', 'store')->middleware('permission:warehouse-create');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:warehouse-edit');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:warehouse-delete');
    });

    Route::prefix('device-types')->controller(DeviceTypeController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:device-type-list');
        Route::post('/', 'store')->middleware('permission:device-type-create');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:device-type-list');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:device-type-edit');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:device-type-delete');
    });

    Route::prefix('device-models')->controller(DeviceModelController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:device-model-list');
        Route::post('/', 'store')->middleware('permission:device-model-create');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:device-model-list');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:device-model-edit');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:device-model-delete');
    });

    Route::prefix('reports')->controller(ReportsController::class)->group(function () {
        Route::get('/devices-stats', 'devicesStats')->middleware('permission:reports-devices-stats');
        Route::get('/orders-stats', 'ordersStats')->middleware('permission:reports-orders-stats');
        Route::get('/services-stats', 'servicesStats')->middleware('permission:reports-services-stats');
    });

    /*
     * Legacy supplier_bills ledger — unchanged. New provider_billing_* domain
     * is under /api/accounts/provider-billing/* below.
     */
    Route::prefix('supplier-billing')->controller(SupplierBillingController::class)->group(function () {
        Route::get('/summary', 'summary')->middleware('permission:supplier-bills-list');
        Route::get('/entries', 'entries')->middleware('permission:supplier-bills-list');
        Route::get('/daily', 'daily')->middleware('permission:supplier-bills-list');
        Route::get('/bucket', 'bucket')->middleware('permission:supplier-bills-list');
        Route::get('/export', 'export')->middleware('permission:supplier-bills-list');
        Route::post('/entries/{id}/corrections', 'correct')->whereNumber('id')->middleware('permission:supplier-bills-edit');
        Route::delete('/entries/{id}', 'destroy')->whereNumber('id')->middleware('permission:supplier-bills-delete');
        Route::post('/days/{date}/settle', 'settle')->where('date', '\d{4}-\d{2}-\d{2}')->middleware('permission:daily-settlement-mark-as-settled');
        Route::post('/days/{date}/revert', 'revert')->where('date', '\d{4}-\d{2}-\d{2}')->middleware('permission:daily-settlement-mark-as-settled');
        Route::post('/days/{date}/evidence', 'uploadEvidence')->where('date', '\d{4}-\d{2}-\d{2}')->middleware('permission:add-bills-attachment');
        Route::delete('/evidence/{id}', 'withdrawEvidence')->whereNumber('id')->middleware('permission:delete-bills-attachment');
    });

    Route::prefix('accounts/provider-billing')
        ->group(function () {
            Route::controller(\App\Http\Controllers\Accounts\ProviderBillingLedgerController::class)->group(function () {
                Route::get('/entries', 'index')->middleware('permission:provider-billing.view|provider-billing.capture');
                Route::get('/summary', 'summary')->middleware('permission:provider-billing.view|provider-billing.capture');
                Route::get('/daily', 'daily')->middleware('permission:provider-billing.view|provider-billing.capture');
                Route::get('/daily/entries', 'dailyEntries')->middleware('permission:provider-billing.view|provider-billing.capture');
                Route::get('/export', 'export')->middleware('permission:provider-billing.view|provider-billing.capture');
                Route::post('/entries/{entry}/corrections', 'correct')->middleware('permission:provider-billing.correct');
                Route::post('/entries/{entry}/full-corrections', 'correctFully')->middleware('permission:provider-billing.correct-full|provider-billing.correct');
                Route::delete('/entries/{entry}', 'destroy')->middleware('permission:provider-billing.delete');
                Route::post('/days/{date}/settle', 'settle')->where('date', '\d{4}-\d{2}-\d{2}')->middleware('permission:provider-billing.settle-day');
                Route::post('/days/{date}/revert', 'revert')->where('date', '\d{4}-\d{2}-\d{2}')->middleware('permission:provider-billing.settle-day');
                Route::post('/days/{date}/settlement', 'settle')->where('date', '\d{4}-\d{2}-\d{2}')->middleware('permission:provider-billing.settle-day');
                Route::post('/days/{date}/settlement/revert', 'revert')->where('date', '\d{4}-\d{2}-\d{2}')->middleware('permission:provider-billing.settle-day');
                Route::post('/days/{date}/evidence', 'uploadEvidence')->where('date', '\d{4}-\d{2}-\d{2}')->middleware('permission:provider-billing.evidence.manage');
            });

            Route::controller(\App\Http\Controllers\Accounts\ProviderInvoiceEvidenceController::class)->group(function () {
                Route::get('/evidence', 'index');
                Route::get('/evidence-archive', 'archive')->middleware('throttle:6,1');
                Route::get('/evidence/{evidence}/file', 'download')->middleware('throttle:60,1');
                Route::post('/evidence', 'store');
                Route::post('/evidence/{evidence}/withdraw', 'withdraw');
            });

            Route::controller(\App\Http\Controllers\Accounts\ProviderBillingInvoiceController::class)->group(function () {
                Route::get('/invoice-settings', 'settings')->middleware('permission:provider-billing.invoice-settings|provider-billing.view');
                Route::post('/invoice-settings', 'updateSettings')->middleware('permission:provider-billing.invoice-settings');
                Route::post('/invoices', 'store')->middleware('permission:provider-billing.view');
                Route::get('/invoices', 'show')->middleware('permission:provider-billing.view');
                Route::get('/invoices/{batch}/download', 'download')->whereNumber('batch')->middleware('permission:provider-billing.view');
            });
        });

    Route::prefix('suppliers')->controller(SupplierBillController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:supplier-bills-list');
        Route::post('/', 'store')->middleware('permission:supplier-bills-create');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:supplier-bills-list');
        Route::put('/{id}', 'update')->whereNumber('id')->middleware('permission:supplier-bills-edit');
        Route::post('/{id}/rollback', 'rollback')->whereNumber('id')->middleware('permission:supplier-bills-rollback');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:supplier-bills-delete');
    });

    Route::prefix('daily-settlement')->controller(SupplierDailySettlementController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:daily-settlement-list');
        Route::post('/', 'store')->middleware('permission:daily-settlement-create');
        Route::get('/{id}', 'show')->whereNumber('id')->middleware('permission:daily-settlement-list');
        Route::put('/{id}', 'markAsSettled')->whereNumber('id')->middleware('permission:daily-settlement-mark-as-settled');
    });

    Route::prefix('supplier/extension')->controller(SupplierExtensionController::class)->group(function () {
        Route::get('/validate-account', 'validateAccount')->middleware('permission:validate-account');
        Route::post('/records', 'storeRecord')->middleware('permission:store-record');
        Route::get('/daily-summary', 'dailySummary')->middleware('permission:daily-summary');
    });

    Route::prefix('bills/attachments')->controller(SupplierBillAttachmentController::class)->group(function () {
        Route::post('/', 'store')->middleware('permission:add-bills-attachment');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('permission:delete-bills-attachment');
    });
});
