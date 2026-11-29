<?php

namespace App\Services\Department;

use App\Repositories\Interfaces\Department\DepartmentInterface;
use App\Services\BaseService;

/**
 * @property DepartmentInterface $repository
 */
class DepartmentService extends BaseService
{
    public function __construct(DepartmentInterface $departmentInterface)
    {
        $this->setRepository($departmentInterface);
    }
}
