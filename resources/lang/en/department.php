<?php

return [
    'not_found'            => 'No departments found.',
    'details_fetched'      => 'Department details fetched successfully.',
    'fetched_successfully' => 'Departments fetched successfully.',
    'created_successfully' => 'Department created successfully.',
    'updated_successfully' => 'Department updated successfully.',
    'deleted_successfully' => 'Department deleted successfully.',

    'name_required'        => 'Department name is required.',
    'name_array'           => 'The name field must be an array of translations.',

    'name_ar_required'     => 'Arabic department name is required.',
    'name_ar_string'       => 'Arabic department name must be a string.',
    'name_ar_max'          => 'Arabic department name may not exceed 255 characters.',
    'name_ar_unique'       => 'Arabic department name is already taken.',

    'name_en_required'     => 'English department name is required.',
    'name_en_string'       => 'English department name must be a string.',
    'name_en_max'          => 'English department name may not exceed 255 characters.',
    'name_en_unique'       => 'English department name is already taken.',

    'manager_id_integer'   => 'The manager ID must be an integer.',
    'manager_id_exists'    => 'The selected manager does not exist.',

    'filters' => [
        'search'     => 'Search Keywords',
        'name'       => 'Department Name',
        'manager_id' => 'Department Manager',
    ],

    'attributes' => [
        'name'       => 'Department Name',
        'name.ar'    => 'Arabic Department Name',
        'name.en'    => 'English Department Name',
        'manager'    => 'Manager',
        'manager_id' => 'Department Manager',
        'users'      => 'Employees',
        'created_at' => 'Created At',
        'updated_at' => 'Updated At',
        'deleted_at' => 'Deleted At',
    ],
];
