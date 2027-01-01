<?php

use App\NativeComponents\AccountScreen;
use App\NativeComponents\HomeScreen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Native\Mobile\AsyncTask;
use Native\Mobile\Support\AsyncTaskRegistry;
use Native\Mobile\Testing\Native;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    AsyncTask::fake();
    config([
        'nativephp.version' => '1.0.0',
        'nativephp-ota.endpoint' => 'https://ota.reelflux.test',
        'nativephp-ota.project' => 'reelflux-mobile',
        'nativephp-ota.arc' => 'production',
        'nativephp-ota.fingerprint' => str_repeat('a', 64),
    ]);
});

afterEach(function (): void {
    AsyncTask::clearFake();
});

it('reports when the OTA endpoint is not configured on AccountScreen', function (): void {
    config(['nativephp-ota.endpoint' => '']);

    $bridge = Native::fakeBridge()
        ->fakeOtaStatus([
            'shell_version' => '1.0.0',
            'has_pending_update' => false,
            'can_rollback' => false,
        ])
        ->respondTo('Ota.Check', [
            'available' => false,
            'up_to_date' => false,
            'code' => 'MISSING_ENDPOINT',
            'reason' => 'missing endpoint',
        ]);

    Native::test(AccountScreen::class)
        ->assertSee('App Updates')
        ->assertSee('v1.0.0')
        ->assertSee('Check for Updates')
        ->assertDontSee('Restore Bundled Version')
        ->call('checkForUpdates')
        ->assertSet('otaStatusMessage', 'OTA endpoint is not configured yet');

    $bridge->assertCheckedForUpdate();
});

it('reports up-to-date status when no newer OTA release exists', function (): void {
    $bridge = Native::fakeBridge()
        ->fakeOtaStatus([
            'shell_version' => '1.0.0',
            'current_release_version' => '1.0.2',
            'current_release_commit' => '69388890adfacdec41af160d1793a848429b1be5',
            'has_pending_update' => false,
            'can_rollback' => true,
        ])
        ->fakeOtaUpToDate();

    Native::test(AccountScreen::class)
        ->assertSee('v1.0.2')
        ->assertSee('Shell v1.0.0 · commit 6938889')
        ->assertSee('OTA')
        ->assertSee('Restore Bundled Version')
        ->call('checkForUpdates')
        ->assertSet('otaStatusMessage', "You're on the latest version");

    $bridge->assertCheckedForUpdate();
});

it('downloads and stages a verified OTA update and supports restoring the bundled version', function (): void {
    $releaseUuid = '01950000-0000-7000-8000-000000000888';

    $bridge = Native::fakeBridge()
        ->fakeOtaStatus([
            'shell_version' => '1.0.0',
            'has_pending_update' => false,
            'can_rollback' => false,
        ])
        ->fakeOtaUpdateAvailable([
            'release_uuid' => $releaseUuid,
            'release_version' => '1.0.3',
            'download_url' => 'https://ota.reelflux.test/releases/'.$releaseUuid.'.zip',
            'sha256' => str_repeat('b', 64),
            'size' => 4096,
            'key_id' => 'reelflux-1',
            'signature' => 'MEUCIQ==',
        ])
        ->respondTo('Ota.Download', [
            'downloaded' => true,
            'verified' => true,
            'release_uuid' => $releaseUuid,
            'release_version' => '1.0.3',
        ])
        ->respondTo('Ota.Apply', [
            'applied' => true,
            'requires_restart' => true,
            'release_uuid' => $releaseUuid,
            'release_version' => '1.0.3',
        ])
        ->respondTo('Ota.Rollback', [
            'rolled_back' => true,
            'requires_restart' => true,
        ]);

    $async = AsyncTask::fake();
    $component = Native::test(AccountScreen::class);
    $async->assertNotDispatched();

    $component->call('checkForUpdates')
        ->assertSet('otaChecking', false)
        ->assertSet('otaHasPending', true)
        ->assertSet('otaCanRollback', true)
        ->assertSet('otaPendingReleaseVersion', '1.0.3')
        ->assertSet('otaStatusMessage', 'Update v1.0.3 ready · Close and reopen app')
        ->assertSee('Update v1.0.3 ready · Close and reopen Reelflux to finish')
        ->assertSee('Restore Bundled Version');

    $async->assertDispatchedTimes(1);
    $bridge->assertDownloadedUpdate($releaseUuid);
    $bridge->assertCalled('Ota.Apply', fn (array $params): bool => ($params['restart'] ?? null) === false);

    $component->call('rollbackUpdate')
        ->assertSet('otaHasPending', false)
        ->assertSet('otaCanRollback', false)
        ->assertSet('otaStatusMessage', 'Bundled version restored · Close and reopen Reelflux to finish');

    $bridge->assertCalled('Ota.Rollback', fn (array $params): bool => ($params['restart'] ?? null) === false);
});

it('shows a staged update when the check finds that the release is already pending', function (): void {
    $bridge = Native::fakeBridge()
        ->fakeOtaStatus()
        ->fakeOtaUpToDate(['pending' => true, 'release_version' => '1.0.4']);

    Native::test(AccountScreen::class)
        ->call('checkForUpdates')
        ->assertSet('otaChecking', false)
        ->assertSet('otaHasPending', true)
        ->assertSet('otaCanRollback', true)
        ->assertSet('otaPendingReleaseVersion', '1.0.4')
        ->assertSet('otaStatusMessage', 'Update ready · Close and reopen app')
        ->assertSee('Restore Bundled Version');

    $bridge->assertNotCalled('Ota.Download');
    $bridge->assertNotCalled('Ota.Apply');
});

it('explains that development builds do not get updates', function (array $check): void {
    Native::fakeBridge()->fakeOtaStatus()->respondTo('Ota.Check', $check);

    Native::test(AccountScreen::class)
        ->call('checkForUpdates')
        ->assertSet('otaChecking', false)
        ->assertSet('otaHasPending', false)
        ->assertSet('otaStatusMessage', 'Updates are turned off in development builds');
})->with([
    'debug flag' => [['available' => false, 'up_to_date' => true, 'is_debug_bundle' => true]],
    'debug reason' => [['available' => false, 'up_to_date' => false, 'reason' => 'OTA updates are disabled on DEBUG builds']],
]);

it('does not apply an update that failed to download', function (): void {
    $bridge = Native::fakeBridge()
        ->fakeOtaStatus()
        ->fakeOtaUpdateAvailable()
        ->respondTo('Ota.Download', ['downloaded' => false, 'reason' => 'signature mismatch']);

    Native::test(AccountScreen::class)
        ->call('checkForUpdates')
        ->assertSet('otaChecking', false)
        ->assertSet('otaHasPending', false)
        ->assertSet('otaStatusMessage', 'Update download failed: signature mismatch');

    $bridge->assertNotCalled('Ota.Apply');
});

it('recovers when the background update task fails', function (): void {
    Native::fakeBridge()
        ->fakeOtaStatus()
        ->respondTo('Ota.Check', fn () => throw new RuntimeException('lane crashed'));

    Native::test(AccountScreen::class)
        ->call('checkForUpdates')
        ->assertSet('otaChecking', false)
        ->assertSet('otaHasPending', false)
        ->assertSet('otaStatusMessage', 'Could not check for updates. Try again later.');
});

it('does not start a second check or a rollback while a check runs', function (): void {
    $bridge = Native::fakeBridge()->fakeOtaStatus(['can_rollback' => true]);

    Native::test(AccountScreen::class)
        ->set('otaChecking', true)
        ->call('checkForUpdates')
        ->call('rollbackUpdate')
        ->assertSet('otaCanRollback', true)
        ->assertSet('otaRollingBack', false);

    $bridge->assertNotCalled('Ota.Check');
    $bridge->assertNotCalled('Ota.Rollback');
});

it('unlocks the check button when the user returns from another screen', function (): void {
    Native::fakeBridge()->fakeOtaStatus();

    Native::test(AccountScreen::class)
        ->set('otaChecking', true)
        ->call('onResume')
        ->assertSet('otaChecking', false);
});

it('keeps the check button locked on return while the check still runs', function (): void {
    AsyncTask::clearFake();
    $bridge = Native::fakeBridge()->fakeOtaStatus()->respondTo('AsyncTask.Dispatch', ['success' => true]);

    $component = Native::test(AccountScreen::class)
        ->call('checkForUpdates')
        ->call('onResume')
        ->assertSet('otaChecking', true);

    // NativePHP forgets a task that ends while another screen is on top.
    AsyncTaskRegistry::forget($bridge->callsTo('AsyncTask.Dispatch')[0]['params']['id']);

    $component->call('onResume')
        ->assertSet('otaChecking', false);
});

it('shows build number and short commit for bundled shell releases', function (): void {
    config([
        'nativephp.version' => '1.1.0',
        'nativephp.version_code' => 11,
        'reelflux.shell_commit' => '69388890adfacdec41af160d1793a848429b1be5',
    ]);

    Native::fakeBridge()->fakeOtaStatus([
        'shell_version' => '1.1.0',
        'has_pending_update' => false,
        'can_rollback' => false,
    ]);

    Native::test(AccountScreen::class)
        ->assertSee('v1.1.0')
        ->assertSee('Bundled shell · build 11 · 6938889');
});

it('automatically checks for OTA updates on HomeScreen and shows a Restart popup bar', function (): void {
    $releaseUuid = '01950000-0000-7000-8000-000000000999';

    Http::fake([
        '*' => Http::response('<html><body></body></html>', 200),
    ]);

    $bridge = Native::fakeBridge()
        ->fakeOtaStatus([
            'shell_version' => '1.1.0',
            'has_pending_update' => false,
            'can_rollback' => false,
        ])
        ->fakeOtaUpdateAvailable([
            'release_uuid' => $releaseUuid,
            'release_version' => '1.1.2',
            'download_url' => 'https://ota.reelflux.test/releases/'.$releaseUuid.'.zip',
            'sha256' => str_repeat('c', 64),
            'size' => 4096,
            'key_id' => 'reelflux-1',
            'signature' => 'MEUCIQ==',
        ])
        ->respondTo('Ota.Download', [
            'downloaded' => true,
            'verified' => true,
            'release_uuid' => $releaseUuid,
            'release_version' => '1.1.2',
        ])
        ->respondTo('Ota.Apply', [
            'applied' => true,
            'staged' => true,
            'requires_restart' => true,
            'release_uuid' => $releaseUuid,
            'release_version' => '1.1.2',
        ]);

    $screen = Native::test(HomeScreen::class)
        ->assertSet('otaHasPending', true)
        ->assertSet('otaPendingReleaseVersion', '1.1.2')
        ->assertSee('Update v1.1.2 ready')
        ->assertSee('Later')
        ->assertSee('Restart');

    $screen->call('restartForUpdate')
        ->assertSet('otaNoticeDismissed', true);

    $bridge->assertCalled('Ota.Apply', fn (array $params): bool => ($params['restart'] ?? null) === true);
});

it('lets the user dismiss the HomeScreen update bar with Later', function (): void {
    Http::fake([
        '*' => Http::response('<html><body></body></html>', 200),
    ]);

    Native::fakeBridge()->fakeOtaStatus([
        'shell_version' => '1.1.0',
        'has_pending_update' => true,
        'pending_release_version' => '1.1.2',
        'can_rollback' => true,
    ]);

    Native::test(HomeScreen::class)
        ->assertSee('Update v1.1.2 ready')
        ->call('dismissOtaNotice')
        ->assertSet('otaNoticeDismissed', true)
        ->assertDontSee('Update v1.1.2 ready');
});
