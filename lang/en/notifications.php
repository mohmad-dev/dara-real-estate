<?php

return [
    'mail' => [
        'greeting' => 'Hello,',
        'salutation' => 'Real Estate Brokerage Platform',
    ],
    'inquiry_received' => [
        'subject' => 'New Customer Inquiry (:type)',
        'title' => 'New inquiry received (:type)',
        'body' => 'Customer: :customer — Property: :property. Please follow up in CRM.',
        'no_property' => 'General Inquiry',
    ],
    'viewing_scheduled' => [
        'subject' => 'Viewing Scheduled for :property',
        'title' => 'Viewing scheduled — :property',
        'body' => 'Customer: :customer — Scheduled at: :scheduled_at.',
    ],
    'deal_created' => [
        'subject' => 'New Deal :code for :property',
        'title' => 'New deal created (:code)',
        'body' => 'Property: :property — Customer: :customer.',
    ],
    'listing_price_updated' => [
        'subject' => 'Listing Price Updated for :property',
        'title' => 'Listing price updated (:property)',
        'body' => 'Offer type: :offer_type — Changed from :previous_price EGP to :new_price EGP.',
    ],
    'owner_request_submitted' => [
        'subject' => 'New Owner Request (:tracking_code)',
        'title' => 'New owner request submitted — :tracking_code',
        'body' => 'Type: :type — Property: :property.',
    ],
    'follow_up_due' => [
        'subject' => 'Customer Follow-up Due: :customer',
        'title' => 'Follow-up reminder for :customer',
        'body' => 'Channel: :channel — Due at: :due_at — Summary: :summary',
    ],
    'verification_due' => [
        'subject' => '24-Hour Availability Verification Due: :property',
        'title' => 'Availability verification due for :property',
        'body' => 'Property (:title) is (:availability) and overdue for periodic verification (:due_at). Listings remain published and are never auto-hidden.',
        'no_due_date' => 'No prior verification recorded',
    ],
    'buyer_listing_match' => [
        'subject' => 'Matching Listing for Customer :customer (:property)',
        'title' => 'New listing match :property (:score% fit)',
        'body' => 'Customer: :customer — Property: :title at :price EGP — Trigger: :reason.',
        'reasons' => [
            'published' => 'New matching listing published',
            'price_drop' => 'Listing price dropped into budget range',
        ],
    ],
];
