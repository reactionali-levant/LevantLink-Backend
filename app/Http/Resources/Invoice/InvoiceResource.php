<?php

namespace App\Http\Resources\Invoice;

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Http\Resources\Billing\TransactionResource;
use App\Http\Resources\Classification\ClassificationResource;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Device\DeviceAccountResource;
use App\Http\Resources\User\UserListResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeData = null;
        if ($this->relationLoaded('type') && $this->type) {
            $typeData = [
                'slug' => (string) ($this->type->name ?? ''),
                'name' => method_exists(InvoiceTypeEnum::class, 'getLabelByName')
                    ? InvoiceTypeEnum::getLabelByName($this->type->name)
                    : (string) $this->type->name,
            ];
        } elseif ($this->type) {
            $typeEnum = $this->type instanceof InvoiceTypeEnum
                ? $this->type
                : InvoiceTypeEnum::tryFrom((string) ($this->type->value ?? $this->type));

            $typeData = [
                'slug' => (string) ($typeEnum?->value ?? $this->type),
                'name' => ($typeEnum && method_exists($typeEnum, 'label'))
                    ? $typeEnum->label()
                    : (string) $this->type,
            ];
        }

        $statusData = null;
        if ($this->relationLoaded('status') && $this->status) {
            $statusData = [
                'slug' => (string) ($this->status->name ?? ''),
                'name' => method_exists(InvoiceStatusEnum::class, 'getLabelByName')
                    ? InvoiceStatusEnum::getLabelByName($this->status->name)
                    : (string) $this->status->name,
            ];
        } elseif ($this->status) {
            $statusEnum = $this->status instanceof InvoiceStatusEnum
                ? $this->status
                : InvoiceStatusEnum::tryFrom((string) ($this->status->value ?? $this->status));

            $statusData = [
                'slug' => (string) ($statusEnum?->value ?? $this->status),
                'name' => ($statusEnum && method_exists($statusEnum, 'label'))
                    ? $statusEnum->label()
                    : (string) $this->status,
            ];
        }

        return [
            'id'                => $this->id,
            'customer_id'       => $this->customer_id,
            'classification_id' => $this->classification_id,
            'device_account_id' => $this->device_account_id,
            'total'             => (float) $this->total,
            'subtotal'          => (float) $this->subtotal,
            'discount_type'     => $this->discount_type?->value ?? $this->discount_type,
            'discount'          => (float) $this->discount,
            'due_at'            => $this->due_at?->toDateString(),
            'paid_at'           => $this->paid_at?->toDateTimeString(),
            'real_total' => $this->real_total ?? '-',

            'type'              => $typeData,
            'status'            => $statusData,

            'customer'          => CustomerResource::make($this->whenLoaded('customer')),
            'classification'    => ClassificationResource::make($this->whenLoaded('classification')),
            'paid_by'           => UserListResource::make($this->whenLoaded('paidBy')),
            'device_account'    => DeviceAccountResource::make($this->whenLoaded('deviceAccount')),
            'transaction'       => TransactionResource::make($this->whenLoaded('transaction', function () {
                return $this->transaction instanceof \Illuminate\Support\Collection
                    ? $this->transaction->first()
                    : $this->transaction;
            })),
            'items'             => InvoiceItemResource::collection($this->whenLoaded('items')),
            'devices'           => $this->when(
                $this->relationLoaded('order') || $this->relationLoaded('deviceAccount'),
                fn () => $this->linkedDevices()
            ),
            'note'              => $this->note,
            'created_at'        => $this->created_at?->toDateTimeString(),
            'updated_at'        => $this->updated_at?->toDateTimeString(),
        ];
    }

    private function linkedDevices(): array
    {
        $order = $this->relationLoaded('order') ? $this->order : null;
        $account = $this->relationLoaded('deviceAccount') ? $this->deviceAccount : null;

        $customerDevices = collect()
            ->merge($order && $order->relationLoaded('customerDevices') ? $order->customerDevices : [])
            ->push($order && $order->relationLoaded('customerDevice') ? $order->customerDevice : null)
            ->push($account && $account->relationLoaded('customerDevice') ? $account->customerDevice : null)
            ->filter()
            ->unique('id')
            ->values();

        $itemPrices = $this->relationLoaded('items')
            ? $this->items
                ->whereNotNull('device_model_id')
                ->mapWithKeys(fn ($item) => [$item->device_model_id => (float) $item->price])
            : collect();

        return $customerDevices->map(function ($customerDevice) use ($account, $itemPrices) {
            $modelName = $customerDevice->deviceModel?->name;
            if (is_array($modelName)) {
                $modelName = $modelName['ar'] ?? $modelName['en'] ?? null;
            }

            $deviceAccount = $account?->customer_device_id === $customerDevice->id
                ? $account
                : $customerDevice->account;

            return [
                'id'                => $customerDevice->id,
                'device_model_id'   => $customerDevice->device_model_id,
                'serial_number'     => $customerDevice->serial_number,
                'device_model_name' => $modelName,
                'alameen_code'      => $deviceAccount?->alameen_code,
                'price'             => $itemPrices->get($customerDevice->device_model_id),
            ];
        })->all();
    }
}
