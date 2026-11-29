<?php

namespace App\Services\User;

use App\Enums\CustomerRegistrationDeviceEnum;
use App\Models\Order\Order;
use App\Models\User\Customer;
use App\Services\Order\OrderService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CustomerRegistrationService
{
    public function __construct(
        protected CustomerService $customerService,
        protected OrderService $orderService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{customer: Customer, order: Order|null}
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $deviceOption = CustomerRegistrationDeviceEnum::from($data['device']);

            $customer = $this->customerService->create([
                'full_name' => $data['full_name'],
                'email' => $data['email'] ?? null,
                'mobile' => $data['mobile'] ?? null,
                'area_id' => $data['area_id'],
                'address' => $data['address'] ?? null,
                'type' => $data['type'],
                'classification_id' => $data['classification_id'] ?? null,
            ]);

            if (! $customer instanceof Customer) {
                throw new RuntimeException(__('customer.failed_to_create'));
            }

            $order = match ($deviceOption) {
                CustomerRegistrationDeviceEnum::WITHOUT_DEVICE => null,
                CustomerRegistrationDeviceEnum::HAS_DEVICE => $this->orderService->addDeviceOrder([
                    'customer_id' => $customer->id,
                    'device_model_id' => $data['device_model_id'],
                    'serial_number' => $data['serial_number'],
                    'classification_id' => $customer->classification_id,
                ]),
                CustomerRegistrationDeviceEnum::PURCHASE_DEVICE => $this->orderService->createPurchaseOrder([
                    'customer_id' => $customer->id,
                    'warehouse_id' => $data['warehouse_id'],
                    'purchases' => $data['purchases'],
                    'account_id' => $data['account_id'] ?? null,
                    'classification_id' => $customer->classification_id,
                ]),
            };

            return [
                'customer' => $customer,
                'order' => $order,
            ];
        });
    }
}
