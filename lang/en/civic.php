<?php

return [
    'status' => [
        'open' => 'Open',
        'acknowledged' => 'Seen by leader',
        'in_progress' => 'Work started',
        'done' => 'Done',
        'reopened' => 'Reopened by residents',
    ],
    'severity' => [
        'annoying' => 'Annoying',
        'serious' => 'Serious',
        'urgent' => 'Urgent',
    ],
    'category' => [
        'water' => 'Water',
        'roads' => 'Roads',
        'security' => 'Security',
        'health' => 'Health',
        'schools' => 'Schools',
        'sanitation' => 'Waste and drainage',
        'electricity' => 'Electricity',
        'markets' => 'Markets',
        'environment' => 'Environment',
        'other' => 'Other',
    ],
    'verdict' => [
        'fixed' => 'Yes, fully',
        'partly' => 'Partly',
        'not_fixed' => 'Not fixed',
    ],
    'praise' => [
        'fast_response' => 'Fast response',
        'kept_us_updated' => 'Kept us updated',
        'good_quality_work' => 'Good quality work',
        'listened_to_residents' => 'Listened to residents',
    ],
    'channel' => [
        'app' => 'online',
        'sms' => 'by SMS',
        'campaign' => 'raised during the campaign',
    ],
    'trend' => [
        'new' => 'New',
        'rising' => 'Rising',
        'steady' => 'Steady',
        'falling' => 'Falling',
    ],
    'office' => [
        'mca' => 'MCA',
        'mp' => 'MP',
        'governor' => 'Governor',
        'senator' => 'Senator',
        'women_rep' => 'Woman Representative',
    ],
    'residents_count' => '{1} :count resident|[2,*] :count residents',
    'areas_count' => '{1} :count area|[2,*] :count areas',
    'stars_count' => '{1} :count star|[2,*] :count stars',
    'stars_out_of_five' => ':stars out of 5 stars',
    'demo' => [
        'banner' => 'Demo site. Reports here do not reach any real leader. Please do not include real names, phone numbers or private details.',
        'code' => 'Demo site: your code is :code. On the live site it arrives by SMS.',
        'guide' => 'Open the demo guide',
    ],
    'none_yet' => 'None yet',
    'skip_to_content' => 'Skip to content',
    'pagination' => 'Pages',
    'page_of' => 'Page :page of :pages',
    'footer' => [
        'non_partisan' => 'A non-partisan platform for residents and their elected leaders.',
        'privacy' => 'Privacy notice',
    ],
];
