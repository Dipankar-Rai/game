<?php

/*
 * The games on the home page, by category. Each category is a tab,
 * and the first one is shown by default.
 *
 * To add a game: add it here and put its picture (1200 x 900) in
 * public/images/games/{key}.webp.
 * A game without a "url" is shown as coming soon.
 */
return [
    'games' => [
        'name' => 'Card and crash games',
        'games' => [
            'teen-patti' => ['name' => 'Teen Patti', 'text' => 'Three cards, one pot, three computer players', 'url' => '/games/teen-patti'],
            'rummy' => ['name' => 'Rummy', 'text' => '13 cards against the computer', 'url' => '/games/rummy'],
            'sky-rush' => ['name' => 'Sky Rush', 'text' => 'Cash out before the plane flies away', 'url' => '/games/sky-rush'],
        ],
    ],
    'sports' => [
        'name' => 'Sports',
        'games' => [
            'cricket' => ['name' => 'Cricket', 'text' => 'Coming soon'],
            'football' => ['name' => 'Football', 'text' => 'Coming soon'],
        ],
    ],
];
