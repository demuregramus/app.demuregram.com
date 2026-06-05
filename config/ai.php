<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Content Generation Publication Mode
    |--------------------------------------------------------------------------
    |
    | This option controls whether the generated AI content is published
    | automatically to the feed, or presented to the user for final review
    | inside the existing composer before being published.
    |
    | Supported: "review" (recommended for premium feel), "publish"
    |
    */
    'publish_mode' => env('AI_PUBLISH_MODE', 'review'),
];
