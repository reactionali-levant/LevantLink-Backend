<?php

namespace App\Services\Service;

use App\Enums\InvoiceStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Models\Invoice\Invoice;
use App\Models\Service\Service;
use App\Repositories\Interfaces\Service\ServiceInterface;
use App\Services\BaseService;
use App\Services\Invoice\GroupClassificationInvoicesService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @property ServiceInterface $repository
 */
class ServiceService extends BaseService
{
    public function __construct(
        ServiceInterface $serviceInterface,
        private readonly GroupClassificationInvoicesService $groupedInvoices,
    ) {
        $this->setRepository($serviceInterface);
    }

    public function create($data): ?Model
    {
        $data['type'] = ServiceTypeEnum::SUBSCRIPTION->value;
        return $this->repository->create($data);
    }
    public function update(string|int $modelId, array $payload, string $attribute = 'id', array $options = []): bool
    {
        $updatePending = (bool) ($payload['update_pending_invoices'] ?? false);
        unset($payload['update_pending_invoices']);

        return DB::transaction(function () use ($modelId, $payload, $attribute, $options, $updatePending): bool {
            $service = Service::query()->where($attribute, $modelId)->lockForUpdate()->first();
            if ($service === null) {
                return false;
            }

            if ($service->type === ServiceTypeEnum::SYSTEM) {
                if (isset($payload['change_fee']) && (float) $payload['change_fee'] > 0) {
                    throw ValidationException::withMessages([
                        'change_fee' => __('service.change_fee_not_allowed_for_system_service'),
                    ]);
                }

                $payload['upgrade_fee'] = 0;
                $payload['downgrade_fee'] = 0;
                $payload['change_fee'] = 0;
            }
            if ($updatePending && ($service->type !== ServiceTypeEnum::SUBSCRIPTION
                || ($payload['type'] ?? ServiceTypeEnum::SUBSCRIPTION->value) !== ServiceTypeEnum::SUBSCRIPTION->value
                || ! array_key_exists('price', $payload))) {
                throw ValidationException::withMessages([
                    'update_pending_invoices' => 'A subscription price is required to update pending invoices.',
                ]);
            }

            $updated = parent::update($modelId, $payload, $attribute, $options);
            if ($updatePending) {
                $this->updatePendingInvoices($service->refresh());
            }

            return $updated || $updatePending;
        }, 3);
    }

    private function updatePendingInvoices(Service $service): void
    {
        $parents = [];
        Invoice::query()
            ->where('invoice_status_id', InvoiceStatusEnum::PENDING->id())
            ->whereDoesntHave('groupedInvoices')
            ->whereHas('items', fn ($items) => $items->where('service_id', $service->id))
            ->lockForUpdate()
            ->chunkById(200, function (Collection $invoices) use ($service, &$parents): void {
                foreach ($invoices as $invoice) {
                    $invoice->items()->where('service_id', $service->id)->update(['price' => $service->price]);
                    $invoice->total = $invoice->totalAfterDiscount($invoice->subtotal);
                    $invoice->saveQuietly();

                    if ($invoice->parent_id !== null) {
                        $parents[(int) $invoice->parent_id] = true;
                    }
                }
            });

        foreach (array_keys($parents) as $parentId) {
            $this->groupedInvoices->refreshServicePrice($parentId, $service->id);
        }
    }

    public function delete(string|int $id): bool
    {
        $service = $this->findById($id);

        if ($service) {
            $type = $service->type?->value ?? $service->type;

            if ($type === ServiceTypeEnum::SYSTEM->value) {
                throw ValidationException::withMessages([
                    'type' => [__('service.cannot_delete_system')],
                ]);
            }
        }

        return $this->deleteById($id);
    }

    public function getSortedByPrice(string $direction = 'asc'): Collection
    {
        return $this->repository->getSortedByPrice($direction);
    }
}
