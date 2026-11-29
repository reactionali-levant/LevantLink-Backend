<?php

namespace App\Http\Resources\Classification;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegisterClassificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $name = $this->translatedName;

        if ($this->parent) {
            $name = $this->parent->translatedName.' - '.$name;
        }

        return [
            'id' => $this->id,
            'name' => $name,
        ];
    }
}
