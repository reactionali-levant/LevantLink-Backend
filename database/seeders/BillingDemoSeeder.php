<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\CustomerDeviceStatusEnum;
use App\Enums\CustomerTypeEnum;
use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\ServiceTypeEnum;
use App\Models\Classification\Classification;
use App\Models\Device\CustomerDevice;
use App\Models\Device\DeviceAccount;
use App\Models\Device\DeviceModel;
use App\Models\Device\DeviceType;
use App\Models\Invoice\Invoice;
use App\Models\ProviderBilling\ProviderBillingEntry;
use App\Models\ProviderBilling\ProviderInvoiceEvidence;
use App\Models\Region\Area;
use App\Models\Region\City;
use App\Models\Service\Service;
use App\Models\User\Customer;
use App\Models\User\User;
use App\Services\ProviderBilling\ProviderBillingAuthorizer;
use App\Services\ProviderBilling\ProviderInvoiceEvidenceService;
use App\Support\Billing\BillingCycle;
use App\Support\Billing\MoneyCents;
use App\Support\Billing\ProviderBillingBusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Spatie\Permission\Models\Permission;

final class BillingDemoSeeder extends Seeder
{
    private const EMAIL = 'billing-demo@example.test';

    public function run(): void
    {
        $today = ProviderBillingBusinessTime::day(CarbonImmutable::now());
        $firstDay = $today->startOfMonth();
        $earlierDay = $today->subDays(2)->max($firstDay);
        $month = $today->format('Y-m');

        [$operator, $password, $parents, $children, $entries] = DB::transaction(function () use ($today, $earlierDay, $month): array {
            $this->seedInvoiceReferences();
            [$operator, $password] = $this->demoOperator();

            $city = City::query()->firstOrCreate(['code' => 'BDEMO'], [
                'name' => ['ar' => 'مدينة تجريبية', 'en' => 'Billing Demo City'],
            ]);
            $area = Area::query()->firstOrCreate(['city_id' => $city->id, 'code' => 'B01'], [
                'name' => ['ar' => 'الحي التجريبي', 'en' => 'Billing Demo District'],
            ]);
            $type = DeviceType::query()->where('name->en', 'Billing Demo Terminal')->first()
                ?? DeviceType::query()->create(['name' => ['ar' => 'طرفية تجريبية', 'en' => 'Billing Demo Terminal']]);
            $model = DeviceModel::query()->firstOrCreate(['device_type_id' => $type->id], [
                'name' => ['ar' => 'طرفية اتصال تجريبية', 'en' => 'Billing Demo Standard Terminal'],
                'price' => '450.00',
            ]);

            $standard = $this->subscription('100 GB', '120.00');
            $priority = $this->subscription('250 GB', '175.50');
            $parents = collect();
            $children = collect();
            $entries = collect();

            $groups = [
                ['100', 'مديرية الخدمات - تجريبي', 'Demo Public Services', [
                    [1, 'مركز الصيانة الشمالي', $standard, '82.50', 'bg.91', $today],
                    [2, 'مركز العمليات الميدانية', $standard, '82.50', 'bg.91', $today],
                ]],
                ['200', 'مديرية الصحة - تجريبي', 'Demo Health Directorate', [
                    [3, 'مركز الرعاية الشرقية', $priority, '135.25', 'bg.92', $today],
                    [4, 'مركز الإسعاف الجنوبي', $standard, '96.00', 'bg.92', $earlierDay],
                ]],
                [null, null, null, [
                    [5, 'مكتب النور الهندسي - تجريبي', $priority, '135.25', 'bg.92', $earlierDay],
                ]],
            ];

            foreach ($groups as [$key, $arabicName, $name, $accounts]) {
                $classification = $key === null ? null : $this->classification($arabicName, $name);
                $group = collect();

                foreach ($accounts as [$number, $customerName, $service, $amount, $mailbox, $paidOn]) {
                    $account = $this->deviceAccount($number, $customerName, $area, $model, $classification, $service, $paidOn, $mailbox);
                    $invoice = $this->customerInvoice($account, $service, $paidOn, $month, $operator, $number, $classification === null);
                    $group->push($invoice);
                    $children->push($invoice);
                    $entries->push($this->providerPayment($account, $operator, $amount, $mailbox, $paidOn, $month, $number));
                }

                if ($classification !== null) {
                    $parents->push($this->parentInvoice($classification, $group, $today, $month, $key));
                }
            }

            return [$operator, $password, $parents, $children, $entries];
        });

        $days = $entries->map(fn (ProviderBillingEntry $entry): string => $entry->paid_on->toDateString())->unique()->sortDesc()->values();
        $this->command?->info('Demo operator: '.self::EMAIL);
        if ($password !== null) {
            $this->command?->line('Initial password: '.$password);
        }
        $this->command?->info('Parent invoice IDs: '.$parents->pluck('id')->implode(', '));
        $this->command?->info('Individual invoice IDs: '.$children->pluck('id')->implode(', '));
        $this->command?->info('Supplier payment days: '.$days->implode(', '));

        $evidenceDay = $days->first();
        $dayEntries = $entries->filter(fn (ProviderBillingEntry $entry): bool => $entry->paid_on->toDateString() === $evidenceDay);
        $total = $dayEntries->sum(fn (ProviderBillingEntry $entry): int => MoneyCents::fromDecimalString($entry->amount_usd));
        $this->sampleEvidence(
            $operator,
            CarbonImmutable::parse($evidenceDay, ProviderBillingBusinessTime::zone()),
            MoneyCents::toDecimalString($total),
        );
    }

    private function seedInvoiceReferences(): void
    {
        foreach (InvoiceTypeEnum::cases() as $type) {
            DB::table('invoice_types')->insertOrIgnore(['id' => $type->id(), 'name' => $type->value]);
        }
        foreach (InvoiceStatusEnum::cases() as $status) {
            DB::table('invoice_statuses')->insertOrIgnore(['id' => $status->id(), 'name' => $status->value]);
        }
    }

    private function demoOperator(): array
    {
        $operator = User::query()->where('email', self::EMAIL)->first();
        $password = null;
        if ($operator === null) {
            $password = Str::password(24);
            $operator = User::query()->create([
                'email' => self::EMAIL,
                'name' => 'Billing Demo Operator',
                'username' => 'billing_demo_operator',
                'mobile' => '0900999900',
                'password' => $password,
            ]);
        }

        $permissions = [
            'invoice-list',
            'invoices-export-excel',
            'classification-list',
            'customer-list',
            'provider-billing.view',
            'provider-billing.settle-day',
            'provider-billing.evidence.manage',
        ];
        $operator->givePermissionTo(array_map(
            fn (string $permission): Permission => Permission::findOrCreate($permission, 'api'),
            $permissions,
        ));

        return [$operator, $password];
    }

    private function classification(string $arabicName, string $name): Classification
    {
        return Classification::query()->where('name->en', $name)->first()
            ?? Classification::query()->create([
                'name' => ['ar' => $arabicName, 'en' => $name],
                'agency_structure' => Classification::AGENCIES_DIRECT,
                'balance' => '5000.00',
            ]);
    }

    private function subscription(string $label, string $price): Service
    {
        $name = 'Billing Demo '.$label;

        return Service::query()->where('name->en', $name)->first()
            ?? Service::query()->create([
                'name' => ['ar' => 'اشتراك تجريبي '.$label, 'en' => $name],
                'type' => ServiceTypeEnum::SUBSCRIPTION,
                'price' => $price,
            ]);
    }

    private function deviceAccount(
        int $number,
        string $name,
        Area $area,
        DeviceModel $model,
        ?Classification $classification,
        Service $service,
        CarbonImmutable $day,
        string $mailbox,
    ): DeviceAccount {
        $customer = Customer::query()->firstOrCreate(['email' => "billing-demo-{$number}@example.test"], [
            'full_name' => $name,
            'mobile' => sprintf('09009999%02d', $number),
            'area_id' => $area->id,
            'address' => 'عنوان تجريبي',
            'type' => $classification === null ? CustomerTypeEnum::COMPANY : CustomerTypeEnum::GOVERNMENT_AGENCY,
            'classification_id' => $classification?->id,
        ]);
        $device = CustomerDevice::query()->firstOrCreate(['serial_number' => "DEMO-SL-000{$number}"], [
            'customer_id' => $customer->id,
            'device_model_id' => $model->id,
            'status' => CustomerDeviceStatusEnum::APPROVED,
        ]);
        $account = DeviceAccount::query()->firstOrCreate(['customer_device_id' => $device->id], [
            'customer_id' => $customer->id,
            'account_number' => sprintf('99%06d', $number),
            'acc_number' => sprintf('ACC-990%04d', $number),
            'alameen_code' => sprintf('9900%04d', $number),
            'billing_account' => $mailbox,
            'status' => DeviceAccountsStatusEnum::ACTIVE,
            'join_date' => $day->subMonthsNoOverflow(3)->toDateString(),
            'expiry' => $day->addMonthNoOverflow(),
        ]);
        $account->deviceAccountServices()->firstOrCreate(
            ['subscription_id' => $service->id],
            ['is_base_service' => true],
        );

        return $account;
    }

    private function customerInvoice(
        DeviceAccount $account,
        Service $service,
        CarbonImmutable $day,
        string $month,
        User $operator,
        int $number,
        bool $paid,
    ): Invoice {
        $invoice = Invoice::query()->firstOrCreate(['note' => "[BILLING DEMO {$month}] Customer {$number}"], [
            'customer_id' => $account->customer_id,
            'device_account_id' => $account->id,
            'invoice_type_id' => InvoiceTypeEnum::MONTHLY_INVOICE->id(),
            'invoice_status_id' => ($paid ? InvoiceStatusEnum::PAID : InvoiceStatusEnum::PENDING)->id(),
            'total' => $service->price,
            'due_at' => $day->toDateString(),
            'paid_at' => $paid ? $day : null,
            'paid_by_id' => $paid ? $operator->id : null,
        ]);
        if ($invoice->wasRecentlyCreated) {
            $invoice->items()->create(['service_id' => $service->id, 'quantity' => 1, 'price' => $service->price]);
        }

        return $invoice;
    }

    private function parentInvoice(Classification $classification, Collection $children, CarbonImmutable $day, string $month, string $key): Invoice
    {
        $parent = Invoice::query()->firstOrCreate(['note' => "[BILLING DEMO {$month}] Group {$key}"], [
            'classification_id' => $classification->id,
            'invoice_type_id' => InvoiceTypeEnum::MONTHLY_INVOICE->id(),
            'invoice_status_id' => InvoiceStatusEnum::DUE->id(),
            'due_at' => $day->endOfMonth()->toDateString(),
            'total' => $children->sum('total'),
        ]);

        if ($parent->wasRecentlyCreated) {
            $lines = $children->flatMap(fn (Invoice $invoice) => $invoice->items)
                ->groupBy(fn ($item) => $item->service_id.':'.$item->price);
            foreach ($lines as $items) {
                $first = $items->first();
                $parent->items()->create([
                    'service_id' => $first->service_id,
                    'quantity' => $items->sum('quantity'),
                    'price' => $first->price,
                ]);
            }
            Invoice::query()->whereKey($children->pluck('id'))->update(['parent_id' => $parent->id]);
        }

        return $parent;
    }

    private function providerPayment(
        DeviceAccount $account,
        User $operator,
        string $amount,
        string $mailbox,
        CarbonImmutable $day,
        string $month,
        int $number,
    ): ProviderBillingEntry {
        $uuid = Uuid::uuid5(Uuid::NAMESPACE_URL, "starlink.test/billing-demo/{$month}/{$number}")->toString();
        $paidAt = ProviderBillingBusinessTime::forStorage($day->setTime(10, 15 + $number));

        return ProviderBillingEntry::query()->where('submission_uuid', $uuid)->first()
            ?? ProviderBillingEntry::query()->forceCreate([
                'submission_uuid' => $uuid,
                'public_id' => (string) Str::ulid(),
                'device_account_id' => $account->id,
                'acc_snapshot' => $account->acc_number,
                'billing_account' => $mailbox,
                'provider_billing_email' => $mailbox.'@example.test',
                'account_billing_account_snapshot' => $mailbox,
                'amount_usd' => $amount,
                'provider_amount' => $amount,
                'provider_currency' => 'USD',
                'billing_month' => $month,
                'paid_on' => $day->toDateString(),
                'provider_paid_at' => $paidAt,
                'due_date' => $day->toDateString(),
                'billing_due_date' => $day->toDateString(),
                'billing_period_month' => $month,
                'billing_period_state' => BillingCycle::RESOLVED,
                'billing_period_source' => BillingCycle::SOURCE_PROVIDER_CYCLE,
                'billing_cycle_next_boundary_on' => $day->addMonthNoOverflow()->toDateString(),
                'billing_day_of_month' => $day->day,
                'operation_type' => ProviderBillingEntry::OPERATION_BILLING_ACCOUNT,
                'supplier_note' => 'دفعة مورّد تجريبية لاختبار التسوية',
                'match_state' => ProviderBillingEntry::MATCHED,
                'recorded_by_user_id' => $operator->id,
                'recorded_at' => $paidAt,
            ]);
    }

    private function sampleEvidence(User $operator, CarbonImmutable $day, string $total): void
    {
        $filename = 'billing-demo-provider-invoice.png';
        if (ProviderInvoiceEvidence::query()->whereDate('evidence_date', $day->toDateString())
            ->where('uploaded_by_user_id', $operator->id)->where('original_name', $filename)->exists()) {
            return;
        }
        if (! function_exists('imagecreatetruecolor')) {
            $this->command?->warn('Enable PHP GD to add the optional demo invoice image.');

            return;
        }

        $stream = tmpfile();
        if ($stream === false) {
            throw new \RuntimeException('Could not create a temporary demo invoice image.');
        }

        $image = imagecreatetruecolor(560, 240);
        try {
            $white = imagecolorallocate($image, 255, 255, 255);
            $ink = imagecolorallocate($image, 24, 42, 63);
            $blue = imagecolorallocate($image, 20, 79, 108);
            imagefill($image, 0, 0, $white);
            imagefilledrectangle($image, 0, 0, 559, 55, $blue);
            imagestring($image, 5, 24, 19, 'DEMO SUPPLIER INVOICE', $white);
            imagestring($image, 5, 24, 86, 'Supplier payment date: '.$day->toDateString(), $ink);
            imagestring($image, 5, 24, 120, 'Reference: DEMO-'.$day->format('Ymd'), $ink);
            imagestring($image, 5, 24, 154, 'Demo supplier charges: USD '.$total, $ink);
            imagestring($image, 4, 24, 199, 'Sample evidence for testing only', $ink);

            if (! imagepng($image, $stream) || ! fflush($stream)) {
                throw new \RuntimeException('Could not write the demo invoice image.');
            }
            $file = new UploadedFile(stream_get_meta_data($stream)['uri'], $filename, 'image/png', null, true);
            $billingDay = app(ProviderBillingAuthorizer::class)->billingDayForDate($day);
            app(ProviderInvoiceEvidenceService::class)->store($operator, $day, $billingDay, $file);
        } finally {
            imagedestroy($image);
            fclose($stream);
        }
    }
}
