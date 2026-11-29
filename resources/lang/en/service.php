<?php

return [
    'not_found'            => 'Service not found or no matching criteria.',
    'fetched_successfully' => 'Services fetched successfully.',
    'details_fetched'      => 'Service details retrieved successfully.',
    'created_successfully' => 'Service created successfully.',
    'updated_successfully' => 'Service updated successfully.',
    'deleted_successfully' => 'Service deleted successfully.',
    'change_fee_not_allowed_for_system_service' => 'Change fees cannot be applied to system services',
    'cannot_delete_system' => 'System services cannot be deleted.',

    'type' => [
        'subscription' => 'Subscription',
        'system'       => 'System',
    ],

    'system' => [
        'add_old_device'  => 'Add Old Device',
        'termination'     => 'Termination',
        'suspend'         => 'Suspend',
        'reactivation'    => 'Reactivation',
        'installation'    => 'Installation',
        'activate_device' => 'Activate Device',
        'days_difference' => 'Days Difference',
    ],

    'filters' => [
        'search' => 'search',
        'name'      => 'Service Name',
        'type'      => 'Service Type',
        'min_price' => 'Minimum Price',
        'max_price' => 'Maximum Price',
    ],

    'attributes' => [
        'registration_price' => 'Registration Price',
        'upgrade_fee' => 'Upgrade Fee',
        'downgrade_fee' => 'Downgrade Fee',
        'change_fee' => 'Change Fee',
    ],
];
