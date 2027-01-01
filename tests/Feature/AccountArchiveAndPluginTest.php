<?php

use App\Models\AppSetting;
use App\Models\WatchHistory;
use App\NativeComponents\AccountScreen;
use App\NativeComponents\ArchiveScreen;
use App\Services\ReelfluxSyncClient;
use App\Services\WatchHistoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Native\Mobile\AsyncTask;
use Native\Mobile\Testing\Native;
use Reelflux\StreamServer\Commands\PostCompileCommand;
use Reelflux\StreamServer\StreamServer;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'reelflux.api_base_url' => 'https://reelflux.nanika.moe',
        'reelflux.deeplink_scheme' => 'reelflux',
        'reelflux.discord_url' => 'https://discord.gg/R5xtRUZyK7',
        'reelflux.playback_speeds' => [1.0, 1.25, 1.5, 2.0],
    ]);
    Carbon::setTestNow(Carbon::createFromTimestampMs(1_766_650_000_000));
    AsyncTask::fake();
});

afterEach(function (): void {
    AsyncTask::clearFake();
    Carbon::setTestNow();
});

function seedAccountUser(string $token = 'tok_account_123'): void
{
    AppSetting::setValue(ReelfluxSyncClient::SETTING_BEARER_TOKEN, Crypt::encryptString($token));
    AppSetting::setValue(ReelfluxSyncClient::SETTING_USER_JSON, json_encode([
        'id' => 'usr_101',
        'name' => 'Vikas Kapadiya',
        'email' => 'vikas@nanika.moe',
        'image' => null,
    ], JSON_THROW_ON_ERROR));
    AppSetting::setValue(ReelfluxSyncClient::SETTING_EXPIRES_AT, null);
    AppSetting::setValue(ReelfluxSyncClient::SETTING_LAST_USER_ID, 'usr_101');
    AppSetting::setValue(ReelfluxSyncClient::SETTING_LAST_SESSION_CHECK_MS, (string) now()->getTimestampMs());
}

it('shows the signed-out account view and opens Google auth via Browser.OpenAuth', function (): void {
    $bridge = Native::fakeBridge()->respondTo('Browser.OpenAuth', ['success' => true]);

    Native::test(AccountScreen::class)
        ->assertSet('signedIn', false)
        ->assertSee('On-device only')
        ->assertSee('Local history · Archive locked')
        ->assertSee('Local')
        ->assertSee('Sign in with Google')
        ->tap('Sign in with Google');

    $bridge->assertCalled(
        'Browser.OpenAuth',
        fn (array $params): bool => str_starts_with(
            (string) ($params['url'] ?? ''),
            'https://reelflux.nanika.moe/api/auth/mobile/google?scheme=reelflux&code_challenge=',
        ),
    );
});

it('shows the signed-in account view with sync and sign-out actions', function (): void {
    seedAccountUser('tok_sync_77');

    WatchHistory::query()->create([
        'slug' => 'watching-now',
        'title' => 'Watching Now',
        'poster' => 'https://cdn.example.com/w.jpg',
        'episode_number' => 2,
        'episodes_count' => 12,
        'watched' => [1, 2],
        'resume_seconds' => 30,
        'deleted' => false,
        'dirty' => true,
        'synced' => false,
        'updated_at_ms' => 1_766_650_000_000,
    ]);

    Http::fake([
        'https://reelflux.nanika.moe/api/history/archive' => Http::response([
            'items' => [
                [
                    'slug' => 'archived-one',
                    'title' => 'Archived One',
                    'poster' => 'https://cdn.example.com/a.jpg',
                    'episodeNumber' => 4,
                    'episodesCount' => 10,
                    'archivedAt' => 1_766_640_000_000,
                ],
            ],
        ], 200),
        'https://reelflux.nanika.moe/api/history' => function (Request $request) {
            if ($request->method() === 'PUT') {
                return Http::response([
                    'items' => [
                        ['slug' => 'watching-now', 'updatedAt' => 1_766_650_010_000],
                    ],
                ], 200);
            }

            return Http::response([
                'items' => [
                    [
                        'slug' => 'watching-now',
                        'title' => 'Watching Now',
                        'poster' => 'https://cdn.example.com/w.jpg',
                        'episodeNumber' => 2,
                        'episodesCount' => 12,
                        'watched' => [1, 2],
                        'resumeSeconds' => 30,
                        'updatedAt' => 1_766_650_010_000,
                        'deleted' => false,
                    ],
                ],
            ], 200);
        },
        'https://reelflux.nanika.moe/api/auth/sign-out' => Http::response(null, 200),
    ]);

    Native::fakeBridge();

    $screen = Native::test(AccountScreen::class)
        ->assertSet('signedIn', true)
        ->assertSet('watchingCount', 1)
        ->assertSet('archivedCount', 1)
        ->assertSet('watchedEpisodesCount', 2)
        ->assertSee('Vikas Kapadiya')
        ->assertSee('vikas@nanika.moe')
        ->assertSee('Synced')
        ->assertSee('Sync now')
        ->assertSee('Sign out')
        ->tap('Sync now')
        ->assertSet('lastSyncMessage', 'Synced just now')
        ->assertSee('Synced just now');

    $screen->tap('Sign out')
        ->assertSet('signedIn', false)
        ->assertSee('On-device only');

    expect(AppSetting::getValue(ReelfluxSyncClient::SETTING_BEARER_TOKEN))->toBeNull();
    expect(AppSetting::getValue(ReelfluxSyncClient::SETTING_USER_JSON))->toBeNull();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://reelflux.nanika.moe/api/auth/sign-out'
        && $request->hasHeader('Authorization', 'Bearer tok_sync_77'));

    seedAccountUser('tok_sync_77');

    Native::test(AccountScreen::class)
        ->tap('Open Diary')
        ->assertNavigatedTo('/archive');
});

it('persists auto-next toggle and playback speed defaults across mounts', function (): void {
    Native::fakeBridge();

    $screen = Native::test(AccountScreen::class)
        ->assertSet('autoNext', true)
        ->assertSet('playbackRate', 1.0)
        ->toggle('autoNext', false)
        ->assertSet('autoNext', false)
        ->press('setPlaybackRate(1.5)')
        ->assertSet('playbackRate', 1.5);

    $screen->instance()->setPlaybackRate(9.0);
    expect($screen->instance()->playbackRate)->toBe(1.5);

    expect(AppSetting::getValue(AccountScreen::SETTING_AUTO_NEXT))->toBe('0');
    expect(AppSetting::getValue(AccountScreen::SETTING_PLAYBACK_RATE))->toBe('1.5');

    Native::test(AccountScreen::class)
        ->assertSet('autoNext', false)
        ->assertSet('playbackRate', 1.5)
        ->toggle('autoNext', true)
        ->assertSet('autoNext', true);

    expect(AppSetting::getValue(AccountScreen::SETTING_AUTO_NEXT))->toBe('1');
});

it('opens the Discord invite link and handles collapse and reopen states', function (): void {
    $bridge = Native::fakeBridge()->respondTo('Browser.Open', ['success' => true]);

    $screen = Native::test(AccountScreen::class)
        ->assertSee('Join us on Discord')
        ->assertSee('Join Discord')
        ->tap('Later')
        ->assertSet('discordCollapsed', true)
        ->assertSee('Discord invite hidden for now.')
        ->tap('Show card')
        ->assertSet('discordCollapsed', false)
        ->tap('Join Discord')
        ->assertSet('discordJoined', true)
        ->assertSee('Joined')
        ->assertDontSee('Later');

    $bridge->assertCalled(
        'Browser.Open',
        fn (array $params): bool => ($params['url'] ?? null) === 'https://discord.gg/R5xtRUZyK7',
    );

    expect(AppSetting::getValue(WatchHistoryService::SETTING_DISCORD_ANSWER))->toBe('joined');
});

it('exchanges a valid one-time token, stores auth, syncs history, and replaces route with account', function (): void {
    Native::fakeBridge();

    app(ReelfluxSyncClient::class)->startGoogleSignIn();
    $expiresAt = now()->addDays(7)->getTimestamp();

    Http::fake([
        'https://reelflux.nanika.moe/api/auth/mobile/exchange' => Http::response([
            'token' => 'bearer_ott_valid',
            'expiresAt' => $expiresAt,
            'user' => [
                'id' => 'usr_202',
                'name' => 'Callback Viewer',
                'email' => 'callback@nanika.moe',
                'image' => 'https://cdn.example.com/callback.png',
            ],
        ], 200),
        'https://reelflux.nanika.moe/api/history' => Http::response([
            'items' => [
                [
                    'slug' => 'synced-via-callback',
                    'title' => 'Synced Via Callback',
                    'poster' => 'https://cdn.example.com/cb.jpg',
                    'episodeNumber' => 3,
                    'episodesCount' => 15,
                    'watched' => [1, 2, 3],
                    'resumeSeconds' => 25,
                    'updatedAt' => 1_766_650_005_000,
                    'deleted' => false,
                ],
            ],
        ], 200),
    ]);

    Native::visit('/auth/callback?ott=valid-ott')
        ->assertReplacedWith('/account');

    expect(app(ReelfluxSyncClient::class)->bearerToken())->toBe('bearer_ott_valid');
    expect(AppSetting::getValue(ReelfluxSyncClient::SETTING_BEARER_TOKEN))->not->toBe('bearer_ott_valid');
    expect(AppSetting::getValue(ReelfluxSyncClient::SETTING_EXPIRES_AT))->toBe((string) $expiresAt);
    expect(json_decode((string) AppSetting::getValue(ReelfluxSyncClient::SETTING_USER_JSON), true))->toBe([
        'id' => 'usr_202',
        'name' => 'Callback Viewer',
        'email' => 'callback@nanika.moe',
        'image' => 'https://cdn.example.com/callback.png',
    ]);
    expect(WatchHistory::query()->where('slug', 'synced-via-callback')->exists())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://reelflux.nanika.moe/api/auth/mobile/exchange'
        && ($request->data()['token'] ?? null) === 'valid-ott'
        && is_string($request->data()['codeVerifier'] ?? null)
        && $request->data()['codeVerifier'] !== '');
});

it('shows the cancelled state when auth callback receives access_denied', function (): void {
    $bridge = Native::fakeBridge()->respondTo('Browser.OpenAuth', ['success' => true]);

    $screen = Native::visit('/auth/callback?error=access_denied')
        ->assertSet('status', 'error')
        ->assertSet('cancelled', true)
        ->assertSee('Sign-in cancelled')
        ->assertDontSee('Sign-in failed')
        ->assertSee('Google sign-in was cancelled. You can continue using Reelflux on this device or try again.')
        ->assertSee('Try again')
        ->assertSee('Back to Account')
        ->tap('Try again');

    $bridge->assertCalled(
        'Browser.OpenAuth',
        fn (array $params): bool => str_starts_with(
            (string) ($params['url'] ?? ''),
            'https://reelflux.nanika.moe/api/auth/mobile/google?scheme=reelflux&code_challenge=',
        ),
    );

    $screen->tap('Back to Account')
        ->assertReplacedWith('/account');

    expect(AppSetting::getValue(ReelfluxSyncClient::SETTING_BEARER_TOKEN))->toBeNull();
});

it('shows the failed state on invalid token and sanitizes unknown callback errors', function (): void {
    Native::fakeBridge();

    app(ReelfluxSyncClient::class)->startGoogleSignIn();

    Http::fake([
        'https://reelflux.nanika.moe/api/auth/mobile/exchange' => Http::response(['error' => 'invalid'], 401),
    ]);

    Native::visit('/auth/callback?ott=invalid-ott')
        ->assertSet('status', 'error')
        ->assertSet('cancelled', false)
        ->assertSee('Sign-in failed')
        ->assertDontSee('Sign-in cancelled')
        ->assertSee('Your sign-in link expired or could not be verified. Please try again.');

    Native::visit('/auth/callback?error=unexpected_server_trace_500')
        ->assertSet('status', 'error')
        ->assertSet('cancelled', false)
        ->assertSee('Sign-in failed')
        ->assertDontSee('Sign-in cancelled')
        ->assertDontSee('unexpected_server_trace_500')
        ->assertSee('We could not complete Google sign-in right now. Please try again.');
});

it('gates the archive screen when signed out', function (): void {
    $bridge = Native::fakeBridge()->respondTo('Browser.OpenAuth', ['success' => true]);

    $screen = Native::test(ArchiveScreen::class)
        ->assertSet('signedIn', false)
        ->assertDontSee('Sign-in required')
        ->assertSee('Sign in to see your diary')
        ->assertSee('Continue with Google')
        ->assertSee('Browse dramas')
        ->tap('Continue with Google');

    $bridge->assertCalled(
        'Browser.OpenAuth',
        fn (array $params): bool => str_starts_with(
            (string) ($params['url'] ?? ''),
            'https://reelflux.nanika.moe/api/auth/mobile/google?scheme=reelflux&code_challenge=',
        ),
    );

    $screen->tap('Browse dramas')
        ->assertNavigatedTo('/');
});

it('lists archived dramas and supports Restore & Play and Restore actions', function (): void {
    seedAccountUser('tok_archive_42');
    Native::fakeBridge();

    WatchHistory::query()->create([
        'slug' => 'alpha-drama',
        'title' => 'Alpha Drama',
        'poster' => 'https://cdn.example.com/alpha.jpg',
        'episode_number' => 5,
        'episodes_count' => 20,
        'watched' => [1, 2, 3, 4, 5],
        'resume_seconds' => 42,
        'deleted' => true,
        'dirty' => false,
        'synced' => true,
        'updated_at_ms' => 1_766_649_000_000,
    ]);

    WatchHistory::query()->create([
        'slug' => 'beta-drama',
        'title' => 'Beta Drama',
        'poster' => 'https://cdn.example.com/beta.jpg',
        'episode_number' => 3,
        'episodes_count' => 12,
        'watched' => [1, 2, 3],
        'resume_seconds' => 18,
        'deleted' => true,
        'dirty' => false,
        'synced' => true,
        'updated_at_ms' => 1_766_648_000_000,
    ]);

    Http::fake([
        'https://reelflux.nanika.moe/api/history/archive' => Http::response(['items' => []], 200),
        'https://reelflux.nanika.moe/api/history' => function (Request $request) {
            if ($request->method() === 'PUT') {
                $saved = array_map(
                    static fn (array $item): array => [
                        'slug' => $item['slug'],
                        'updatedAt' => 1_766_650_010_000,
                    ],
                    $request->data()['items'],
                );

                return Http::response(['items' => $saved], 200);
            }

            return Http::response([
                'items' => WatchHistory::query()->get()->map(static fn (WatchHistory $row): array => [
                    'slug' => $row->slug,
                    'title' => $row->title,
                    'poster' => $row->poster,
                    'episodeNumber' => $row->episode_number,
                    'episodesCount' => $row->episodes_count,
                    'watched' => $row->watched ?? [],
                    'resumeSeconds' => $row->resume_seconds,
                    'updatedAt' => $row->updated_at_ms,
                    'deleted' => $row->deleted,
                ])->all(),
            ], 200);
        },
    ]);

    $screen = Native::test(ArchiveScreen::class)
        ->assertSet('signedIn', true)
        ->assertSee('Alpha Drama')
        ->assertSee('Beta Drama')
        ->assertSee('Watch')
        ->assertSee('Restore');

    $screen->press("setFilter('archived')")
        ->assertSet('filter', 'archived')
        ->press('restoreOnly("beta-drama")')
        ->assertDontSee('Beta Drama');

    $beta = WatchHistory::query()->where('slug', 'beta-drama')->first();
    expect($beta)->not->toBeNull();
    expect($beta->deleted)->toBeFalse();

    $screen->press('restoreAndPlay("alpha-drama")')
        ->assertNavigatedTo('/watch/alpha-drama/5');

    $alpha = WatchHistory::query()->where('slug', 'alpha-drama')->first();
    expect($alpha)->not->toBeNull();
    expect($alpha->deleted)->toBeFalse();

    $continueSlugs = array_column(app(WatchHistoryService::class)->continueWatching(), 'slug');
    expect($continueSlugs)->toContain('alpha-drama', 'beta-drama');

    Native::test(ArchiveScreen::class)
        ->press("setFilter('archived')")
        ->assertSee('Nothing in your archive yet');
});

it('idempotently patches Android network_security_config.xml with loopback cleartext domains', function (): void {
    $original = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<network-security-config>
    <base-config cleartextTrafficPermitted="false" />
</network-security-config>
XML;

    $patched = PostCompileCommand::patchNetworkSecurityConfig($original);

    expect($patched)->toContain('<domain-config cleartextTrafficPermitted="true">');
    expect($patched)->toContain('<domain includeSubdomains="false">127.0.0.1</domain>');
    expect($patched)->toContain('<domain includeSubdomains="false">localhost</domain>');
    expect(substr_count($patched, '<domain-config cleartextTrafficPermitted="true">'))->toBe(1);
    expect(PostCompileCommand::patchNetworkSecurityConfig($patched))->toBe($patched);

    $tempBuildDir = sys_get_temp_dir().'/reelflux_stream_server_test_'.uniqid();
    $xmlPath = $tempBuildDir.'/app/src/main/res/xml/network_security_config.xml';
    File::ensureDirectoryExists(dirname($xmlPath));
    File::put($xmlPath, $original);

    try {
        $this->artisan('reelflux:stream-server:post-compile', [
            '--platform' => 'android',
            '--build-path' => $tempBuildDir,
        ])->assertSuccessful();

        $firstWrite = File::get($xmlPath);
        expect($firstWrite)->toBe($patched);

        $this->artisan('reelflux:stream-server:post-compile', [
            '--platform' => 'android',
            '--build-path' => $tempBuildDir,
        ])->assertSuccessful();

        expect(File::get($xmlPath))->toBe($patched);
    } finally {
        File::deleteDirectory($tempBuildDir);
    }
});

it('wires StreamServer prepareStream and clearStreams through the bridge and manifest', function (): void {
    $manifestPath = base_path('packages/reelflux-stream-server/nativephp.json');
    $manifest = json_decode((string) File::get($manifestPath), true, 512, JSON_THROW_ON_ERROR);

    expect($manifest['namespace'])->toBe('ReelfluxStreamServer');
    expect($manifest['hooks']['post_compile'])->toBe('reelflux:stream-server:post-compile');

    $bridgeNames = array_column($manifest['bridge_functions'], 'name');
    expect($bridgeNames)->toBe([
        'ReelfluxStreamServer.PrepareStream',
        'ReelfluxStreamServer.ClearStreams',
    ]);

    foreach ($manifest['bridge_functions'] as $fn) {
        expect($fn['android'] ?? '')->not->toBe('');
        expect($fn['ios'] ?? '')->not->toBe('');
    }

    $bridge = Native::fakeBridge()
        ->respondTo('ReelfluxStreamServer.PrepareStream', [
            'url' => 'http://127.0.0.1:41234/stream/session-1/master.m3u8',
        ])
        ->respondTo('ReelfluxStreamServer.ClearStreams', ['ok' => true]);

    $server = app(StreamServer::class);
    $sourceUrl = 'https://cdn.example.com/encrypted/index.m3u8';

    $localUrl = $server->prepareStream($sourceUrl, [
        'headers' => ['Referer' => 'https://example.com/'],
        'mode' => 'aes',
    ]);

    expect($localUrl)->toBe('http://127.0.0.1:41234/stream/session-1/master.m3u8');

    $bridge->assertCalled(
        'ReelfluxStreamServer.PrepareStream',
        fn (array $params): bool => ($params['url'] ?? null) === $sourceUrl
            && ($params['mode'] ?? null) === 'aes'
            && ($params['headers']['Referer'] ?? null) === 'https://example.com/',
    );

    $server->clearStreams();
    $bridge->assertCalled('ReelfluxStreamServer.ClearStreams', fn (array $params): bool => $params === []);

    $bridge->respondTo('ReelfluxStreamServer.PrepareStream', null);
    expect($server->prepareStream($sourceUrl))->toBe($sourceUrl);
});

it('calls verifySessionIfStale on AccountScreen and ArchiveScreen to renew rolling session expiry', function (): void {
    seedAccountUser('tok_stale_account');
    Native::fakeBridge();

    $accountRenewedExpiry = Carbon::now()->addDays(7)->getTimestamp();
    $archiveRenewedExpiry = Carbon::now()->addDays(8)->getTimestamp();
    $sessionCalls = 0;

    Http::fake([
        'https://reelflux.nanika.moe/api/auth/get-session' => function () use (&$sessionCalls, $accountRenewedExpiry, $archiveRenewedExpiry) {
            $sessionCalls++;

            return Http::response([
                'user' => [
                    'id' => 'usr_101',
                    'name' => 'Vikas Kapadiya',
                    'email' => 'vikas@nanika.moe',
                    'image' => null,
                ],
                'session' => [
                    'expiresAt' => $sessionCalls === 1 ? $accountRenewedExpiry : $archiveRenewedExpiry,
                ],
            ], 200);
        },
        'https://reelflux.nanika.moe/api/history' => Http::response(['items' => []], 200),
        'https://reelflux.nanika.moe/api/history/archive' => Http::response(['items' => []], 200),
    ]);

    AppSetting::setValue(
        ReelfluxSyncClient::SETTING_LAST_SESSION_CHECK_MS,
        (string) Carbon::now()->subMinutes(6)->getTimestampMs(),
    );
    AppSetting::setValue(
        ReelfluxSyncClient::SETTING_EXPIRES_AT,
        (string) Carbon::now()->addDay()->getTimestamp(),
    );

    $async = AsyncTask::fake();

    Native::test(AccountScreen::class)
        ->assertSet('signedIn', true);

    $async->assertDispatched();
    expect($sessionCalls)->toBe(1);
    expect(AppSetting::getValue(ReelfluxSyncClient::SETTING_EXPIRES_AT))->toBe((string) $accountRenewedExpiry);

    // Advance past 300s so ArchiveScreen mount/onResume also renews the rolling session.
    Carbon::setTestNow(Carbon::now()->addMinutes(6));

    $archiveScreen = Native::test(ArchiveScreen::class)
        ->assertSet('signedIn', true);

    expect($sessionCalls)->toBe(2);
    expect(AppSetting::getValue(ReelfluxSyncClient::SETTING_EXPIRES_AT))->toBe((string) $archiveRenewedExpiry);

    // Within 300s, ArchiveScreen onResume does not hit /api/auth/get-session again.
    Carbon::setTestNow(Carbon::now()->addSeconds(60));
    $archiveScreen->instance()->onResume();
    expect($sessionCalls)->toBe(2);
});
