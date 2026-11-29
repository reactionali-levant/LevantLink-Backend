<?php

namespace App\Http\Resources\Ticket;

use App\Http\Resources\Customer\CustomerListResource;
use App\Http\Resources\Department\DepartmentListResource;
use App\Http\Resources\User\UserListResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'title'              => $this->title,
            'customer_id'        => $this->customer_id,
            'customer_device_id' => $this->customer_device_id,
            'device_account_id'  => $this->device_account_id,
            'category'           => $this->category?->name,
            'sub_category'       => $this->subCategory?->name,
            'owner'              => UserListResource::make($this->whenLoaded('owner')),
            'customer'           => CustomerListResource::make($this->whenLoaded('customer')),
            'department'         => DepartmentListResource::make($this->whenLoaded('department')),
            'status'             => $this->status?->name,
            'seen'               => (bool) $this->seen,
            'created_at'         => $this->created_at?->toDateTimeString(),
            'updated_at'         => $this->updated_at?->toDateTimeString(),
        ];
    }
}
