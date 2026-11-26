<?php

return [
    'enums' => [
        'viewing_status' => [
            'scheduled' => 'Scheduled',
            'confirmed' => 'Confirmed',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'no_show' => 'No Show',
        ],
    ],

    'viewings' => [
        'singular' => 'Viewing',
        'plural' => 'Viewings',
        'sections' => [
            'details' => 'Viewing Schedule Details',
        ],
        'fields' => [
            'property' => 'Property',
            'listing' => 'Listing',
            'customer' => 'Customer',
            'inquiry' => 'Linked Inquiry',
            'agent' => 'Assigned Agent',
            'scheduled_at' => 'Scheduled At',
            'rescheduled_from' => 'Rescheduled From',
            'status' => 'Status',
            'customer_feedback' => 'Customer Feedback',
            'agent_notes' => 'Agent Notes',
            'completed_at' => 'Completed At',
        ],
        'actions' => [
            'reschedule' => 'Reschedule',
            'rescheduled_notice' => 'Viewing rescheduled successfully.',
            'update_status' => 'Update Status',
            'status_updated_notice' => 'Viewing status updated.',
        ],
    ],
];
