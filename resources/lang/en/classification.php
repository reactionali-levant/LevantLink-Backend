<?php

return [
    'invalid_agency_structure' => 'The agency structure cannot be changed while records use the current structure.',
    'invalid_agency_parent' => 'Select a root classification configured for agencies and sub-agencies.',
    'invalid_agency_registration' => 'Select a classification configured for direct agencies or select an agency to register a sub-agency.',
    'not_found'            => 'No classifications found.',
    'details_fetched'      => 'Classification details fetched successfully.',
    'fetched_successfully' => 'Classifications fetched successfully.',
    'created_successfully' => 'Classification created successfully.',
    'updated_successfully' => 'Classification updated successfully.',
    'deleted_successfully' => 'Classification deleted successfully.',

    'name_required'        => 'Classification name is required.',
    'name_array'           => 'The name field must be an array of translations.',

    'name_ar_required'     => 'Arabic classification name is required.',
    'name_ar_string'       => 'Arabic classification name must be a string.',
    'name_ar_max'          => 'Arabic classification name may not exceed 255 characters.',

    'name_en_string'       => 'English classification name must be a string.',
    'name_en_max'          => 'English classification name may not exceed 255 characters.',

    'balance_numeric'      => 'The balance must be a number.',
    'balance_min'          => 'The balance must be at least 0.',

    'parent_id_integer'    => 'The parent ID must be an integer.',
    'parent_id_exists'     => 'The selected parent classification does not exist.',
    'parent_id_self'       => 'A classification cannot be its own parent.',

    'cannot_recharge_sub_classification' => 'Cannot recharge a sub-classification directly. Only main classifications without a parent can be recharged.',
    'recharged_successfully' => 'Balance recharged successfully',
    'recharge_failed' => 'An error occurred while recharging the balance.',
    'recharge_note' => 'Recharge balance for classification: :name',

    'insufficient_balance' => 'Sorry, the requested amount is more than your current available balance.',
    'withdrawn_successfully' => 'The amount has been successfully withdrawn from the rating balance.',
    'must_be_parent_only' => 'Sorry, the withdrawal process is only allowed from main (parent) classification.',
    'withdraw_note' => 'Withdraw balance for classification: :name',

    'amount_required' => 'Please enter the amount you want to withdraw.',
    'amount_numeric' => 'The amount must be a numeric value.',
    'amount_greater_than_zero' => 'The amount must be greater than zero.',

    'filters' => [
        'search'    => 'Search Keywords',
        'name'      => 'Classification Name',
        'parent_id' => 'Parent Classification',
    ],

    'attributes' => [
        'name'       => 'Classification Name',
        'name.ar'    => 'Arabic Classification Name',
        'name.en'    => 'English Classification Name',
        'balance'    => 'Balance',
        'parent_id'  => 'Parent Classification',
        'created_at' => 'Created At',
    ],
];
