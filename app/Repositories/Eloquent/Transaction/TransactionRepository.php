<?php

namespace App\Repositories\Eloquent\Transaction;

use App\Models\Billing\Transaction;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Transaction\TransactionInterface;

class TransactionRepository extends BaseRepository implements TransactionInterface
{
    public function __construct(Transaction $transaction)
    {
        $this->setModel($transaction);
    }
}
