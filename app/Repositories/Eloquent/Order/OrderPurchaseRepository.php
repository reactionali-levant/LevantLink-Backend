<?php

namespace App\Repositories\Eloquent\Order;

use App\Models\Order\OrderPurchase;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Order\OrderPurchaseInterface;

class OrderPurchaseRepository extends BaseRepository implements OrderPurchaseInterface
{
    public function __construct(OrderPurchase $orderPurchase)
    {
        $this->setModel($orderPurchase);
    }
}
