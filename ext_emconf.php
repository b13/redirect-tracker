<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Redirect Tracker',
    'description' => 'Counts hits on TYPO3 redirects and QR codes and shows when, where, and on what device they are used, in the redirect form and on the dashboard.',
    'category' => 'be',
    'author' => 'b13 GmbH',
    'author_email' => 'typo3@b13.com',
    'author_company' => 'b13 GmbH',
    'state' => 'stable',
    'version' => '1.0.0',
    'constraints' => [
        'depends' => [
            'php' => '8.2.0-8.5.99',
            'typo3' => '14.0.0-14.99.99',
            'redirects' => '14.0.0-14.99.99',
            'view_tracker' => '1.0.0-1.99.99',
        ],
        'conflicts' => [],
        'suggests' => [
            'dashboard' => '14.0.0-14.99.99',
            'view_tracker_pro' => '',
        ],
    ],
];
