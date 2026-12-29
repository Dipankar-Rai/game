<?php

return [
    // Coins are free and have no cash value. They must never be sold, transferred or withdrawn.
    'welcome_coins' => 1000,
    'daily_coins' => 500,

    // The daily bonus resets at midnight in this timezone.
    'timezone' => 'Asia/Kolkata',

    'minimum_age' => 18,

    // Smallest and largest stake: the boot in Teen Patti, the value of one point in Rummy
    // (80 points are held at the start), and the coins played in Sky Rush.
    'stakes' => [
        'teen-patti' => ['min' => 5, 'max' => 50],
        'rummy' => ['min' => 1, 'max' => 5],
        'sky-rush' => ['min' => 10, 'max' => 500],
    ],
];
