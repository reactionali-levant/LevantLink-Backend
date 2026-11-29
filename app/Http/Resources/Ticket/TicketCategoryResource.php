<?php

namespace App\Http\Resources\Ticket;

use App\Http\Resources\Department\DepartmentListResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'department_id' => $this->department_id,
            'department'    => DepartmentListResource::make($this->whenLoaded('department')),
            'sub_categories'=> TicketSubCategoryResource::collection($this->whenLoaded('subCategories')),
            'created_at'    => $this->created_at?->toDateTimeString(),
            'updated_at'    => $this->updated_at?->toDateTimeString(),
        ];
    }
}