<?php

namespace App\Services\Classification;

use App\Enums\CustomerTypeEnum;
use App\Enums\PaymentWayTypeEnum;
use App\Enums\TransactionStatusEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Billing\Transaction;
use App\Models\Classification\Classification;
use App\Models\Invoice\Invoice;
use App\Models\User\Customer;
use App\Repositories\Interfaces\Classification\ClassificationInterface;
use App\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Exception;

/**
 * @property ClassificationInterface $repository
 */
class ClassificationService extends BaseService
{
    public function __construct(ClassificationInterface $classificationInterface)
    {
        $this->setRepository($classificationInterface);
    }

    public function getRegisterClassifications(): Collection
    {
        return Classification::query()
            ->whereDoesntHave('children')
            ->where(fn ($query) => $query->whereNotNull('parent_id')
                ->orWhere('agency_structure', Classification::AGENCIES_DIRECT))
            ->with('parent')
            ->orderBy('id')
            ->get();
    }

    public function getCustomers(int $classificationId, int $perPage = 15, bool $agenciesOnly = false): LengthAwarePaginator
    {
        return Customer::where('classification_id', $classificationId)
            ->when($agenciesOnly, fn ($query) => $query->where('type', CustomerTypeEnum::GOVERNMENT_AGENCY))
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $data): ?Model
    {
        if (empty($data['parent_id'])) {
            return parent::create($data);
        }

        return DB::transaction(function () use ($data) {
            $root = Classification::query()->lockForUpdate()->find($data['parent_id']);
            $this->validateAgencyParent($root);

            return parent::create($data);
        });
    }

    public function update(string|int $modelId, array $payload, string $attribute = 'id', array $options = []): bool
    {
        if (! array_key_exists('parent_id', $payload) && ! isset($payload['agency_structure'])) {
            return parent::update($modelId, $payload, $attribute, $options);
        }

        return DB::transaction(function () use ($modelId, $payload) {
            $ids = array_filter([$modelId, $payload['parent_id'] ?? null]);
            $locked = Classification::query()->whereIn('id', $ids)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $classification = $locked->get($modelId);

            if (! $classification) {
                return false;
            }

            $parentId = array_key_exists('parent_id', $payload) ? $payload['parent_id'] : $classification->parent_id;
            if ((string) $parentId !== (string) $classification->parent_id) {
                if ($parentId !== null) {
                    $this->validateAgencyParent($locked->get($parentId));
                    if ($classification->children()->exists()) {
                        throw ValidationException::withMessages(['parent_id' => __('classification.invalid_agency_parent')]);
                    }

                    $payload['agency_structure'] = null;
                } elseif ($classification->agencies()->exists() && ! isset($payload['agency_structure'])) {
                    $payload['agency_structure'] = Classification::AGENCIES_DIRECT;
                }
            }

            if (isset($payload['agency_structure'])) {
                $hasIncompatibleRecords = $payload['agency_structure'] === Classification::AGENCIES_DIRECT
                    ? $classification->children()->exists()
                    : $classification->agencies()->exists();

                if ($parentId !== null || $hasIncompatibleRecords) {
                    throw ValidationException::withMessages(['agency_structure' => __('classification.invalid_agency_structure')]);
                }
            }

            return $classification->update($payload);
        });
    }

    private function validateAgencyParent(?Classification $root): void
    {
        if (! $root || $root->parent_id !== null || $root->agencies()->exists()
            || ($root->agency_structure !== Classification::AGENCIES_NESTED
                && ! ($root->agency_structure === null && $root->children()->exists()))) {
            throw ValidationException::withMessages(['parent_id' => __('classification.invalid_agency_parent')]);
        }
    }

    public function rechargeBalance(
        Classification $classification,
        float $amount,
    ): Classification {
        if (! is_null($classification->parent_id)) {
            throw new \InvalidArgumentException(__('classification.cannot_recharge_sub_classification'));
        }

        return DB::transaction(function () use ($classification, $amount) {
            $lockedClassification = Classification::where('id', $classification->id)
                ->lockForUpdate()
                ->first();

            $lockedClassification->increment('balance', $amount);

            Transaction::create([
                'amount'            => $amount,
                'type'              => TransactionTypeEnum::CREDIT,
                'status'            => TransactionStatusEnum::COMPLETED,
                'classification_id' => $classification->id,
                'payment_way_id'    => PaymentWayTypeEnum::CASH,
                'note'              => __('classification.recharge_note', ['name' => $lockedClassification->translatedName]),
            ]);

            return $lockedClassification->refresh();
        });
    }

    public function getInvoicesByClassificationId(int $classificationId, int $perPage = 15): LengthAwarePaginator
    {
        return Invoice::where('classification_id', $classificationId)
            ->latest()
            ->paginate($perPage);
    }

    public function withdraw(int $classificationId, float $amount): Classification
    {
        return DB::transaction(function () use ($classificationId, $amount) {
            /** @var Classification|null $classification */
            $classification = Classification::query()
                ->where('id', $classificationId)
                ->lockForUpdate()
                ->first();

            if (! $classification) {
                throw new Exception(__('classification.not_found'), 404);
            }

            if (! is_null($classification->parent_id)) {
                throw new Exception(__('classification.must_be_parent_only'), 422);
            }

            if ((float) $classification->balance < $amount) {
                throw new Exception(__('classification.insufficient_balance'), 422);
            }

            $classification->decrement('balance', $amount);

            Transaction::create([
                'amount'            => $amount,
                'type'              => TransactionTypeEnum::WITHDRAW,
                'status'            => TransactionStatusEnum::COMPLETED,
                'classification_id' => $classification->id,
                'payment_way_id'    => PaymentWayTypeEnum::CASH,
                'note'              => __('classification.withdraw_note', ['name' => $classification->translatedName]), 
            ]);

            return $classification->fresh();
        });
    }
}
