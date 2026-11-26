<?php

return [
    'enums' => [
        'entry_type' => [
            'commission_receivable' => 'Commission Receivable',
            'agent_commission_payable' => 'Agent Commission Payable',
            'broker_commission_payable' => 'External Broker Commission Payable',
            'promotion_fee' => 'Promotion Fee',
            'photography_fee' => 'Photography Fee',
            'marketing_expense' => 'Marketing Expense',
            'operating_expense' => 'Operating Expense',
        ],
        'direction' => [
            'inflow' => 'Inflow',
            'outflow' => 'Outflow',
        ],
        'party_type' => [
            'customer' => 'Customer',
            'owner' => 'Owner',
            'user' => 'Staff Agent',
            'external_broker' => 'External Broker',
            'vendor' => 'Vendor',
        ],
        'entry_status' => [
            'pending' => 'Pending',
            'partially_paid' => 'Partially Paid',
            'paid' => 'Paid',
            'void' => 'Void',
        ],
        'payment_method' => [
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'instapay' => 'InstaPay',
            'vodafone_cash' => 'Vodafone Cash',
            'cheque' => 'Cheque',
        ],
    ],

    'ledger' => [
        'singular' => 'Ledger Entry',
        'plural' => 'Finance Ledger',
        'sections' => [
            'details' => 'Ledger Entry Details',
            'amounts' => 'Amount & Due Date',
        ],
        'fields' => [
            'deal' => 'Deal',
            'property' => 'Property',
            'entry_type' => 'Entry Type',
            'direction' => 'Direction',
            'party_type' => 'Party Type',
            'party_id' => 'Party ID',
            'description' => 'Description',
            'total_amount' => 'Total Amount (EGP)',
            'paid_amount' => 'Paid (EGP)',
            'outstanding_amount' => 'Outstanding (EGP)',
            'status' => 'Status',
            'due_date' => 'Due Date',
        ],
        'actions' => [
            'record_payment' => 'Record Payment',
            'payment_recorded_notice' => 'Payment recorded and balance updated.',
            'void' => 'Void Entry',
            'voided_notice' => 'Ledger entry voided.',
        ],
    ],

    'payments' => [
        'title' => 'Payments',
        'amount' => 'Amount (EGP)',
        'payment_method' => 'Payment Method',
        'reference_number' => 'Reference Number',
        'paid_at' => 'Paid At',
        'recorded_by' => 'Recorded By',
        'notes' => 'Notes',
    ],
];
