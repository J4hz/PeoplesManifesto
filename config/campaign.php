<?php

return [

    /*
    | Each seat declares its results on its own IEBC form. The polling station
    | copy is the "A" form, the one agents photograph.
    */
    'offices' => [
        'mca' => ['title' => 'Member of County Assembly', 'short' => 'MCA', 'form' => 'Form 36A'],
        'mp' => ['title' => 'Member of Parliament', 'short' => 'MP', 'form' => 'Form 35A'],
        'women_rep' => ['title' => 'County Woman Representative', 'short' => 'Woman Rep', 'form' => 'Form 39A'],
        'senator' => ['title' => 'Senator', 'short' => 'Senator', 'form' => 'Form 38A'],
        'governor' => ['title' => 'Governor', 'short' => 'Governor', 'form' => 'Form 37A'],
    ],

    // Version of the consent sentences people see. Bump it whenever the wording changes.
    'consent_version' => 'v2',

    'checks' => [
        // A form photo further than this from its station is flagged for a supervisor.
        'max_distance_m' => 300,
        // Same rule for agent check-in in the morning.
        'check_in_distance_m' => 300,
    ],

    'payouts' => [
        // Paid once per verified station form, in whole shillings. Set per campaign before election day.
        'amount' => (int) env('AGENT_PAYOUT_AMOUNT', 1000),
        'max_attempts' => 3,
    ],

    'agent_codes' => [
        'ttl_minutes' => 15,
        'max_attempts' => 5,
    ],

    'incident_types' => [
        'late_opening' => 'Station opened late',
        'agent_denied' => 'Agent denied entry',
        'kiems_failure' => 'KIEMS kit not working',
        'voter_turned_away' => 'Voters turned away',
        'disorder' => 'Disorder or intimidation',
        'other' => 'Something else',
    ],
];
