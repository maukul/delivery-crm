<?php

return [
    'unique_name' => 'The name «:name» is already taken here.',
    'postal_code' => [
        'ukraine' => 'A Ukrainian postal code has 5 digits.',
        'general' => 'A postal code has 2 to 10 Latin letters, digits, spaces and hyphens, and starts and ends with a letter or digit.',
    ],
    'settlement' => [
        'duplicate' => 'The settlement «:name» already exists here.',
        'region_country' => 'The region is not in the chosen country.',
        'district_region' => 'The district is not in the chosen region.',
        'district_without_region' => 'Choose a region before choosing a district.',
    ],
    'transfer' => [
        'confirm' => 'Moving the record also moves: :items. Move them?',
        'done' => 'Moved along with the record: :items.',
        'conflict' => 'After the move these settlements would duplicate existing ones: :pairs.',
    ],
];
