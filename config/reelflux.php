<?php

return [
    'web_base_url' => rtrim((string) env('REELFLUX_WEB_URL', 'https://reelflux.nanika.moe'), '/'),
    'api_base_url' => rtrim((string) env('REELFLUX_API_URL', 'https://mobile-api.nanika.moe'), '/'),
    'discord_url' => (string) env('REELFLUX_DISCORD_URL', 'https://discord.gg/R5xtRUZyK7'),
    'deeplink_scheme' => (string) env('NATIVEPHP_DEEPLINK_SCHEME', 'reelflux-n'),
    'shell_commit' => (string) env('NATIVEPHP_OTA_SHELL_COMMIT', ''),
    'dramatip_hosts' => [
        'https://www.dramatip.net',
        'https://www.dramaexpress.net',
    ],
    'categories' => [
        ['id' => '', 'label' => 'All Latest'],
        ['id' => 'revenge', 'label' => 'Revenge'],
        ['id' => 'romance', 'label' => 'Romance'],
        ['id' => 'ceo-billionaire', 'label' => 'CEO & Billionaire'],
        ['id' => 'rich-family', 'label' => 'Rich Family'],
        ['id' => 'second-chance', 'label' => 'Second Chance'],
        ['id' => 'strong-women', 'label' => 'Strong Women'],
        ['id' => 'family-drama', 'label' => 'Family Drama'],
        ['id' => 'hidden-identity', 'label' => 'Hidden Identity'],
        ['id' => 'enemies-to-lovers', 'label' => 'Enemies to Lovers'],
        ['id' => 'marriage-love', 'label' => 'Marriage & Love'],
        ['id' => 'fantasy', 'label' => 'Fantasy'],
        ['id' => 'historical', 'label' => 'Historical'],
    ],
    'report_reasons' => [
        'wrong-content' => 'Wrong show or episode',
        'broken-playback' => 'Stops or does not play',
        'bad-audio-subs' => 'No sound or wrong subtitles',
        'other' => 'Other',
    ],
    'playback_speeds' => [1.0, 1.25, 1.5, 2.0],
];
