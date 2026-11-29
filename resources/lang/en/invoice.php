<?php

return [
    'not_found'                      => 'Invoice not found.',
    'fetched_successfully'           => 'Invoices fetched successfully.',
    'details_fetched'                => 'Invoice details fetched successfully.',
    'no_invoices_for_customer'       => 'No invoices found for this customer.',
    'customer_invoices_fetched'      => 'Customer invoices fetched successfully.',
    'no_transactions_for_customer'   => 'No transactions found for this customer.',
    'customer_transactions_fetched'  => 'Customer transactions fetched successfully.',
    'paid_successfully'              => 'The invoice has been paid successfully.',

    'already_paid'                   => 'This invoice has already been paid.',
    'cannot_pay_not_due_invoice'          => 'Cannot pay the invoice because it is Not Due Yet.',
    'customer_not_found'             => 'Customer not found.',
    'classification_not_found'       => 'Classification not found.',
    'payment_note'                   => 'Payment for invoice #:id',

    'no_invoices_found' => 'No invoices found',

    'invoice_id_required'               => 'The invoice ID is required.',
    'invoice_id_integer'                => 'The invoice ID must be an integer.',
    'invoice_not_found_or_already_paid' => 'The selected invoice was not found or is already paid.',
    'payment_way_required'              => 'Please select a payment method.',
    'payment_way_integer'               => 'The payment method ID must be an integer.',
    'payment_way_invalid'               => 'The selected payment method is invalid.',
    'note_max_550'                      => 'The note may not be greater than 550 characters.',
    'cancel_note_max_550'               => 'The cancel note may not be greater than 550 characters.',
    'real_total_numeric'                => 'The real total must be a number.',
    'real_total_min'                    => 'The real total must be at least 0.',

    'insufficient_funds'                => 'Insufficient funds in classification balance.',
    'insufficient_customer_balance' => 'Insufficient customer balance to pay this invoice.',
    'can_not_pay_government'             => 'Government classification invoices cannot be paid directly.',
    'child_invoice_must_be_government_agency' => 'Sub-invoices can only be paid for government agency customers.',
    'discount_exceeds_total' => 'Discount exceeds total',
    'cannot_discount_paid_or_cancelled' => 'Cannot add a discount to a paid or cancelled invoice.',
    'discount_added_successfully' => 'Discount added successfully',
    'cannot_pay_not_pending' => 'Cannot pay an invoice that is not pending',
    'percentage_discount_exceeds_limit' => 'Percentage discount exceeds limit',
    'failed_archived_file' => 'Failed to create the archive file.',
    'imported_successfully' => 'Invoices were imported and matched successfully',
    'paid_invoice_status_not_available' => 'The paid invoice status is not available in the system',

    'discount_type' => [
        'percentage'   => 'Percentage',
        'fixed_amount' => 'Fixed Amount',
    ],

    'status' => [
        'pending'   => 'Pending',
        'cancelled' => 'Cancelled',
        'paid'      => 'Paid',
    ],

    'type' => [
        'order_invoice'   => 'Order invoice',
        'monthly_invoice' => 'Monthly invoice',
    ],

    'filters' => [
        'parent_id'     => 'Parent Id',
        'id'            => 'Invoice Id',
        'customer_name'       => 'Customer Name',
        'classification_id' => 'Classification Id',
        'is_paid'           => 'Payment Status',
        'paid'              => 'Paid',
        'unpaid'            => 'Unpaid',
        'invoice_type_id'   => 'Invoice Type',
        'invoice_status_id' => 'Invoice Status',
    ],
];
