<?php

namespace App\Http\Resources\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderTypeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        return [
            'id'   => $this->id,
            'name'               => is_array($this->name) || is_object($this->name)
                ? ($this->name[app()->getLocale()] ?? $this->name['ar'] ?? $this->name)
                : $this->name,
        ];
    }
}
