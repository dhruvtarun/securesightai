<?php
// PIB feed configuration — add or edit feed URLs as needed.
// Example: Press Information Bureau provides regional and topic RSS feeds.
return [
    // default English press releases (RSS)
    'feeds' => [
        'https://pib.gov.in/PressReleaseRSS.aspx?Language=EN'
    ],
    'cache_ttl' => 300, // seconds
];
