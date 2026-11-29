<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Repositories\Eloquent\Classification\ClassificationRepository;
use App\Repositories\Eloquent\Department\DepartmentRepository;
use App\Repositories\Eloquent\Device\CustomerDeviceRepository;
use App\Repositories\Eloquent\Device\DeviceAccountRepository;
use App\Repositories\Eloquent\Device\DeviceModelRepository;
use App\Repositories\Eloquent\Device\DeviceRepository;
use App\Repositories\Eloquent\Device\DeviceTypeRepository;
use App\Repositories\Eloquent\Invoice\InvoiceItemRepository;
use App\Repositories\Eloquent\Invoice\InvoiceRepository;
use App\Repositories\Eloquent\Order\OrderLogRepository;
use App\Repositories\Eloquent\Order\OrderPurchaseRepository;
use App\Repositories\Eloquent\Order\OrderRepository;
use App\Repositories\Eloquent\Order\OrderUpdateRepository;
use App\Repositories\Eloquent\Region\AreaRepository;
use App\Repositories\Eloquent\Region\CityRepository;
use App\Repositories\Eloquent\Service\ServiceRepository;
use App\Repositories\Eloquent\Supplier\SupplierBillAuditLogRepository;
use App\Repositories\Eloquent\Supplier\SupplierBillRepository;
use App\Repositories\Eloquent\Supplier\SupplierDailySettlementRepository;
use App\Repositories\Eloquent\User\CustomerRepository;
use App\Repositories\Eloquent\User\UserRepository;
use App\Repositories\Eloquent\Ticket\TicketCategoryRepository;
use App\Repositories\Eloquent\Ticket\TicketEventRepository;
use App\Repositories\Eloquent\Ticket\TicketRepository;
use App\Repositories\Eloquent\Ticket\TicketSubCategoryRepository;
use App\Repositories\Eloquent\Ticket\TicketSubscriberRepository;
use App\Repositories\Eloquent\Transaction\TransactionRepository;
use App\Repositories\Eloquent\Warehouse\WarehouseRepository;
use App\Repositories\Interfaces\Classification\ClassificationInterface;
use App\Repositories\Interfaces\Department\DepartmentInterface;
use App\Repositories\Interfaces\Device\CustomerDeviceInterface;
use App\Repositories\Interfaces\Device\DeviceAccountInterface;
use App\Repositories\Interfaces\Device\DeviceInterface;
use App\Repositories\Interfaces\Device\DeviceModelInterface;
use App\Repositories\Interfaces\Device\DeviceTypeInterface;
use App\Repositories\Interfaces\Invoice\InvoiceInterface;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\Order\OrderLogInterface;
use App\Repositories\Interfaces\Order\OrderPurchaseInterface;
use App\Repositories\Interfaces\Order\OrderUpdateInterface;
use App\Repositories\Interfaces\Region\AreaInterface;
use App\Repositories\Interfaces\Region\CityInterface;
use App\Repositories\Interfaces\Service\ServiceInterface;
use App\Repositories\Interfaces\Supplier\SupplierBillAuditLogInterface;
use App\Repositories\Interfaces\Supplier\SupplierBillInterface;
use App\Repositories\Interfaces\Supplier\SupplierDailySettlementInterface;
use App\Repositories\Interfaces\Ticket\TicketCategoryInterface;
use App\Repositories\Interfaces\Ticket\TicketEventInterface;
use App\Repositories\Interfaces\Ticket\TicketInterface;
use App\Repositories\Interfaces\Ticket\TicketSubCategoryInterface;
use App\Repositories\Interfaces\Ticket\TicketSubscriberInterface;
use App\Repositories\Interfaces\Transaction\TransactionInterface;
use App\Repositories\Interfaces\User\CustomerInterface;
use App\Repositories\Interfaces\User\UserInterface;
use App\Repositories\Interfaces\Warehouse\WarehouseInterface;
use Illuminate\Support\ServiceProvider;
use App\Services\StarlinkMail\Mailbox\Contracts\MailboxReaderContract;
use App\Services\StarlinkMail\Mailbox\Native\NativeImapMailboxReader;
use App\Services\StarlinkMail\Services\MailCodeService;
use App\Services\StarlinkMail\Services\PasswordResetMailService;
use App\Services\StarlinkMail\Services\ResetLinkExtractor;
use App\Services\StarlinkMail\Services\ResetLinkRoute;
use App\Services\StarlinkMail\Services\VerificationCodeExtractor;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(DepartmentInterface::class, DepartmentRepository::class);
        $this->app->bind(ClassificationInterface::class, ClassificationRepository::class);
        $this->app->bind(AreaInterface::class, AreaRepository::class);
        $this->app->bind(CityInterface::class, CityRepository::class);
        $this->app->bind(CustomerInterface::class, CustomerRepository::class);
        $this->app->bind(ServiceInterface::class, ServiceRepository::class);
        $this->app->bind(DeviceInterface::class, DeviceRepository::class);
        $this->app->bind(DeviceAccountInterface::class, DeviceAccountRepository::class);
        $this->app->bind(CustomerDeviceInterface::class, CustomerDeviceRepository::class);
        $this->app->bind(InvoiceInterface::class, InvoiceRepository::class);
        $this->app->bind(InvoiceItemInterface::class, InvoiceItemRepository::class);
        $this->app->bind(OrderInterface::class, OrderRepository::class);
        $this->app->bind(OrderLogInterface::class, OrderLogRepository::class);
        $this->app->bind(OrderUpdateInterface::class, OrderUpdateRepository::class);
        $this->app->bind(OrderPurchaseInterface::class, OrderPurchaseRepository::class);
        $this->app->bind(WarehouseInterface::class, WarehouseRepository::class);
        $this->app->bind(DeviceModelInterface::class, DeviceModelRepository::class);
        $this->app->bind(DeviceTypeInterface::class, DeviceTypeRepository::class);
        $this->app->bind(TicketInterface::class, TicketRepository::class);
        $this->app->bind(TicketSubscriberInterface::class, TicketSubscriberRepository::class);
        $this->app->bind(TicketEventInterface::class, TicketEventRepository::class);
        $this->app->bind(TicketCategoryInterface::class, TicketCategoryRepository::class);
        $this->app->bind(TicketSubCategoryInterface::class, TicketSubCategoryRepository::class);
        $this->app->bind(TransactionInterface::class, TransactionRepository::class);
        $this->app->bind(SupplierBillAuditLogInterface::class, SupplierBillAuditLogRepository::class);
        $this->app->bind(SupplierBillInterface::class, SupplierBillRepository::class);
        $this->app->bind(SupplierDailySettlementInterface::class, SupplierDailySettlementRepository::class);

        $this->app->bind(MailboxReaderContract::class, NativeImapMailboxReader::class);
        $this->app->singleton(MailCodeService::class, fn ($app) => new MailCodeService(
            config('starlink_extension.imap'),
            new VerificationCodeExtractor([
                'sender_keywords' => ['starlink'],
                'subject_keywords' => ['starlink', 'verification', 'رمز'],
                'code_pattern' => '/\b(\d{6})\b/',
            ]),
            $app,
        ));
        $this->app->singleton(PasswordResetMailService::class, fn ($app) => new PasswordResetMailService(
            config('starlink_extension.imap'),
            [
                'sender_keywords' => ['starlink'],
                'subject_keywords' => ['reset', 'password', 'تعيين', 'كلمة المرور'],
            ],
            new ResetLinkExtractor(
                ['starlink.com', 'www.starlink.com'],
                ResetLinkRoute::fromPaths('/auth/set-password', '/api/notifications'),
            ),
            $app,
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('starlink-extension-mail', static function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->user()?->getAuthIdentifier() ?? $request->ip());
        });
        RateLimiter::for('starlink-extension-operations', static function (Request $request): Limit {
            return Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?? $request->ip());
        });
        RateLimiter::for('starlink-extension-report', static function (Request $request): Limit {
            return Limit::perMinute(6)->by($request->user()?->getAuthIdentifier() ?? $request->ip());
        });
        RateLimiter::for('starlink-provider-billing', static function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?: $request->ip();

            return Limit::perMinute(30)->by('starlink-pb:'.$key);
        });
        //
    }
}
