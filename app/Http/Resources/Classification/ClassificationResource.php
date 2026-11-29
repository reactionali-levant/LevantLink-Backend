<?php

namespace App\Http\Resources\Classification;

use App\Http\Resources\Customer\CustomerResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => is_array($this->name) || is_object($this->name)
                ? ($this->name[app()->getLocale()] ?? $this->name['ar'] ?? $this->name)
                : $this->name,
            'balance'     => $this->when($this->parent_id === null, (float) $this->balance),
            'customers' => CustomerResource::collection($this->whenLoaded('customers')),
            'parent_id'   => $this->parent_id,
            'children'    => self::collection($this->whenLoaded('children')),
            'parent'    => new self($this->whenLoaded('parent')),
        ];
    }
}
