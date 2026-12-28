<?php

return [
    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'users'],
        'customer' => ['driver' => 'session', 'provider' => 'users'],
    ],
];
