<?php

return [
    'agency_type_immutable' => 'An existing record cannot be converted to or from a government agency.',
    'agency_classification_immutable' => 'An agency’s classification cannot be changed after registration.',
    'fetched_successfully' => 'Customers retrieved successfully.',
    'details_fetched' => 'Customer details retrieved successfully.',
    'created_successfully' => 'Customer added successfully.',
    'registered_successfully' => 'Customer registered successfully.',
    'updated_successfully' => 'Customer updated successfully.',
    'deleted_successfully' => 'Customer deleted successfully.',
    'types_fetched_successfully' => 'Customer types retrieved successfully.',
    'status_updated_successfully' => 'Customer status updated successfully.',

    'not_found' => 'No customer was found matching the criteria.',
    'failed_to_create' => 'An error occurred while adding the customer, please try again later.',
    'failed_to_update' => 'An error occurred while updating the customer details.',
    'failed_to_delete' => 'An error occurred while deleting the customer.',
    'cannot_delete_has_devices' => 'Cannot delete customer because there are registered devices linked to them.',
    'cannot_delete_has_services' => 'Cannot delete customer because there are active services linked to them.',
    'email_already_exists' => 'The email address is already registered for another customer.',
    'mobile_already_exists' => 'The mobile number is already registered for another customer.',

    'full_name_required' => 'The full name is required.',
    'full_name_string' => 'The full name must be a string.',
    'full_name_max' => 'The full name may not be greater than 255 characters.',

    'email_required' => 'The email address is required.',
    'email_string' => 'The email address must be a string.',
    'email_invalid' => 'Please enter a valid email address.',
    'email_max' => 'The email address may not be greater than 255 characters.',
    'email_unique' => 'The email address is already taken.',

    'mobile_required' => 'The mobile number is required.',
    'mobile_string' => 'The mobile number must be a string.',
    'mobile_max' => 'The mobile number may not be greater than 20 characters.',
    'mobile_unique' => 'The mobile number is already taken.',

    'area_id_required' => 'Please select an area.',
    'area_id_integer' => 'The area ID must be an integer.',
    'area_id_exists' => 'The selected area does not exist.',

    'address_required' => 'The address is required.',
    'address_string' => 'The address must be a string.',
    'address_max' => 'The address may not be greater than 500 characters.',

    'device_required' => 'Please select a device option.',
    'device_invalid' => 'The selected device option is invalid.',
    'purchases_quantity_required' => 'Please specify the number of devices required.',
    'purchases_quantity_min' => 'The number of devices required must be at least one.',

    'type_required' => 'Please select a customer type.',
    'type_invalid' => 'The selected customer type is invalid.',

    'classification_id_required' => 'Please select a classification for government agency customers.',
    'classification_id_integer' => 'The classification ID must be an integer.',
    'classification_id_exists' => 'The selected classification does not exist.',

    'cannot_recharge_government_agency' => 'Cannot recharge government agency',
    'recharge_note' => 'Recharge balance for customer: :full_name',

    'type' => [
        'government_agency' => 'Government Agency',
        'person' => 'Individual',
        'company' => 'Company',
    ],

    'attributes' => [
        'full_name' => 'Full Name',
        'email' => 'Email Address',
        'mobile' => 'Mobile Number',
        'area_id' => 'Area',
        'address' => 'Address',
        'type' => 'Customer Type',
        'classification_id' => 'Classification',
    ],

    'filters' => [
        'full_name' => 'Full Name',
        'email' => 'Email',
        'email_verified_at' => 'Email Verified At',
        'mobile' => 'Mobile',
        'aaddress' => 'Address',
        'area_id' => 'Area',
        'type' => 'Type',
        'classification_id' => 'Classification',
        'balance' => 'Balance',
        'created_at' => 'Created At'
    ],
];
