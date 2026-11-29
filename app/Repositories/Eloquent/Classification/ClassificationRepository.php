<?php

namespace App\Repositories\Eloquent\Classification;

use App\Models\Classification\Classification;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Classification\ClassificationInterface;

class ClassificationRepository extends BaseRepository implements ClassificationInterface
{
    public function __construct(Classification $classification)
    {
        $this->setModel($classification);
    }
}
