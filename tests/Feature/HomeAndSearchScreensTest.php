<?php

use App\Models\AppSetting;
use App\Models\CachedPayload;
use App\Models\WatchHistory;
use App\Services\ReelfluxSyncClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Native\Mobile\AsyncTask;
use Native\Mobile\Testing\Native;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'reelflux.api_base_url' => 'https://reelflux.nanika.moe',
        'reelflux.deeplink_scheme' => 'reelflux',
        'reelflux.dramatip_hosts' => ['https://www.dramatip.net'],
    ]);

    Carbon::setTestNow(Carbon::createFromTimestampMs(1_766_650_000_000));
    AsyncTask::fake();
    Native::fakeBridge();
    Http::preventStrayRequests();
});

afterEach(function (): void {
    AsyncTask::clearFake();
    Carbon::setTestNow();
});

/**
 * @param  list<array{slug: string, title: string, poster?: string, episodes?: int, rating?: float, language?: string, genres?: list<string>}>  $cards
 */
function buildDramaTipListHtml(array $cards): string
{
    $articles = [];

    foreach ($cards as $card) {
        $slug = $card['slug'];
        $title = e($card['title']);
        $poster = e($card['poster'] ?? "https://cdn.example.com/{$slug}.jpg");
        $episodes = $card['episodes'] ?? 40;
        $rating = isset($card['rating']) ? number_format($card['rating'], 1) : '9.2';
        $language = e($card['language'] ?? 'EN');
        $genres = $card['genres'] ?? ['Romance', 'Drama'];

        $genreLinks = implode('', array_map(
            static fn (string $genre): string => '<a href="/category/'.strtolower(str_replace(' ', '-', $genre)).'">'.e($genre).'</a>',
            $genres,
        ));

        $articles[] = <<<HTML
        <article>
            <a href="/series/{$slug}">
                <img src="{$poster}" alt="{$title}" />
                <h3>{$title}</h3>
            </a>
            <span>EP {$episodes}</span>
            <span><svg></svg>{$rating}</span>
            <span class="bg-[#1f6f7e]">{$language}</span>
            {$genreLinks}
        </article>
        HTML;
    }

    return '<html><body>'.implode("\n", $articles).'</body></html>';
}

function seedSignedInViewer(string $token = 'tok_home_123'): void
{
    AppSetting::setValue(ReelfluxSyncClient::SETTING_BEARER_TOKEN, Crypt::encryptString($token));
    AppSetting::setValue(ReelfluxSyncClient::SETTING_USER_JSON, json_encode([
        'id' => 'usr_1',
        'name' => 'Vikas',
        'email' => 'vikas@example.com',
        'image' => null,
    ], JSON_THROW_ON_ERROR));
    AppSetting::setValue(ReelfluxSyncClient::SETTING_LAST_USER_ID, 'usr_1');
    AppSetting::setValue(ReelfluxSyncClient::SETTING_LAST_SESSION_CHECK_MS, (string) now()->getTimestampMs());
}

/**
 * @param  array<string, mixed>  $overrides
 */
function seedWatchHistoryRow(string $slug, array $overrides = []): WatchHistory
{
    return WatchHistory::query()->create(array_merge([
        'slug' => $slug,
        'title' => ucwords(str_replace('-', ' ', $slug)),
        'poster' => "https://cdn.example.com/{$slug}.jpg",
        'episode_number' => 3,
        'episodes_count' => 20,
        'watched' => [1, 2, 3],
        'resume_seconds' => 95,
        'deleted' => false,
        'dirty' => false,
        'synced' => false,
        'updated_at_ms' => 1_766_650_000_000,
    ], $overrides));
}

function fakeDefaultCatalogHttp(): void
{
    $page1Cards = [
        [
            'slug' => 'midnight-ceo',
            'title' => 'Midnight CEO',
            'episodes' => 60,
            'rating' => 9.5,
            'language' => 'EN',
            'genres' => ['Romance', 'CEO'],
        ],
        [
            'slug' => 'fallen-heiress',
            'title' => 'Fallen Heiress',
            'episodes' => 45,
            'rating' => 9.1,
            'language' => 'EN',
            'genres' => ['Revenge'],
        ],
    ];

    $page2Cards = [
        [
            'slug' => 'secret-twin',
            'title' => 'Secret Twin',
            'episodes' => 52,
            'rating' => 8.8,
            'language' => 'EN',
            'genres' => ['Family Drama'],
        ],
    ];

    $revengeCards = [
        [
            'slug' => 'blade-of-revenge',
            'title' => 'Blade of Revenge',
            'episodes' => 70,
            'rating' => 9.4,
            'language' => 'EN',
            'genres' => ['Revenge'],
        ],
    ];

    Http::fake([
        'https://www.dramatip.net/series' => Http::response(buildDramaTipListHtml($page1Cards), 200),
        'https://www.dramatip.net/series/page/2' => Http::response(buildDramaTipListHtml($page2Cards), 200),
        'https://www.dramatip.net/series/page/3' => Http::response('<html><body>NEXT_HTTP_ERROR_FALLBACK;404</body></html>', 200),
        'https://www.dramatip.net/category/revenge' => Http::response(buildDramaTipListHtml($revengeCards), 200),
        'https://www.dramatip.net/category/revenge/page/2' => Http::response('<html><body>NEXT_HTTP_ERROR_FALLBACK;404</body></html>', 200),
    ]);
}

/**
 * Collect every node type in a rendered wire tree.
 *
 * @param  array<string, mixed>  $node
 * @return list<string>
 */
function collectTreeNodeTypes(array $node): array
{
    $types = [];

    if (isset($node['type']) && is_string($node['type'])) {
        $types[] = $node['type'];
    }

    foreach ($node['children'] ?? [] as $child) {
        if (is_array($child)) {
            array_push($types, ...collectTreeNodeTypes($child));
        }
    }

    return $types;
}

/**
 * Count chip nodes rendered in a tree.
 *
 * @param  array<string, mixed>  $node
 * @return list<string>
 */
function collectChipLabels(array $node): array
{
    $labels = [];

    if (($node['type'] ?? null) === 'chip' && isset($node['props']['label']) && is_string($node['props']['label'])) {
        $labels[] = $node['props']['label'];
    }

    foreach ($node['children'] ?? [] as $child) {
        if (is_array($child)) {
            array_push($labels, ...collectChipLabels($child));
        }
    }

    return $labels;
}

/**
 * Find the first node matching a predicate in the wire tree.
 *
 * @param  array<string, mixed>  $node
 * @param  callable(array<string, mixed>): bool  $predicate
 * @return array<string, mixed>|null
 */
function findTreeNode(array $node, callable $predicate): ?array
{
    if ($predicate($node)) {
        return $node;
    }

    foreach ($node['children'] ?? [] as $child) {
        if (is_array($child)) {
            $match = findTreeNode($child, $predicate);
            if ($match !== null) {
                return $match;
            }
        }
    }

    return null;
}

it('renders the HomeScreen hero card, 13 category pills, and catalog grid cards', function (): void {
    fakeDefaultCatalogHttp();

    $screen = Native::visit('/')
        ->assertAccessible()
        ->assertSee('Spotlight')
        ->assertSee('Newest')
        ->assertSee('Midnight CEO')
        ->assertSee('60 episodes')
        ->assertSee('9.5')
        ->assertSee('Romance · CEO')
        ->assertSee('Watch episode 1')
        ->assertSee('Details')
        ->assertSee('Surprise me')
        ->assertSee('My diary')
        ->assertSee('The catalog')
        ->assertSee('Fallen Heiress')
        ->assertSee('Page 1')
        ->assertDontSee('Up next');

    $chipLabels = collectChipLabels($screen->tree());
    expect($chipLabels)->toHaveCount(13);
    expect($chipLabels)->toBe([
        'All Latest',
        'Revenge',
        'Romance',
        'CEO & Billionaire',
        'Rich Family',
        'Second Chance',
        'Strong Women',
        'Family Drama',
        'Hidden Identity',
        'Enemies to Lovers',
        'Marriage & Love',
        'Fantasy',
        'Historical',
    ]);

    expect($screen->get('page'))->toBe(1);
    expect($screen->get('items'))->toHaveCount(2);
    expect(collectTreeNodeTypes($screen->tree()))->not->toContain('unknown');

    $screen->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'featured-hero-card')
        ->assertElement('button', fn (array $node): bool => ($node['ref'] ?? null) === 'page-prev-btn' && ($node['props']['disabled'] ?? false) === true)
        ->assertElement('button', fn (array $node): bool => ($node['ref'] ?? null) === 'page-next-btn' && ($node['props']['disabled'] ?? false) === false);
});

it('switches categories and paginates forward and backward on HomeScreen', function (): void {
    fakeDefaultCatalogHttp();

    $screen = Native::visit('/')
        ->assertSee('Midnight CEO')
        ->assertSee('Page 1');

    $screen->press('nextPage')
        ->assertSet('page', 2)
        ->assertSee('Secret Twin')
        ->assertSee('Page 2');

    $screen->press('previousPage')
        ->assertSet('page', 1)
        ->assertSee('Midnight CEO')
        ->assertSee('Page 1');

    $screen->toggle('selectCategory("revenge")', true)
        ->assertSet('category', 'revenge')
        ->assertSet('page', 1)
        ->assertSee('Blade of Revenge')
        ->assertSee('Revenge')
        ->assertDontSee('Fallen Heiress')
        ->assertSee('Midnight CEO');

    $screen->press('nextPage')
        ->assertSet('page', 2)
        ->assertSet('hasNextPage', false)
        ->assertSee('No more dramas on Page 2')
        ->assertElement('button', fn (array $node): bool => ($node['ref'] ?? null) === 'page-next-btn' && ($node['props']['disabled'] ?? false) === true);

    $screen->toggle('selectCategory("")', true)
        ->assertSet('category', '')
        ->assertSet('page', 1)
        ->assertSee('All Latest')
        ->assertSee('Fallen Heiress');
});

it('shows Continue Watching rail and handles signed-out remove by deleting local WatchHistory row', function (): void {
    fakeDefaultCatalogHttp();

    seedWatchHistoryRow('midnight-ceo', [
        'title' => 'Midnight CEO',
        'episode_number' => 4,
        'episodes_count' => 60,
        'resume_seconds' => 125,
        'updated_at_ms' => 1_766_650_010_000,
    ]);

    seedWatchHistoryRow('old-flame', [
        'title' => 'Old Flame',
        'episode_number' => 2,
        'episodes_count' => 30,
        'resume_seconds' => 45,
        'updated_at_ms' => 1_766_650_005_000,
    ]);

    $screen = Native::visit('/')
        ->assertAccessible()
        ->assertSee('Up next')
        ->assertSee('Local')
        ->assertSee('Old Flame')
        ->assertSee('Episode 4 of 60 · 2:05')
        ->assertSee('Episode 2 of 30 · 0:45')
        ->assertSee('Continue episode 4')
        ->assertElement('progress_bar');

    $removeNode = findTreeNode(
        $screen->tree(),
        fn (array $node): bool => ($node['props']['a11y_label'] ?? null) === 'Remove from history',
    );
    expect($removeNode)->not->toBeNull();

    $screen->press('removeHistoryItem("old-flame")')
        ->assertDontSee('Old Flame')
        ->assertSee('Midnight CEO');

    expect(WatchHistory::query()->where('slug', 'old-flame')->exists())->toBeFalse();
    expect(WatchHistory::query()->where('slug', 'midnight-ceo')->exists())->toBeTrue();
});

it('shows Archive button and marks WatchHistory row deleted when signed in', function (): void {
    seedSignedInViewer();

    Http::fake([
        'https://www.dramatip.net/series' => Http::response(buildDramaTipListHtml([
            [
                'slug' => 'midnight-ceo',
                'title' => 'Midnight CEO',
                'episodes' => 60,
                'rating' => 9.5,
                'language' => 'EN',
                'genres' => ['Romance'],
            ],
        ]), 200),
        'https://reelflux.nanika.moe/api/history' => Http::response([
            'items' => [
                ['slug' => 'old-flame', 'updatedAt' => 1_766_650_020_000],
            ],
        ], 200),
    ]);

    seedWatchHistoryRow('old-flame', [
        'title' => 'Old Flame',
        'episode_number' => 7,
        'episodes_count' => 30,
        'resume_seconds' => 62,
        'synced' => true,
        'updated_at_ms' => 1_766_650_010_000,
    ]);

    $screen = Native::visit('/')
        ->assertAccessible()
        ->assertSee('Synced')
        ->assertSee('Up next')
        ->assertSee('Open diary')
        ->assertSee('Old Flame');

    $archiveNode = findTreeNode(
        $screen->tree(),
        fn (array $node): bool => ($node['props']['a11y_label'] ?? null) === 'Move to archive',
    );
    expect($archiveNode)->not->toBeNull();

    $screen->press('removeHistoryItem("old-flame")')
        ->assertDontSee('Old Flame');

    $archived = WatchHistory::query()->where('slug', 'old-flame')->first();
    expect($archived)->not->toBeNull();
    expect($archived->deleted)->toBeTrue();
    expect($archived->dirty)->toBeFalse();
    expect($archived->synced)->toBeTrue();

    Http::assertSent(function (Request $request): bool {
        return $request->method() === 'PUT'
            && $request->url() === 'https://reelflux.nanika.moe/api/history'
            && ($request->data()['items'][0]['slug'] ?? null) === 'old-flame'
            && ($request->data()['items'][0]['deleted'] ?? null) === true;
    });
});

it('navigates from HomeScreen to /series/{slug} and /watch/{slug}/{ep}', function (): void {
    fakeDefaultCatalogHttp();

    seedWatchHistoryRow('resume-me', [
        'title' => 'Resume Me',
        'episode_number' => 8,
        'episodes_count' => 25,
        'resume_seconds' => 12,
        'updated_at_ms' => 1_766_650_009_000,
    ]);

    Native::visit('/')
        ->tap('featured-details-btn')
        ->assertNavigatedTo('/series/midnight-ceo');

    Native::visit('/')
        ->tap('featured-play-btn')
        ->assertNavigatedTo('/watch/midnight-ceo/1');

    Native::visit('/')
        ->press('resumeSeries("resume-me", 8)')
        ->assertNavigatedTo('/watch/resume-me/8');

    Native::visit('/')
        ->tap('Fallen Heiress')
        ->assertNavigatedTo('/series/fallen-heiress');

    Native::visit('/')
        ->assertMissingElement('pressable', fn (array $node): bool => ($node['props']['ref'] ?? null) === 'header-search-btn')
        ->tap('tab-search')
        ->assertReplacedWith('/search');

    Native::visit('/')
        ->tap('header-sync-pill')
        ->assertNavigatedTo('/account');
});

it('renders HomeScreen cleanly on Android with zero accessibility or unknown element errors', function (): void {
    fakeDefaultCatalogHttp();

    seedWatchHistoryRow('midnight-ceo', [
        'title' => 'Midnight CEO',
        'episode_number' => 2,
        'episodes_count' => 60,
        'resume_seconds' => 33,
    ]);

    $screen = Native::visit('/', platform: 'android')
        ->assertAccessible()
        ->assertSee('Midnight CEO')
        ->assertSee('Up next')
        ->assertSee('Fallen Heiress');

    expect(collectChipLabels($screen->tree()))->toHaveCount(13);
    expect(collectTreeNodeTypes($screen->tree()))->not->toContain('unknown');
});

it('renders SearchScreen search bar, quick category chips, and executes title searches', function (): void {
    Http::fake([
        'https://www.dramatip.net/search?q=ceo' => Http::response(buildDramaTipListHtml([
            [
                'slug' => 'midnight-ceo',
                'title' => 'Midnight CEO',
                'episodes' => 60,
                'rating' => 9.5,
                'language' => 'EN',
                'genres' => ['Romance'],
            ],
            [
                'slug' => 'billionaire-contract',
                'title' => 'Billionaire Contract',
                'episodes' => 48,
                'rating' => 8.9,
                'language' => 'EN',
                'genres' => ['CEO & Billionaire'],
            ],
        ]), 200),
        'https://www.dramatip.net/category/revenge' => Http::response(buildDramaTipListHtml([
            [
                'slug' => 'sweet-revenge',
                'title' => 'Sweet Revenge',
                'episodes' => 35,
                'rating' => 9.0,
                'language' => 'EN',
                'genres' => ['Revenge'],
            ],
        ]), 200),
    ]);

    $screen = Native::visit('/search')
        ->assertAccessible()
        ->assertNavTitle('Search')
        ->assertSee('Browse Genres')
        ->assertSee('Direct Link Shortcut')
        ->assertElement('outlined_text_input', fn (array $node): bool => ($node['ref'] ?? null) === 'search-input');

    expect(collectChipLabels($screen->tree()))->toHaveCount(13);
    expect(collectTreeNodeTypes($screen->tree()))->not->toContain('unknown');

    $screen->toggle('selectCategory("revenge")', true)
        ->assertSet('selectedCategory', 'revenge')
        ->assertSee('Sweet Revenge')
        ->assertAccessible();

    $screen->input('search-input', 'ceo')
        ->assertSet('query', 'ceo')
        ->assertSet('hasSearched', true)
        ->assertSee('Midnight CEO')
        ->assertSee('Billionaire Contract')
        ->assertElement('lazy_grid')
        ->assertAccessible();

    $screen->press('openSeries("midnight-ceo")')
        ->assertNavigatedTo('/series/midnight-ceo');
});

it('detects pasted episode link on SearchScreen and navigates to /watch/my-drama/12 or /series/my-drama', function (): void {
    $detected = Native::visit('/search')
        ->input('search-input', '/series/my-drama/episode-12')
        ->assertAccessible()
        ->assertSee('Direct Link Detected')
        ->assertSee('My Drama')
        ->assertSee('EP 12')
        ->assertSee('Series: my-drama')
        ->assertSee('Episode 12')
        ->assertSee('Open Episode 12')
        ->assertElement('column', fn (array $node): bool => ($node['ref'] ?? null) === 'direct-link-card');

    expect($detected->get('detectedLink'))->toBe([
        'slug' => 'my-drama',
        'episode' => 12,
    ]);

    $detected->tap('open-detected-link-btn')
        ->assertNavigatedTo('/watch/my-drama/12');

    Native::visit('/search')
        ->input('search-input', '/series/my-drama/episode-12')
        ->tap('open-detected-series-btn')
        ->assertNavigatedTo('/series/my-drama');

    Native::visit('/search')
        ->submit('search-input', '/series/my-drama/episode-12')
        ->assertNavigatedTo('/watch/my-drama/12');
});

it('detects pasted full Reelflux URL on SearchScreen and navigates directly to /series/my-drama', function (): void {
    $detected = Native::visit('/search')
        ->input('search-input', 'https://reelflux.nanika.moe/series/my-drama')
        ->assertAccessible()
        ->assertSee('Direct Link Detected')
        ->assertSee('My Drama')
        ->assertSee('Series: my-drama')
        ->assertSee('Open Series')
        ->assertDontSee('Open Episode');

    expect($detected->get('detectedLink'))->toBe([
        'slug' => 'my-drama',
        'episode' => null,
    ]);

    $detected->tap('open-detected-link-btn')
        ->assertNavigatedTo('/series/my-drama');

    Native::visit('/search')
        ->submit('search-input', 'https://reelflux.nanika.moe/series/my-drama')
        ->assertNavigatedTo('/series/my-drama');
});

it('renders SearchScreen cleanly on Android with zero accessibility or unknown element errors', function (): void {
    seedWatchHistoryRow('recent-drama', [
        'title' => 'Recent Drama',
        'episode_number' => 5,
        'episodes_count' => 30,
        'resume_seconds' => 42,
    ]);

    $screen = Native::visit('/search', platform: 'android')
        ->assertAccessible()
        ->assertSee('Browse Genres')
        ->assertSee('Recently Watched')
        ->assertSee('Recent Drama');

    expect(collectChipLabels($screen->tree()))->toHaveCount(13);
    expect(collectTreeNodeTypes($screen->tree()))->not->toContain('unknown');

    $screen->press('resumeSeries("recent-drama", 5)')
        ->assertNavigatedTo('/watch/recent-drama/5');
});

it('displays featured drama synopsis from cached series detail and falls back to genres cleanly', function (): void {
    fakeDefaultCatalogHttp();

    CachedPayload::query()->create([
        'cache_key' => 'dramatip:series:midnight-ceo',
        'payload' => json_encode([
            'slug' => 'midnight-ceo',
            'bookId' => 'book_1',
            'title' => 'Midnight CEO',
            'poster' => 'https://cdn.example.com/midnight-ceo.jpg',
            'synopsis' => 'A hidden billionaire returns to expose corporate betrayal and reclaim his family legacy.',
            'episodesCount' => 60,
            'rating' => 9.5,
            'language' => 'EN',
            'source' => 'DramaBox',
            'genres' => ['Romance', 'CEO'],
            'episodes' => [],
        ], JSON_THROW_ON_ERROR),
        'expires_at_ms' => now()->addHour()->getTimestampMs(),
    ]);

    Native::visit('/')
        ->assertSee('A hidden billionaire returns to expose corporate betrayal and reclaim his family legacy.')
        ->assertSee('Romance · CEO')
        ->assertElement('text', fn (array $node): bool => ($node['ref'] ?? null) === 'featured-synopsis'
            && (int) ($node['props']['max_lines'] ?? 0) === 2);
});

it('syncs history automatically on HomeScreen with a 30s throttle and clears expired sessions cleanly', function (): void {
    seedSignedInViewer('tok_auto_sync');
    $historyGets = 0;

    Http::fake([
        'https://www.dramatip.net/series' => Http::response(buildDramaTipListHtml([
            [
                'slug' => 'midnight-ceo',
                'title' => 'Midnight CEO',
                'episodes' => 60,
                'rating' => 9.5,
                'language' => 'EN',
                'genres' => ['Romance'],
            ],
        ]), 200),
        'https://reelflux.nanika.moe/api/history' => function (Request $request) use (&$historyGets) {
            if ($request->method() === 'GET') {
                $historyGets++;

                return Http::response([
                    'items' => [
                        [
                            'slug' => 'synced-from-server',
                            'title' => 'Synced From Server',
                            'poster' => 'https://cdn.example.com/synced.jpg',
                            'episodeNumber' => 6,
                            'episodesCount' => 24,
                            'watched' => [1, 2, 3, 4, 5, 6],
                            'resumeSeconds' => 45,
                            'updatedAt' => 1_766_650_005_000,
                            'deleted' => false,
                        ],
                    ],
                ], 200);
            }

            return Http::response(['items' => []], 200);
        },
    ]);

    $screen = Native::visit('/')
        ->assertSet('isSignedIn', true)
        ->assertSee('Synced From Server');

    expect($historyGets)->toBe(1);

    // Rapid resume within 30s must be throttled.
    Carbon::setTestNow(Carbon::now()->addSeconds(10));
    $screen->instance()->onResume();
    expect($historyGets)->toBe(1);

    // Resume after 30s triggers a fresh sync.
    Carbon::setTestNow(Carbon::now()->addSeconds(25));
    $screen->instance()->onResume();
    expect($historyGets)->toBe(2);

    // Expired session updates isSignedIn to false cleanly on resume.
    AppSetting::setValue(ReelfluxSyncClient::SETTING_EXPIRES_AT, (string) Carbon::now()->subMinute()->getTimestamp());
    $screen->instance()->onResume();
    expect($screen->instance()->isSignedIn)->toBeFalse();
    expect($screen->instance()->user)->toBeNull();
});

it('shows Connection error with Retry instead of empty state when HomeScreen or SearchScreen hits upstream network failures', function (): void {
    $page1Cards = [
        [
            'slug' => 'midnight-ceo',
            'title' => 'Midnight CEO',
            'episodes' => 60,
            'rating' => 9.5,
            'language' => 'EN',
            'genres' => ['Romance'],
        ],
    ];

    Http::fake([
        'https://www.dramatip.net/series' => Http::response(buildDramaTipListHtml($page1Cards), 200),
        'https://www.dramatip.net/series/page/2' => Http::response('Service unavailable', 503),
        'https://www.dramatip.net/search?q=failing' => Http::response('Service unavailable', 503),
        'https://www.dramatip.net/category/fantasy' => Http::response('Service unavailable', 503),
    ]);

    Native::visit('/')
        ->assertSee('Midnight CEO')
        ->press('nextPage')
        ->assertSet('page', 2)
        ->assertSee('Connection error')
        ->assertSee('Retry')
        ->assertDontSee('No more dramas on Page 2');

    Native::visit('/search')
        ->input('search-input', 'failing')
        ->assertSee('Connection error')
        ->assertSee('Retry')
        ->assertDontSee('No dramas found');

    Native::visit('/search')
        ->toggle('selectCategory("fantasy")', true)
        ->assertSee('Connection error')
        ->assertSee('Retry')
        ->assertDontSee('No dramas found');
});

it('calls verifySessionIfStale on HomeScreen mount and onResume to renew rolling session expiry asynchronously', function (): void {
    seedSignedInViewer('tok_stale_home');
    AppSetting::setValue(
        ReelfluxSyncClient::SETTING_LAST_SESSION_CHECK_MS,
        (string) Carbon::now()->subMinutes(6)->getTimestampMs(),
    );
    AppSetting::setValue(
        ReelfluxSyncClient::SETTING_EXPIRES_AT,
        (string) Carbon::now()->addDay()->getTimestamp(),
    );

    $firstRenewedExpiry = Carbon::now()->addDays(7)->getTimestamp();
    $secondRenewedExpiry = Carbon::now()->addDays(8)->getTimestamp();
    $sessionCalls = 0;

    Http::fake([
        'https://www.dramatip.net/series' => Http::response(buildDramaTipListHtml([
            [
                'slug' => 'midnight-ceo',
                'title' => 'Midnight CEO',
                'episodes' => 60,
                'rating' => 9.5,
                'language' => 'EN',
                'genres' => ['Romance'],
            ],
        ]), 200),
        'https://reelflux.nanika.moe/api/auth/get-session' => function () use (&$sessionCalls, $firstRenewedExpiry, $secondRenewedExpiry) {
            $sessionCalls++;

            return Http::response([
                'user' => [
                    'id' => 'usr_1',
                    'name' => 'Vikas',
                    'email' => 'vikas@example.com',
                    'image' => null,
                ],
                'session' => [
                    'expiresAt' => $sessionCalls === 1 ? $firstRenewedExpiry : $secondRenewedExpiry,
                ],
            ], 200);
        },
        'https://reelflux.nanika.moe/api/history' => Http::response(['items' => []], 200),
    ]);

    $async = AsyncTask::fake();

    $screen = Native::visit('/')
        ->assertSet('isSignedIn', true);

    $async->assertDispatched();
    expect($sessionCalls)->toBe(1);
    expect(AppSetting::getValue(ReelfluxSyncClient::SETTING_EXPIRES_AT))->toBe((string) $firstRenewedExpiry);

    // Within 300s, onResume should not re-query /api/auth/get-session.
    Carbon::setTestNow(Carbon::now()->addSeconds(120));
    $screen->instance()->onResume();
    expect($sessionCalls)->toBe(1);

    // Past 300s, onResume renews the rolling session asynchronously.
    Carbon::setTestNow(Carbon::now()->addSeconds(200));
    $screen->instance()->onResume();
    expect($sessionCalls)->toBe(2);
    expect(AppSetting::getValue(ReelfluxSyncClient::SETTING_EXPIRES_AT))->toBe((string) $secondRenewedExpiry);
});
