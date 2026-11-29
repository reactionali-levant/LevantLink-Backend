<?php

return [
    'serial_number_required'       => 'The device serial number is required.',
    'serial_number_unique'         => 'The serial number has already been taken.',
    'serial_number_already_exists' => 'The serial number is already registered.',
    'model_not_found'              => 'The selected device model was not found.',
    'warehouse_not_found'          => 'The selected warehouse was not found.',

    'already_approved'       => 'This device is already approved and cannot be approved again.',
    'approval_only_pending'  => 'The device can only be approved when its status is pending.',
    'already_rejected'       => 'This device is already rejected.',
    'rejection_only_pending' => 'The device can only be rejected when its status is pending.',

    'activated_successfully'       => 'Device activated successfully.',
    'activation_failed'            => 'Failed to activate device, please try again later.',

    'customer_id_required'        => 'Please select a customer.',
    'customer_id_integer'         => 'Customer ID must be an integer.',
    'customer_id_exists'          => 'The selected customer does not exist.',

    'customer_device_id_required' => 'Please select the customer device.',
    'customer_device_id_integer'  => 'Customer device ID must be an integer.',
    'customer_device_id_exists'   => 'The selected device is invalid or does not belong to this customer.',

    'subscription_id_required'    => 'Please select a subscription package.',
    'subscription_id_integer'     => 'Subscription ID must be an integer.',
    'subscription_id_exists'      => 'The selected service is invalid or not of subscription type.',

    'order_id_required'  => 'Please select the order associated with the device.',
    'order_id_integer'   => 'The order ID must be an integer.',
    'order_id_exists'    => 'The selected order does not exist in the system.',

    'device_id_required' => 'Please select the device to assign.',
    'device_id_integer'  => 'The device ID must be an integer.',
    'device_id_exists'   => 'The selected device does not exist.',
    'device_id_unique'   => 'This device is already assigned to another customer.',

    'device_model_id_required' => 'Please select the device model.',
    'device_model_id_integer'  => 'Device model ID must be an integer.',
    'device_model_id_exists'   => 'The selected device model does not exist.',

    'serial_number_string'     => 'The serial number must be a string.',
    'serial_number_max'        => 'The serial number may not exceed 100 characters.',

    'expiry_required'             => 'Expiration date is required.',
    'expiry_date'                 => 'Expiration date must be a valid date.',
    'expiry_after_or_equal'       => 'Expiration date must be today or a future date.',

    'join_date_date'              => 'Join date must be a valid date.',
    'join_date_before_or_equal'   => 'Join date must be before or equal to the expiration date.',


    'device_ids_required' => 'Please select the devices to assign.',
    'device_ids_array'    => 'The device list must be an array.',
    'device_ids_min'      => 'At least one device must be selected.',


    'device_id_distinct'  => 'Duplicate devices found in the submission list.',

    'devices_required'          => 'Please provide a list of devices to add.',
    'devices_array'             => 'The devices payload must be an array.',
    'devices_min'               => 'At least one device must be provided.',

    'serial_number_distinct'   => 'Duplicate serial numbers found in the submitted list.',

    'warehouse_id_required'    => 'Please select a warehouse.',
    'warehouse_id_integer'     => 'Warehouse ID must be an integer.',
    'warehouse_id_exists'      => 'The selected warehouse does not exist.',

    'price_required'           => 'Device price is required.',
    'price_numeric'            => 'Price must be a valid number.',
    'price_min'                => 'Price cannot be negative.',

    'status_enum'              => 'The selected device status is invalid.',

    'name_required'           => 'Device model name is required.',
    'name_array'              => 'Device model name must be a multi-language structure.',

    'name_ar_required'        => 'Arabic name is required.',
    'name_ar_string'          => 'Arabic name must be a string.',
    'name_ar_max'             => 'Arabic name may not exceed 255 characters.',

    'name_en_string'          => 'English name must be a string.',
    'name_en_max'             => 'English name may not exceed 255 characters.',

    'device_type_id_required' => 'Please select the device type.',
    'device_type_id_integer'  => 'Device type ID must be an integer.',
    'device_type_id_exists'   => 'The selected device type does not exist.',

    'not_found'                    => 'Device not found.',
    'not_found_matching'           => 'No devices found matching criteria.',
    'fetched_successfully'         => 'Devices fetched successfully.',
    'details_fetched_successfully' => 'Device details fetched successfully.',
    'created_successfully'         => 'Device created successfully.',
    'external_created_successfully' => 'External device registered successfully.',
    'updated_successfully'         => 'Device updated successfully.',
    'approved_successfully'        => 'External device approved successfully.',
    'rejected_successfully'        => 'External device rejected successfully.',
    'deleted_successfully'         => 'Device deleted successfully.',
    'device_type_mismatch'         => 'The device type does not match the device type required by this order.',
    'cannot_delete_has_dependencies' => 'Cannot delete this device because it is linked to previous customer devices.',

    'account_assigned_successfully'   => 'Account successfully assigned to the device.',
    'account_status_updated'          => 'Device account status updated successfully.',
    'account_not_found'               => 'Assigned device account not found.',
    'already_has_account'             => 'This device already has an active account assigned.',

    'cannot_delete_sold_device'       => 'Cannot delete a device that has already been sold.',
    'cannot_update_disposed_device'   => 'Cannot modify a disposed device.',

    'status' => [
        'available' => 'Available',
        'sold'      => 'Sold',
        'disposed'  => 'Disposed',
        'approved'  => 'Approved',
        'rejected'  => 'Rejected',
        'reserved'  => 'Reserved',
    ],

    'filters' => [
        'serial_number'          => 'Serial Number',
        'name'            => 'Device Model Name',
        'device_model_id' => 'Device Model',
        'warehouse_id'    => 'Warehouse',
        'status'          => 'Status',
        'with_accounts'   => 'Include Accounts',
    ],
];
