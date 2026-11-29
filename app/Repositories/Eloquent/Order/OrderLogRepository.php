<?php

namespace App\Repositories\Eloquent\Order;

use App\Models\Order\OrderLog;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Order\OrderLogInterface;

class OrderLogRepository extends BaseRepository implements OrderLogInterface
{
    public function __construct(OrderLog $orderLog)
    {
        $this->setModel($orderLog);
    }
}
