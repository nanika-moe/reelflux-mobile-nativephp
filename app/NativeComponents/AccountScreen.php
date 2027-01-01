<?php

namespace App\NativeComponents;

use App\Models\AppSetting;
use App\Models\WatchHistory;
use App\Services\ReelfluxSyncClient;
use App\Services\WatchHistoryService;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Browser;
use Native\Mobile\Facades\Dialog;
use Native\Mobile\Support\AsyncTaskRegistry;
use Nativephp\MobileOta\Facades\Ota;
use Throwable;

class AccountScreen extends NativeComponent
{
    public const SETTING_AUTO_NEXT = 'player.auto_next';

    public const SETTING_PLAYBACK_RATE = 'player.rate';

    /** Longer than the longest native check plus download (iOS: 20 + 305 seconds). */
    private const int OTA_CHECK_TIMEOUT_SECONDS = 360;

    private const string OTA_DEBUG_BUILD_MESSAGE = 'Updates are turned off in development builds';

    public bool $signedIn = false;

    /**
     * @var array{id: string, name: string, email: string, image: ?string}|null
     */
    public ?array $user = null;

    public int $watchingCount = 0;

    public int $archivedCount = 0;

    public int $watchedEpisodesCount = 0;

    public bool $autoNext = true;

    public float $playbackRate = 1.0;

    public bool $syncing = false;

    public string $lastSyncMessage = '';

    public bool $discordCollapsed = false;

    public bool $discordJoined = false;

    public string $otaShellVersion = 'DEBUG';

    public string $otaShellBuild = '';

    public string $otaShellCommit = '';

    public string $otaCurrentReleaseVersion = '';

    public string $otaCurrentReleaseUuid = '';

    public string $otaCurrentReleaseCommit = '';

    public bool $otaHasPending = false;

    public string $otaPendingReleaseVersion = '';

    public bool $otaCanRollback = false;

    public bool $otaChecking = false;

    public bool $otaRollingBack = false;

    public string $otaStatusMessage = '';

    private string $otaCheckTaskId = '';

    public function mount(): void
    {
        $this->reloadLocalState();

        if ($this->signedIn) {
            $this->dispatchRemoteRefresh();
        }
    }

    public function onResume(): void
    {
        // A check that ends while another screen is on top never reports back here, and loses its registry scope.
        if (AsyncTaskRegistry::scope($this->otaCheckTaskId) === null) {
            $this->otaChecking = false;
        }

        $this->reloadLocalState();

        if ($this->signedIn) {
            $this->dispatchRemoteRefresh();
        }
    }

    public function signInWithGoogle(): void
    {
        app(ReelfluxSyncClient::class)->startGoogleSignIn();
    }

    public function signOut(): void
    {
        app(ReelfluxSyncClient::class)->signOut();
        $this->lastSyncMessage = '';
        $this->reloadLocalState();
        $this->showToast('Signed out · Watch history stays on this device');
    }

    public function syncNow(): void
    {
        if (! $this->signedIn) {
            return;
        }

        $this->syncing = true;

        try {
            $syncClient = app(ReelfluxSyncClient::class);
            $user = $syncClient->verifySessionIfStale(300);

            if ($user === null || ! $syncClient->isSignedIn()) {
                $this->reloadLocalState();
                $this->lastSyncMessage = '';

                return;
            }

            app(WatchHistoryService::class)->syncWithServer();
            $this->reloadLocalState();
            $this->archivedCount = count(app(WatchHistoryService::class)->listArchive());
            $this->lastSyncMessage = 'Synced just now';
            $this->showToast('History synced');
        } catch (Throwable) {
            $this->lastSyncMessage = 'Sync failed. Try again later.';
            $this->showToast('Sync failed. Try again later.');
        } finally {
            $this->syncing = false;
        }
    }

    public function openArchive(): void
    {
        $this->navigate('/archive');
    }

    public function updatedAutoNext(bool $value): void
    {
        AppSetting::setValue(self::SETTING_AUTO_NEXT, $value ? '1' : '0');
    }

    public function setPlaybackRate(float $rate): void
    {
        $allowed = $this->allowedSpeeds();
        $matched = null;

        foreach ($allowed as $candidate) {
            if (abs($candidate - $rate) < 0.001) {
                $matched = $candidate;

                break;
            }
        }

        if ($matched === null) {
            return;
        }

        $this->playbackRate = $matched;
        AppSetting::setValue(self::SETTING_PLAYBACK_RATE, $this->formatSpeedLabel($matched, withSuffix: false));
        $this->showToast('Playback speed set to '.$this->formatSpeedLabel($matched));
    }

    public function joinDiscord(): void
    {
        $url = (string) config('reelflux.discord_url', 'https://discord.gg/R5xtRUZyK7');

        try {
            Browser::open($url);
        } catch (Throwable) {
            // Browser bridge may be unavailable off-device.
        }

        app(WatchHistoryService::class)->markDiscordPromptAnswer('joined');
        $this->discordJoined = true;
        $this->discordCollapsed = false;
    }

    public function dismissDiscord(): void
    {
        app(WatchHistoryService::class)->markDiscordPromptAnswer('later');
        $this->discordCollapsed = true;
    }

    public function showDiscordCard(): void
    {
        $this->discordCollapsed = false;
    }

    public function checkForUpdates(): void
    {
        if ($this->otaChecking) {
            return;
        }

        $this->otaChecking = true;

        $task = $this->async(static function (): array {
            $check = Ota::check();

            if (($check['available'] ?? false) !== true) {
                return ['check' => $check];
            }

            $download = Ota::download($check);

            if (($download['downloaded'] ?? false) !== true) {
                return ['check' => $check, 'download' => $download];
            }

            // Android restarts the app at once by default. iOS cannot, so both wait for the next launch.
            return ['check' => $check, 'download' => $download, 'apply' => Ota::apply(['restart' => false])];
        })
            ->timeout(self::OTA_CHECK_TIMEOUT_SECONDS)
            ->finished(function (mixed $result): void {
                $this->otaChecking = false;
                $this->otaStatusMessage = $this->recordUpdateCheck(is_array($result) ? $result : []);
                $this->showToast($this->otaStatusMessage);
            })
            ->failed(function (): void {
                $this->otaChecking = false;
                $this->otaStatusMessage = 'Could not check for updates. Try again later.';
                $this->showToast($this->otaStatusMessage);
            });

        $this->otaCheckTaskId = $task->getId();
        $task->start();
    }

    public function restartForUpdate(): void
    {
        try {
            $result = Ota::apply(['restart' => true]);

            if (($result['applied'] ?? false) === true) {
                $version = trim((string) ($result['release_version'] ?? $this->otaPendingReleaseVersion));
                $label = $version !== '' ? 'v'.ltrim($version, 'vV') : 'the update';
                $this->otaStatusMessage = "Close and reopen Reelflux to finish applying {$label}";
                $this->showToast($this->otaStatusMessage);

                return;
            }
        } catch (Throwable) {
            // Fall through to generic guidance toast.
        }

        $this->otaStatusMessage = 'Close and reopen Reelflux to finish updating';
        $this->showToast($this->otaStatusMessage);
    }

    public function rollbackUpdate(): void
    {
        if ($this->otaRollingBack) {
            return;
        }

        // A running check could stage its update after the rollback and undo it.
        if ($this->otaChecking) {
            $this->showToast('Wait for the update check to finish');

            return;
        }

        $this->otaRollingBack = true;

        try {
            $result = Ota::rollback(['restart' => false]);

            if (($result['rolled_back'] ?? false) === true) {
                $requiresRestart = (bool) ($result['requires_restart'] ?? false);
                $this->otaHasPending = false;
                $this->otaPendingReleaseVersion = '';
                $this->otaCanRollback = false;
                $this->otaCurrentReleaseVersion = '';
                $this->otaCurrentReleaseUuid = '';
                $this->otaCurrentReleaseCommit = '';
                $this->otaStatusMessage = $requiresRestart
                    ? 'Bundled version restored · Close and reopen Reelflux to finish'
                    : 'Pending update cleared';
                $this->showToast($this->otaStatusMessage);

                return;
            }

            $reason = trim((string) ($result['reason'] ?? $result['message'] ?? ''));
            $this->otaStatusMessage = $reason !== ''
                ? 'Could not restore bundled version: '.$reason
                : 'No OTA update to restore';
            $this->showToast($this->otaStatusMessage);
        } catch (Throwable) {
            $this->otaStatusMessage = 'Could not restore bundled version. Try again later.';
            $this->showToast($this->otaStatusMessage);
        } finally {
            $this->otaRollingBack = false;
        }
    }

    public function otaShellVersionLabel(): string
    {
        $version = trim($this->otaShellVersion);

        if ($version === '' || strcasecmp($version, 'DEBUG') === 0) {
            return 'Development Build';
        }

        return 'v'.ltrim($version, 'vV');
    }

    public function otaActiveReleaseLabel(): string
    {
        if ($this->otaCurrentReleaseVersion !== '') {
            return 'OTA v'.ltrim($this->otaCurrentReleaseVersion, 'vV');
        }

        if ($this->otaCurrentReleaseUuid !== '') {
            return 'OTA '.substr($this->otaCurrentReleaseUuid, 0, 8);
        }

        return '';
    }

    public function otaIsActive(): bool
    {
        return $this->otaCurrentReleaseVersion !== '' || $this->otaCurrentReleaseUuid !== '';
    }

    public function otaPrimaryVersionLabel(): string
    {
        if ($this->otaCurrentReleaseVersion !== '') {
            return 'v'.ltrim($this->otaCurrentReleaseVersion, 'vV');
        }

        if ($this->otaCurrentReleaseUuid !== '') {
            return 'OTA '.substr($this->otaCurrentReleaseUuid, 0, 8);
        }

        return $this->otaShellVersionLabel();
    }

    public function otaVersionSubtitle(): string
    {
        if ($this->otaIsActive()) {
            $parts = ['Shell '.$this->otaShellVersionLabel()];

            if ($this->otaCurrentReleaseCommit !== '') {
                $parts[] = 'commit '.$this->otaCurrentReleaseCommit;
            }

            return implode(' · ', $parts);
        }

        $isDebug = trim($this->otaShellVersion) === '' || strcasecmp(trim($this->otaShellVersion), 'DEBUG') === 0;
        $meta = [];

        if (! $isDebug && $this->otaShellBuild !== '') {
            $meta[] = 'build '.$this->otaShellBuild;
        }

        if ($this->otaShellCommit !== '') {
            $meta[] = $this->otaShellCommit;
        }

        if ($meta !== []) {
            return 'Bundled shell · '.implode(' · ', $meta);
        }

        return 'Installed app shell';
    }

    public function otaPendingBannerText(): string
    {
        if ($this->otaPendingReleaseVersion !== '') {
            $version = 'v'.ltrim($this->otaPendingReleaseVersion, 'vV');

            return "Update {$version} ready · Close and reopen Reelflux to finish";
        }

        return 'Update ready · Close and reopen Reelflux to finish';
    }

    public function userInitial(): string
    {
        $name = trim((string) ($this->user['name'] ?? $this->user['email'] ?? ''));

        if ($name === '') {
            return 'R';
        }

        return mb_strtoupper(mb_substr($name, 0, 1));
    }

    /**
     * @return list<float>
     */
    public function allowedSpeeds(): array
    {
        $raw = config('reelflux.playback_speeds', [1.0, 1.25, 1.5, 2.0]);

        if (! is_array($raw) || $raw === []) {
            return [1.0, 1.25, 1.5, 2.0];
        }

        $speeds = [];

        foreach ($raw as $speed) {
            if (is_int($speed) || is_float($speed) || is_numeric($speed)) {
                $value = (float) $speed;

                if ($value > 0) {
                    $speeds[] = $value;
                }
            }
        }

        return $speeds !== [] ? $speeds : [1.0, 1.25, 1.5, 2.0];
    }

    public function formatSpeedLabel(float $rate, bool $withSuffix = true): string
    {
        $formatted = rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');

        return $withSuffix ? $formatted.'×' : $formatted;
    }

    public function render(): View
    {
        return view('native.account-screen', [
            'speeds' => $this->allowedSpeeds(),
        ]);
    }

    private function reloadLocalState(): void
    {
        $syncClient = app(ReelfluxSyncClient::class);
        $historyService = app(WatchHistoryService::class);

        $this->user = $syncClient->currentUser(false);
        $this->signedIn = $this->user !== null && $syncClient->isSignedIn();

        if (! $this->signedIn) {
            $this->user = null;
        }

        $historyItems = $historyService->continueWatching(WatchHistoryService::HISTORY_LIMIT);
        $this->watchingCount = count($historyItems);

        $episodes = 0;

        foreach ($historyItems as $item) {
            $episodes += count($item['watched']);
        }

        $this->watchedEpisodesCount = $episodes;

        if ($this->signedIn) {
            try {
                $this->archivedCount = WatchHistory::query()->where('deleted', true)->count();
            } catch (Throwable) {
                $this->archivedCount = 0;
            }
        } else {
            $this->archivedCount = 0;
        }

        $storedAutoNext = AppSetting::getValue(self::SETTING_AUTO_NEXT, '1');
        $this->autoNext = ! in_array(strtolower((string) $storedAutoNext), ['0', 'false', 'off', 'no'], true);

        $storedRate = AppSetting::getValue(self::SETTING_PLAYBACK_RATE, '1');
        $parsedRate = is_numeric($storedRate) ? (float) $storedRate : 1.0;
        $this->playbackRate = $this->normalizeRate($parsedRate);

        $discordStatus = $historyService->discordStatus();
        $this->discordJoined = $discordStatus === 'joined';
        $this->discordCollapsed = $discordStatus === 'later';

        $this->reloadOtaState();
    }

    private function reloadOtaState(): void
    {
        $status = [];

        try {
            $status = Ota::status();
        } catch (Throwable) {
            $status = [];
        }

        $shellVersion = trim((string) ($status['shell_version'] ?? ''));

        if ($shellVersion === '') {
            $shellVersion = trim((string) config('nativephp.version', 'DEBUG'));
        }

        $currentReleaseVersion = trim((string) ($status['current_release_version'] ?? ''));
        $currentReleaseUuid = trim((string) ($status['current_release_uuid'] ?? ''));
        $currentReleaseCommit = trim((string) ($status['current_release_commit'] ?? ''));
        $otaMetadata = $this->readInstalledOtaMetadata();

        if ($currentReleaseVersion === '') {
            $currentReleaseVersion = trim((string) ($otaMetadata['release_version'] ?? ''));
        }

        if ($currentReleaseUuid === '') {
            $currentReleaseUuid = trim((string) ($otaMetadata['release_uuid'] ?? ''));
        }

        if ($currentReleaseCommit === '') {
            $currentReleaseCommit = trim((string) ($otaMetadata['commit'] ?? ''));
        }

        $rawBuild = config('nativephp.version_code', 1);
        $buildNumber = is_numeric($rawBuild) ? (int) $rawBuild : 0;
        $rawShellCommit = trim((string) config('reelflux.shell_commit', ''));

        $this->otaShellVersion = $shellVersion !== '' ? $shellVersion : 'DEBUG';
        $this->otaShellBuild = $buildNumber > 1 ? (string) $buildNumber : '';
        $this->otaShellCommit = preg_match('/^[0-9a-f]{7,40}$/i', $rawShellCommit) === 1
            ? strtolower(substr($rawShellCommit, 0, 7))
            : '';
        $this->otaCurrentReleaseVersion = $currentReleaseVersion;
        $this->otaCurrentReleaseUuid = $currentReleaseUuid;
        $this->otaCurrentReleaseCommit = preg_match('/^[0-9a-f]{7,40}$/i', $currentReleaseCommit) === 1
            ? strtolower(substr($currentReleaseCommit, 0, 7))
            : '';
        $this->otaHasPending = (bool) ($status['has_pending_update'] ?? false);
        $this->otaPendingReleaseVersion = trim((string) ($status['pending_release_version'] ?? ''));
        $this->otaCanRollback = (bool) ($status['can_rollback'] ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    private function readInstalledOtaMetadata(): array
    {
        $otaPath = base_path('ota.json');

        if (! is_file($otaPath)) {
            return [];
        }

        $raw = @file_get_contents($otaPath);

        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Store the outcome of an update check and return the message for the user.
     *
     * @param  array{check?: array<string, mixed>, download?: array<string, mixed>, apply?: array<string, mixed>}  $result
     */
    private function recordUpdateCheck(array $result): string
    {
        $check = $result['check'] ?? [];
        $download = $result['download'] ?? [];
        $apply = $result['apply'] ?? [];

        if (($check['available'] ?? false) === true) {
            if (($download['downloaded'] ?? false) !== true) {
                return $this->otaFailureMessage($download, 'Update download failed');
            }

            if (($apply['applied'] ?? false) !== true) {
                return $this->otaFailureMessage($apply, 'Could not stage update');
            }

            $version = trim((string) ($apply['release_version'] ?? $download['release_version'] ?? $check['release_version'] ?? ''));
            $this->markUpdatePending($version);
            $versionLabel = $version !== '' ? 'v'.ltrim($version, 'vV') : 'latest';

            return "Update {$versionLabel} ready · Close and reopen app";
        }

        if (($check['pending'] ?? false) === true) {
            $this->markUpdatePending(trim((string) (
                $check['pending_release_version'] ?? $check['release_version'] ?? $this->otaPendingReleaseVersion
            )));

            return 'Update ready · Close and reopen app';
        }

        $reason = strtolower(trim((string) ($check['reason'] ?? '')));
        $code = strtoupper(trim((string) ($check['code'] ?? '')));
        $isBridgeMissing = $reason === 'native bridge unavailable';

        if (
            $reason === 'missing endpoint'
            || $code === 'MISSING_ENDPOINT'
            || ($isBridgeMissing && ! $this->hasConfiguredOtaEndpoint())
        ) {
            return 'OTA endpoint is not configured yet';
        }

        if ($isBridgeMissing) {
            return 'Updates are only available on mobile devices';
        }

        if ($this->isDebugBuildRefusal($check)) {
            return self::OTA_DEBUG_BUILD_MESSAGE;
        }

        if (($check['up_to_date'] ?? false) === true) {
            return "You're on the latest version";
        }

        return $this->otaFailureMessage($check, 'Update check failed', 'Could not check for updates');
    }

    private function markUpdatePending(string $version): void
    {
        $this->otaHasPending = true;
        $this->otaCanRollback = true;
        $this->otaPendingReleaseVersion = $version;
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function otaFailureMessage(array $response, string $prefix, ?string $withoutReason = null): string
    {
        if ($this->isDebugBuildRefusal($response)) {
            return self::OTA_DEBUG_BUILD_MESSAGE;
        }

        $reason = trim((string) ($response['reason'] ?? $response['message'] ?? ''));

        return $reason !== ''
            ? "{$prefix}: {$reason}"
            : ($withoutReason ?? $prefix).'. Try again later.';
    }

    /**
     * @param  array<string, mixed>  $response
     */
    private function isDebugBuildRefusal(array $response): bool
    {
        return ($response['is_debug_bundle'] ?? false) === true || str_contains(
            strtolower(($response['reason'] ?? '').' '.($response['message'] ?? '')),
            'disabled on debug builds',
        );
    }

    private function hasConfiguredOtaEndpoint(): bool
    {
        foreach ([
            config('nativephp-ota.endpoint'),
            config('ota.endpoint'),
            config('nativephp.ota.endpoint'),
        ] as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return true;
            }
        }

        return false;
    }

    private function dispatchRemoteRefresh(): void
    {
        $this->async(static function (): array {
            try {
                $syncClient = app(ReelfluxSyncClient::class);
                $user = $syncClient->verifySessionIfStale(300);

                if ($user === null || ! $syncClient->isSignedIn()) {
                    return ['signedIn' => false, 'archivedCount' => 0];
                }
            } catch (Throwable) {
                return ['signedIn' => false, 'archivedCount' => null];
            }

            try {
                $archivedCount = count(app(WatchHistoryService::class)->listArchive());
            } catch (Throwable) {
                $archivedCount = null;
            }

            return ['signedIn' => true, 'archivedCount' => $archivedCount];
        })
            ->finished(function (mixed $result): void {
                $this->reloadLocalState();

                if (is_array($result) && $this->signedIn && is_int($result['archivedCount'] ?? null)) {
                    $this->archivedCount = $result['archivedCount'];
                }
            })
            ->failed(static function (): void {});
    }

    private function normalizeRate(float $rate): float
    {
        foreach ($this->allowedSpeeds() as $candidate) {
            if (abs($candidate - $rate) < 0.001) {
                return $candidate;
            }
        }

        return 1.0;
    }

    private function showToast(string $message): void
    {
        try {
            Dialog::toast($message);
        } catch (Throwable) {
            // Toast bridge may be unavailable off-device.
        }
    }
}
