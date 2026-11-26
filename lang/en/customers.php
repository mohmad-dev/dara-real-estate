<?php

return [
    'enums' => [
        'contact_channel' => [
            'phone' => 'Phone Call',
            'whatsapp' => 'WhatsApp',
        ],
        'customer_source' => [
            'website_viewing' => 'Website Viewing Request',
            'website_callback' => 'Website Callback',
            'whatsapp' => 'WhatsApp',
            'referral' => 'Referral',
            'walk_in' => 'Walk-in',
        ],
        'customer_status' => [
            'new' => 'New',
            'contacted' => 'Contacted',
            'qualified' => 'Qualified',
            'active' => 'Active',
            'archived' => 'Archived',
        ],
        'inquiry_type' => [
            'viewing_request' => 'Viewing Request',
            'callback_request' => 'Callback Request',
            'general' => 'General Inquiry',
        ],
        'inquiry_status' => [
            'new' => 'New',
            'assigned' => 'Assigned',
            'contacted' => 'Contacted',
            'converted_to_viewing' => 'Converted to Viewing',
            'closed' => 'Closed',
        ],
        'consent_purpose' => [
            'contact_request' => 'Contact Request Consent',
            'marketing' => 'Marketing Consent',
            'owner_submission' => 'Owner Submission Consent',
        ],
        'interaction_channel' => [
            'call' => 'Phone Call',
            'whatsapp' => 'WhatsApp',
            'viewing' => 'Viewing',
            'meeting' => 'Meeting',
        ],
    ],

    'customers' => [
        'singular' => 'Customer',
        'plural' => 'Customers',
        'sections' => [
            'identity' => 'Customer Identity & Contact',
            'preferences' => 'Budget & Preferences',
            'pipeline' => 'Assignment & Pipeline',
        ],
        'fields' => [
            'name' => 'Customer Name',
            'phone' => 'Phone Number',
            'masked_phone' => 'Masked Phone',
            'preferred_contact_channel' => 'Preferred Channel',
            'source' => 'Source',
            'status' => 'Status',
            'assigned_agent' => 'Assigned Agent',
            'budget_min' => 'Min Budget (EGP)',
            'budget_max' => 'Max Budget (EGP)',
            'preferred_locations' => 'Preferred Locations',
            'desired_categories' => 'Desired Categories',
            'requirements_notes' => 'Requirements & Notes',
            'created_at' => 'Created At',
            'reveal_reason' => 'Reveal Reason (Audited)',
            'export_reason' => 'Export Reason (Audited)',
            'include_unmasked_phones' => 'Include unmasked phones in export',
        ],
        'actions' => [
            'reveal_phone' => 'Reveal Phone',
            'revealed_phone_title' => 'Customer Phone Number',
            'rate_limit_exceeded' => 'Phone reveal rate limit exceeded. Please wait before trying again.',
            'log_interaction' => 'Log Interaction',
            'interaction_logged' => 'Interaction logged successfully.',
            'assign' => 'Assign Agent',
            'assigned_notice' => 'Customer assignment updated.',
            'export_csv' => 'Export CSV',
        ],
    ],

    'interactions' => [
        'singular' => 'Interaction',
        'plural' => 'Interactions & Follow-ups',
        'fields' => [
            'channel' => 'Channel',
            'summary' => 'Summary',
            'next_follow_up_at' => 'Next Follow-up',
            'follow_up_completed_at' => 'Completed At',
            'user' => 'Logged By',
            'created_at' => 'Logged At',
        ],
        'actions' => [
            'complete_follow_up' => 'Complete Follow-up',
            'follow_up_completed' => 'Follow-up marked as completed.',
        ],
    ],

    'inquiries' => [
        'singular' => 'Inquiry',
        'plural' => 'Customer Inquiries',
        'sections' => [
            'customer' => 'Customer & Consent',
            'details' => 'Inquiry & Property Details',
        ],
        'fields' => [
            'customer_name' => 'Customer Name',
            'customer_phone' => 'Customer Phone',
            'masked_phone' => 'Masked Phone',
            'property' => 'Property',
            'listing' => 'Listing',
            'inquiry_type' => 'Inquiry Type',
            'status' => 'Status',
            'preferred_date' => 'Preferred Date',
            'message' => 'Message / Notes',
            'assigned_agent' => 'Assigned Agent',
            'closed_reason' => 'Closed Reason',
            'contact_consent' => 'Contact Consent Granted',
            'marketing_consent' => 'Marketing Consent Granted',
            'created_at' => 'Received At',
        ],
        'actions' => [
            'update_status' => 'Update Status / Assign',
            'status_updated' => 'Inquiry updated successfully.',
        ],
    ],
];
