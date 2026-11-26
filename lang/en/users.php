<?php

return [
    'resource' => [
        'singular' => 'User',
        'plural' => 'Users',
    ],
    'fields' => [
        'name' => 'Name',
        'email' => 'Email',
        'password' => 'Password',
        'role' => 'Role',
        'phone' => 'Phone number',
        'phone_masked' => 'Phone',
        'status' => 'Status',
        'suspension_reason' => 'Suspension reason',
        'suspended_at' => 'Suspended at',
        'last_login_at' => 'Last login',
        'created_at' => 'Created at',
    ],
    'roles' => [
        'admin' => 'Administrator',
        'manager' => 'Operations manager',
        'finance' => 'Finance',
        'agent' => 'Sales agent',
    ],
    'statuses' => [
        'active' => 'Active',
        'suspended' => 'Suspended',
    ],
    'actions' => [
        'suspend' => 'Suspend account',
        'reactivate' => 'Reactivate',
        'suspend_heading' => 'Suspend user account',
        'suspend_description' => 'All sessions will be terminated immediately and direct permissions revoked.',
        'reactivate_heading' => 'Reactivate account',
    ],
    'messages' => [
        'account_suspended' => 'This account has been suspended. Please contact an administrator.',
        'suspended_success' => 'Account suspended.',
        'reactivated_success' => 'Account reactivated.',
        'cannot_suspend_self' => 'You cannot suspend your own account.',
        'phone_hint' => 'Leave empty to keep the current number.',
    ],
];
