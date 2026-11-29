<?php

namespace App\Services\Transaction;

use App\Repositories\Interfaces\Transaction\TransactionInterface;
use App\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * @property TransactionInterface $repository
 */
class TransactionService extends BaseService
{
    public function __construct(TransactionInterface $transactionInterface)
    {
        $this->setRepository($transactionInterface);
    }

    public function classificationTransactions($classificationId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginateByColumn('classification_id', $classificationId, ['paymentWay', 'customer'], $perPage);
    }
}
