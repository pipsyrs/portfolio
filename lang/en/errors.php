<?php

return [
    'eyebrow' => 'Error :code',
    'home' => 'Back to home',
    'back' => 'Go back',
    'client' => ['title' => 'Request not allowed', 'text' => 'This request couldn’t be completed. Check the address and try again.'],
    'server' => ['title' => 'Something went wrong', 'text' => 'An unexpected error occurred on our side. Please try again in a moment.'],
    'codes' => [
        401 => ['title' => 'Sign in required', 'text' => 'You need to sign in to view this page.'],
        403 => ['title' => 'Access denied', 'text' => 'You don’t have permission to view this page.'],
        404 => ['title' => 'Page not found', 'text' => 'The page you’re looking for doesn’t exist or has been moved.'],
        405 => ['title' => 'Method not allowed', 'text' => 'This page can’t be opened that way. Go back and try again.'],
        419 => ['title' => 'Page expired', 'text' => 'Your session has expired. Go back, refresh the page and try again.'],
        429 => ['title' => 'Too many requests', 'text' => 'You’re going a little fast. Please wait a moment and try again.'],
        500 => ['title' => 'Something went wrong', 'text' => 'An unexpected error occurred on our side. Please try again in a moment.'],
        503 => ['title' => 'Under maintenance', 'text' => 'The site is being updated and will be back shortly.'],
    ],
];
