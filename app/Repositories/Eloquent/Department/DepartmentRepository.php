<?php

namespace App\Repositories\Eloquent\Department;

use App\Models\Department\Department;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Department\DepartmentInterface;

class DepartmentRepository extends BaseRepository implements DepartmentInterface
{
    public function __construct(Department $department)
    {
        $this->setModel($department);
    }
    public function all(): \Illuminate\Database\Eloquent\Collection|array
    {
        return  $this->model->with('manager')->filter()->get();
    }
}
