<?php

namespace App\Repositories\Eloquent\Order;

use App\Models\Order\OrderUpdate;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Order\OrderUpdateInterface;

class OrderUpdateRepository extends BaseRepository implements OrderUpdateInterface
{
    public function __construct(OrderUpdate $orderUpdate)
    {
        $this->setModel($orderUpdate);
    }
}
