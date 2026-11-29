<?php

namespace App\Http\Resources\Ticket;

use App\Enums\TicketStatusEnum;
use App\Http\Resources\Customer\CustomerListResource;
use App\Http\Resources\Department\DepartmentListResource;
use App\Http\Resources\Device\CustomerDeviceResource;
use App\Http\Resources\Device\DeviceAccountResource;
use App\Http\Resources\User\UserListResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketDetailsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'customer_id' => $this->customer_id,
            'customer_device_id' => $this->customer_device_id,
            'device_account_id' => $this->device_account_id,
            'seen' => (bool) $this->seen,
            'status' => [
                'slug' => TicketStatusEnum::tryFrom((int) $this->status_id)?->nameEn(),
                'name' => $this->status?->name,
            ],
            'category' => TicketCategoryResource::make($this->whenLoaded('category')),
            'sub_category' => TicketSubCategoryResource::make($this->whenLoaded('subCategory')),
            'department' => DepartmentListResource::make($this->whenLoaded('department')),
            'owner' => UserListResource::make($this->whenLoaded('owner')),
            'customer' => CustomerListResource::make($this->whenLoaded('customer')),
            'customer_device' => CustomerDeviceResource::make($this->whenLoaded('customerDevice')),
            'device_account' => DeviceAccountResource::make($this->whenLoaded('deviceAccount')),
            'events' => TicketEventResource::collection($this->whenLoaded('events')),
            'subscribers' => TicketSubscriberResource::collection($this->whenLoaded('subscribers')),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
