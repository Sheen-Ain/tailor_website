<?php

return [
    // Fractions the master writes after the whole inches, e.g. 40 1/2 means 40.5
    'fractions' => [
        '1/5' => 0.2,
        '1/4' => 0.25,
        '2/5' => 0.4,
        '1/2' => 0.5,
        '3/5' => 0.6,
        '3/4' => 0.75,
        '4/5' => 0.8,
    ],

    // Where the + button starts when a size is still empty (inches). Only a starting point.
    'starts' => [
        'length' => 40,
        'chest' => 40,
        'waist' => 34,
        'hip' => 40,
        'shoulder' => 18,
        'sleeve' => 24,
        'collar' => 16,
        'cuff' => 9,
        'daman' => 22,
        'thigh' => 24,
        'bottom' => 9,
    ],

    // What can be ordered. 'price' is the default rate, which can be changed on each order.
    'items' => [
        'suit' => ['parts' => ['kameez', 'shalwar'], 'price' => 1500],
        'waistcoat' => ['parts' => ['waistcoat'], 'price' => null],
        'coat' => ['parts' => ['coat'], 'price' => null],
    ],

    'parts' => [
        'kameez' => [
            'image' => 'images/garments/kameez.png',
            'fields' => ['length', 'chest', 'waist', 'hip', 'shoulder', 'sleeve', 'collar', 'cuff', 'daman'],
            'options' => [
                'collar_style' => ['band', 'shirt'],
                'sleeve_end' => ['cuff', 'plain'],
                'front_pocket' => ['yes', 'no'],
                'side_pockets' => ['yes', 'no'],
                'fitting' => ['loose', 'regular', 'slim'],
            ],
        ],
        'shalwar' => [
            'image' => 'images/garments/shalwar.png',
            'fields' => ['length', 'waist', 'thigh', 'bottom'],
            'options' => [
                'pocket' => ['yes', 'no'],
                'fitting' => ['loose', 'regular', 'slim'],
            ],
        ],
        'waistcoat' => [
            'image' => 'images/garments/waistcoat.png',
            'fields' => ['length', 'chest', 'waist', 'shoulder'],
            'options' => [
                'fitting' => ['loose', 'regular', 'slim'],
            ],
        ],
        'coat' => [
            'image' => 'images/garments/coat.png',
            'fields' => ['length', 'chest', 'waist', 'hip', 'shoulder', 'sleeve'],
            'options' => [
                'fitting' => ['loose', 'regular', 'slim'],
            ],
        ],
    ],
];