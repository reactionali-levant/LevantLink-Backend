<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FilterDefinition
{
    public static function text(string $name, string $label): array
    {
        return [
            'name'    => $name,
            'label'   => $label,
            'type'    => 'text',
            'options' => [],
        ];
    }

    public static function date(string $name, string $label): array
    {
        return [
            'name'    => $name,
            'label'   => $label,
            'type'    => 'date',
            'options' => [],
        ];
    }

    public static function select(string $name, string $label, array $options): array
    {
        return [
            'name'    => $name,
            'label'   => $label,
            'type'    => 'select',
            'options' => $options,
        ];
    }

    public static function fromEnum(string $enumClass): array
    {
        return array_map(
            fn ($case) => [
                'key'   => $case->value,
                'value' => $case->label(),
            ],
            $enumClass::cases()
        );
    }

    /**
     * @param  Builder|class-string<Model>  $query
     */
    public static function fromQuery(Builder|string $query, string $keyColumn, string $valueColumn): array
    {
        if (is_string($query)) {
            $query = $query::query();
        }

        return $query->get()->map(function ($row) use ($keyColumn, $valueColumn) {
            return [
                'key'   => $row->{$keyColumn},
                'value' => $row->{$valueColumn},
            ];
        })->toArray();
    }
}
