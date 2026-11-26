<?php

return [
    'enums' => [
        'payment_mode' => [
            'cash' => 'Cash',
            'installment' => 'Installment',
            'rent' => 'Rent',
        ],
        'deal_status' => [
            'new' => 'New',
            'negotiating' => 'Negotiating',
            'agreed' => 'Agreed',
            'completed' => 'Completed',
            'lost' => 'Lost',
        ],
        'reservation_status' => [
            'active' => 'Active',
            'converted' => 'Converted',
            'expired' => 'Expired',
            'cancelled' => 'Cancelled',
        ],
    ],

    'deals' => [
        'singular' => 'Deal',
        'plural' => 'Deals',
        'sections' => [
            'core' => 'Property & Parties',
            'terms' => 'Payment Mode & Agreed Price',
        ],
        'fields' => [
            'code' => 'Deal Code',
            'property' => 'Property',
            'listing' => 'Listing',
            'installment_plan' => 'Installment Plan',
            'customer' => 'Customer',
            'assigned_agent' => 'Assigned Agent',
            'payment_mode' => 'Payment Mode',
            'pipeline_status' => 'Pipeline Stage',
            'agreed_price' => 'Agreed Price (EGP)',
            'commission_agreement' => 'Commission Agreement',
            'total_commission' => 'Snapshotted Commission (EGP)',
            'lost_reason' => 'Lost Reason',
            'notes' => 'Completion Notes',
            'completed_at' => 'Completed At',
        ],
        'actions' => [
            'transition' => 'Advance Stage',
            'transitioned_notice' => 'Deal stage updated.',
            'complete' => 'Complete Deal',
            'completed_notice' => 'Deal completed, inventory updated, and ledger entries created.',
        ],
    ],

    'reservations' => [
        'singular' => 'Reservation',
        'plural' => 'Reservations',
        'sections' => [
            'details' => 'Reservation Details',
        ],
        'fields' => [
            'property' => 'Property',
            'deal' => 'Linked Deal',
            'customer' => 'Customer',
            'deposit_amount' => 'Deposit Amount (EGP)',
            'status' => 'Status',
            'reason' => 'Reason',
            'expires_at' => 'Expires At',
            'released_at' => 'Released At',
            'created_by' => 'Reserved By',
        ],
        'actions' => [
            'cancel' => 'Cancel Reservation',
            'cancelled_notice' => 'Reservation cancelled and property moved to pending verification.',
        ],
        'histories' => [
            'title' => 'Reservation History',
            'from_status' => 'From',
            'to_status' => 'To',
            'reason' => 'Reason',
            'changed_by' => 'Changed By',
            'created_at' => 'At',
        ],
    ],
];
