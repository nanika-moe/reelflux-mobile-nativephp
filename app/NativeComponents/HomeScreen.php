<?php

namespace App\NativeComponents;

use App\Models\AppSetting;
use App\Models\CachedPayload;
use App\Services\DramaTipClient;
use App\Services\ReelfluxSyncClient;
use App\Services\WatchHistoryService;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Dialog;
use Nativephp\MobileOta\Facades\Ota;
use Throwable;

#[Lazy]
class HomeScreen extends NativeComponent
{
    public const string SETTING_LAST_HISTORY_SYNC_MS = 'history.last_sync_at_ms';

    public const string SETTING_LAST_OTA_CHECK_MS = 'ota.last_check_at_ms';

    private const int HISTORY_SYNC_THROTTLE_MS = 30_000;

    private const int OTA_CHECK_THROTTLE_MS = 3_600_000;

    private const int OTA_CHECK_TIMEOUT_SECONDS = 360;

    private const int SPOTLIGHT_LIMIT = 5;

    public string $category = '';

    public int $page = 1;

    public bool $loading = false;

    public ?string $errorMessage = null;

    public bool $hasNextPage = true;

    public bool $isSignedIn = false;

    public bool $otaHasPending = false;

    public string $otaPendingReleaseVersion = '';

    public bool $otaNoticeDismissed = false;

    private bool $otaChecking = false;

    /**
     * @var array{id: string, name: string, email: string, image: ?string}|null
     */
    public ?array $user = null;

    /**
     * @var array{slug: string, title: string, poster: string, episodesCount: int, rating: ?float, language: ?string, genres: list<string>, synopsis?: string}|null
     */
    public ?array $featured = null;

    /**
     * @var list<array{slug: string, title: string, poster: string, episodesCount: int, rating: ?float, language: ?string, genres: list<string>, synopsis?: string}>
     */
    public array $spotlightItems = [];

    public int $spotlightIndex = 0;

    /**
     * @var list<array{slug: string, title: string, poster: string, episodesCount: int, rating: ?float, language: ?string, genres: list<string>}>
     */
    public array $items = [];

    /**
     * @var list<array{slug: string, title: string, poster: string, episodeNumber: int, episodesCount: int, watched: list<int>, resumeSeconds: int, updatedAt: int, deleted: bool, dirty: bool, synced: bool}>
     */
    public array $continueWatching = [];

    public function mount(): void
    {
        $this->reloadLocalState();
        $this->refreshOtaPendingState();

        if ($this->isSignedIn) {
            $this->dispatchRemoteSync(forceSync: false);
        }

        $this->dispatchBackgroundOtaCheckIfDue();
        $this->loadCatalog();
    }

    public function onResume(): void
    {
        $this->reloadLocalState();
        $this->refreshOtaPendingState();

        if ($this->isSignedIn) {
            $this->dispatchRemoteSync(forceSync: false);
        }

        $this->dispatchBackgroundOtaCheckIfDue();
    }

    public function dismissOtaNotice(): void
    {
        $this->otaNoticeDismissed = true;
    }

    public function restartForUpdate(): void
    {
        try {
            $result = Ota::apply(['restart' => true]);

            if (($result['applied'] ?? false) === true) {
                $version = trim((string) ($result['release_version'] ?? $this->otaPendingReleaseVersion));
                $label = $version !== '' ? 'v'.ltrim($version, 'vV') : 'the update';
                $this->otaNoticeDismissed = true;
                $this->showToast("Close and reopen Reelflux to finish applying {$label}");

                return;
            }
        } catch (Throwable) {
            // Fall through to generic guidance toast.
        }

        $this->showToast('Close and reopen Reelflux to finish updating');
    }

    public function selectCategory(string $categoryId, ?bool $selected = null): void
    {
        $normalized = $this->normalizeCategory($categoryId);

        if ($this->category === $normalized && $this->page === 1 && $this->errorMessage === null && $this->items !== []) {
            return;
        }

        $this->category = $normalized;
        $this->page = 1;
        $this->loadCatalog();
    }

    public function previousPage(): void
    {
        if ($this->page <= 1) {
            return;
        }

        $this->page--;
        $this->loadCatalog();
    }

    public function nextPage(): void
    {
        if (! $this->hasNextPage) {
            return;
        }

        $this->page++;
        $this->loadCatalog();
    }

    public function refreshCatalog(): void
    {
        $this->reloadLocalState();

        if ($this->isSignedIn) {
            $this->dispatchRemoteSync(forceSync: true);
        }

        $this->loadCatalog();
    }

    public function retryCatalog(): void
    {
        $this->loadCatalog();
    }

    public function removeHistoryItem(string $slug): void
    {
        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return;
        }

        $signedIn = $this->isSignedIn;

        try {
            app(WatchHistoryService::class)->removeOrArchive($cleanSlug, $signedIn);
        } catch (Throwable) {
            // Keep UI responsive even if remote archive sync fails offline.
        }

        $this->reloadLocalState();
        $this->showToast($signedIn ? 'Moved to archive' : 'Removed from history');
    }

    public function openSearch(): void
    {
        $this->navigate('/search');
    }

    public function openAccount(): void
    {
        $this->navigate('/account');
    }

    public function openArchive(): void
    {
        $this->navigate('/archive');
    }

    public function openSeries(string $slug): void
    {
        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return;
        }

        $this->navigate('/series/'.rawurlencode($cleanSlug));
    }

    public function resumeSeries(string $slug, int $episodeNumber): void
    {
        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return;
        }

        $this->navigate('/watch/'.rawurlencode($cleanSlug).'/'.max(1, $episodeNumber));
    }

    public function playFeatured(): void
    {
        if ($this->featured === null) {
            return;
        }

        $slug = trim($this->featured['slug']);

        if ($slug === '') {
            return;
        }

        $history = $this->findHistoryForSeries($slug);
        $episode = $history !== null ? max(1, (int) $history['episodeNumber']) : 1;

        $this->navigate('/watch/'.rawurlencode($slug).'/'.$episode);
    }

    public function openFeaturedDetails(): void
    {
        if ($this->featured === null) {
            return;
        }

        $slug = trim($this->featured['slug']);

        if ($slug === '') {
            return;
        }

        $this->navigate('/series/'.rawurlencode($slug));
    }

    public function selectSpotlight(int $index): void
    {
        if ($this->spotlightItems === []) {
            return;
        }

        $clamped = max(0, min($index, count($this->spotlightItems) - 1));
        $this->spotlightIndex = $clamped;
        $this->featured = $this->enrichFeaturedSynopsis($this->spotlightItems[$clamped]);
    }

    public function surpriseMe(): void
    {
        $pool = $this->spotlightItems !== [] ? $this->spotlightItems : $this->items;

        if ($pool === []) {
            return;
        }

        $pick = $pool[array_rand($pool)];
        $slug = trim((string) ($pick['slug'] ?? ''));

        if ($slug === '') {
            return;
        }

        $history = $this->findHistoryForSeries($slug);
        $episode = $history !== null ? max(1, (int) $history['episodeNumber']) : 1;

        $this->navigate('/watch/'.rawurlencode($slug).'/'.$episode);
    }

    public function formatDuration(int $seconds): string
    {
        $clamped = max(0, $seconds);
        $minutes = intdiv($clamped, 60);
        $remainder = $clamped % 60;

        return sprintf('%d:%02d', $minutes, $remainder);
    }

    public function progressRatio(int $episodeNumber, int $episodesCount): float
    {
        if ($episodesCount <= 0) {
            return 0.0;
        }

        $ratio = max(1, $episodeNumber) / $episodesCount;

        return max(0.04, min(1.0, round($ratio, 3)));
    }

    public function render(): View
    {
        $categories = $this->configuredCategories();
        $activeCategoryLabel = $this->categoryLabel($this->category, $categories);

        $continueCards = array_map(
            fn (array $item): array => [
                ...$item,
                'timeLabel' => $this->formatDuration((int) $item['resumeSeconds']),
                'progress' => $this->progressRatio((int) $item['episodeNumber'], (int) $item['episodesCount']),
            ],
            $this->continueWatching,
        );

        $featuredHistory = $this->featured !== null
            ? $this->findHistoryForSeries($this->featured['slug'])
            : null;

        $featuredCtaLabel = $featuredHistory !== null
            ? 'Continue episode '.max(1, (int) $featuredHistory['episodeNumber'])
            : 'Watch episode 1';

        $featuredSynopsis = $this->featured !== null ? trim((string) ($this->featured['synopsis'] ?? '')) : '';
        $featuredGenresLine = $this->buildFeaturedGenresLine($this->featured);
        $featuredSubtitle = $this->buildFeaturedSubtitle($this->featured);
        $featuredLanguage = $this->featured !== null && $this->featured['language'] !== null
            ? trim($this->featured['language'])
            : '';

        $spotlightCount = count($this->spotlightItems);
        $spotlightCounter = $spotlightCount > 1
            ? sprintf('%02d / %02d', min($this->spotlightIndex, $spotlightCount - 1) + 1, $spotlightCount)
            : null;

        $otaUpdateLabel = $this->otaPendingReleaseVersion !== ''
            ? 'Update v'.ltrim($this->otaPendingReleaseVersion, 'vV').' ready'
            : 'Update ready';

        return view('native.home-screen', [
            'categories' => $categories,
            'activeCategoryLabel' => $activeCategoryLabel,
            'catalogHeading' => $this->category === '' ? 'The catalog' : $activeCategoryLabel,
            'continueCards' => $continueCards,
            'featuredCtaLabel' => $featuredCtaLabel,
            'featuredSynopsis' => $featuredSynopsis,
            'featuredGenresLine' => $featuredGenresLine,
            'featuredSubtitle' => $featuredSubtitle,
            'featuredLanguage' => $featuredLanguage !== '' ? $featuredLanguage : null,
            'featuredRating' => $this->featured !== null && $this->featured['rating'] !== null
                ? number_format((float) $this->featured['rating'], 1)
                : null,
            'spotlightItems' => $this->spotlightItems,
            'spotlightIndex' => $this->spotlightIndex,
            'spotlightCounter' => $spotlightCounter,
            'itemRows' => array_chunk($this->items, 2),
            'userInitial' => $this->userInitial(),
            'otaUpdateLabel' => $otaUpdateLabel,
        ]);
    }

    private function reloadLocalState(): void
    {
        try {
            $syncClient = app(ReelfluxSyncClient::class);
            $this->user = $syncClient->currentUser(false);
            $this->isSignedIn = $this->user !== null && $syncClient->isSignedIn();
        } catch (Throwable) {
            $this->isSignedIn = false;
            $this->user = null;
        }

        try {
            $this->continueWatching = array_values(
                app(WatchHistoryService::class)->continueWatching(16),
            );
        } catch (Throwable) {
            $this->continueWatching = [];
        }
    }

    private function refreshOtaPendingState(): void
    {
        try {
            $status = Ota::status();
        } catch (Throwable) {
            return;
        }

        if (($status['has_pending_update'] ?? false) === true) {
            $pendingVersion = trim((string) ($status['pending_release_version'] ?? ''));

            if ($pendingVersion !== '' && $pendingVersion !== $this->otaPendingReleaseVersion) {
                $this->otaNoticeDismissed = false;
            }

            $this->otaHasPending = true;
            $this->otaPendingReleaseVersion = $pendingVersion;
        } else {
            $this->otaHasPending = false;
            $this->otaPendingReleaseVersion = '';
        }
    }

    private function dispatchBackgroundOtaCheckIfDue(): void
    {
        if ($this->otaChecking || $this->otaHasPending || ! $this->hasConfiguredOtaEndpoint()) {
            return;
        }

        try {
            $status = Ota::status();

            if (($status['is_debug_bundle'] ?? false) === true || ($status['has_pending_update'] ?? false) === true) {
                return;
            }
        } catch (Throwable) {
            return;
        }

        $nowMs = now()->getTimestampMs();
        $lastCheckRaw = AppSetting::getValue(self::SETTING_LAST_OTA_CHECK_MS);

        if ($lastCheckRaw !== null && is_numeric($lastCheckRaw)) {
            $elapsedMs = $nowMs - (int) $lastCheckRaw;

            if ($elapsedMs >= 0 && $elapsedMs < self::OTA_CHECK_THROTTLE_MS) {
                return;
            }
        }

        AppSetting::setValue(self::SETTING_LAST_OTA_CHECK_MS, (string) $nowMs);
        $this->otaChecking = true;

        $this->async(static function (): array {
            $check = Ota::check();

            if (($check['pending'] ?? false) === true) {
                return [
                    'ready' => true,
                    'version' => trim((string) ($check['pending_release_version'] ?? $check['release_version'] ?? '')),
                ];
            }

            if (($check['available'] ?? false) !== true) {
                return ['ready' => false];
            }

            $download = Ota::download($check);

            if (($download['downloaded'] ?? false) !== true) {
                return ['ready' => false];
            }

            $apply = Ota::apply(['restart' => false]);

            if (($apply['applied'] ?? false) !== true) {
                return ['ready' => false];
            }

            return [
                'ready' => true,
                'version' => trim((string) ($apply['release_version'] ?? $download['release_version'] ?? $check['release_version'] ?? '')),
            ];
        })
            ->timeout(self::OTA_CHECK_TIMEOUT_SECONDS)
            ->finished(function (mixed $result): void {
                $this->otaChecking = false;

                if (is_array($result) && ($result['ready'] ?? false) === true) {
                    $this->otaHasPending = true;
                    $this->otaPendingReleaseVersion = trim((string) ($result['version'] ?? ''));
                    $this->otaNoticeDismissed = false;
                }
            })
            ->failed(function (): void {
                $this->otaChecking = false;
            });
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

    private function dispatchRemoteSync(bool $forceSync = false): void
    {
        $this->async(static function () use ($forceSync): bool {
            try {
                $syncClient = app(ReelfluxSyncClient::class);
                $user = $syncClient->verifySessionIfStale(300);

                if ($user === null || ! $syncClient->isSignedIn()) {
                    return true;
                }
            } catch (Throwable) {
                return false;
            }

            $nowMs = now()->getTimestampMs();

            if (! $forceSync) {
                $lastSyncRaw = AppSetting::getValue(self::SETTING_LAST_HISTORY_SYNC_MS);

                if ($lastSyncRaw !== null && is_numeric($lastSyncRaw)) {
                    $elapsedMs = $nowMs - (int) $lastSyncRaw;

                    if ($elapsedMs >= 0 && $elapsedMs < self::HISTORY_SYNC_THROTTLE_MS) {
                        return true;
                    }
                }
            }

            try {
                app(WatchHistoryService::class)->syncWithServer();
                AppSetting::setValue(self::SETTING_LAST_HISTORY_SYNC_MS, (string) $nowMs);
            } catch (Throwable) {
                // Keep Home screen responsive when offline or sync endpoint fails.
            }

            return true;
        })
            ->finished(function (): void {
                $this->reloadLocalState();
            })
            ->failed(static function (): void {});
    }

    private function loadCatalog(): void
    {
        $this->loading = true;
        $this->errorMessage = null;

        try {
            $dramaTip = app(DramaTipClient::class);
            $fetched = array_values($dramaTip->listSeries($this->page, $this->category));
            $upstreamError = method_exists($dramaTip, 'lastError') ? $dramaTip->lastError() : null;

            $this->items = $fetched;
            $this->hasNextPage = count($fetched) > 0;

            if ($this->page === 1 && $this->category === '' && $fetched !== []) {
                $this->spotlightItems = array_slice($fetched, 0, self::SPOTLIGHT_LIMIT);
                $this->spotlightIndex = min($this->spotlightIndex, max(0, count($this->spotlightItems) - 1));
                $this->featured = $this->enrichFeaturedSynopsis($this->spotlightItems[$this->spotlightIndex]);
            } elseif ($this->featured === null && $fetched !== []) {
                $this->spotlightItems = array_slice($fetched, 0, self::SPOTLIGHT_LIMIT);
                $this->spotlightIndex = 0;
                $this->featured = $this->enrichFeaturedSynopsis($this->spotlightItems[0]);
            }

            if ($fetched === []) {
                if (is_string($upstreamError) && trim($upstreamError) !== '') {
                    $this->hasNextPage = false;
                    $this->errorMessage = 'Connection error — could not reach the catalog. Check your connection and try again.';
                } elseif ($this->page === 1) {
                    $this->hasNextPage = false;
                    $this->errorMessage = 'Connection error — could not load dramas right now. Check your connection and try again.';
                }
            }
        } catch (Throwable) {
            $this->items = [];
            $this->hasNextPage = false;
            $this->errorMessage = 'Connection error — could not load dramas right now. Check your connection and try again.';
        } finally {
            $this->loading = false;
        }
    }

    /**
     * @return list<array{id: string, label: string}>
     */
    private function configuredCategories(): array
    {
        $configured = config('reelflux.categories', []);

        if (! is_array($configured)) {
            return [['id' => '', 'label' => 'All Latest']];
        }

        $categories = [];

        foreach ($configured as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $id = trim((string) ($entry['id'] ?? ''));
            $label = trim((string) ($entry['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $categories[] = [
                'id' => $id,
                'label' => $label,
            ];
        }

        return $categories !== [] ? $categories : [['id' => '', 'label' => 'All Latest']];
    }

    private function normalizeCategory(string $categoryId): string
    {
        $clean = trim($categoryId);

        foreach ($this->configuredCategories() as $entry) {
            if ($entry['id'] === $clean) {
                return $clean;
            }
        }

        return '';
    }

    /**
     * @param  list<array{id: string, label: string}>  $categories
     */
    private function categoryLabel(string $categoryId, array $categories): string
    {
        foreach ($categories as $entry) {
            if ($entry['id'] === $categoryId) {
                return $entry['label'];
            }
        }

        return 'All Latest';
    }

    /**
     * @return array{slug: string, title: string, poster: string, episodeNumber: int, episodesCount: int, watched: list<int>, resumeSeconds: int, updatedAt: int, deleted: bool, dirty: bool, synced: bool}|null
     */
    private function findHistoryForSeries(string $slug): ?array
    {
        foreach ($this->continueWatching as $item) {
            if ($item['slug'] === $slug) {
                return $item;
            }
        }

        try {
            return app(WatchHistoryService::class)->getForSeries($slug);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array{slug: string, title: string, poster: string, episodesCount: int, rating: ?float, language: ?string, genres: list<string>, synopsis?: string}  $featured
     * @return array{slug: string, title: string, poster: string, episodesCount: int, rating: ?float, language: ?string, genres: list<string>, synopsis?: string}
     */
    private function enrichFeaturedSynopsis(array $featured): array
    {
        if (trim((string) ($featured['synopsis'] ?? '')) !== '') {
            return $featured;
        }

        $slug = trim($featured['slug']);

        if ($slug === '') {
            return $featured;
        }

        try {
            $cached = CachedPayload::query()->find("dramatip:series:{$slug}");

            if ($cached !== null) {
                $decoded = json_decode((string) $cached->payload, true);

                if (is_array($decoded) && is_string($decoded['synopsis'] ?? null) && trim($decoded['synopsis']) !== '') {
                    $featured['synopsis'] = trim($decoded['synopsis']);
                }
            }
        } catch (Throwable) {
            // Fall back cleanly to genres or metadata blurb if cache lookup fails.
        }

        return $featured;
    }

    /**
     * @param  array{slug: string, title: string, poster: string, episodesCount: int, rating: ?float, language: ?string, genres: list<string>, synopsis?: string}|null  $featured
     */
    private function buildFeaturedGenresLine(?array $featured): string
    {
        if ($featured === null) {
            return '';
        }

        $genres = array_values(array_filter(
            array_map(static fn (mixed $genre): string => trim((string) $genre), $featured['genres']),
            static fn (string $genre): bool => $genre !== '',
        ));

        return $genres !== [] ? implode(' · ', array_slice($genres, 0, 3)) : '';
    }

    /**
     * @param  array{slug: string, title: string, poster: string, episodesCount: int, rating: ?float, language: ?string, genres: list<string>, synopsis?: string}|null  $featured
     */
    private function buildFeaturedSubtitle(?array $featured): string
    {
        if ($featured === null) {
            return '';
        }

        $synopsis = trim((string) ($featured['synopsis'] ?? ''));

        if ($synopsis !== '') {
            return $synopsis;
        }

        $genresLine = $this->buildFeaturedGenresLine($featured);

        if ($genresLine !== '') {
            return $genresLine;
        }

        $episodesCount = max(0, (int) $featured['episodesCount']);

        if ($episodesCount > 0) {
            return "Watch all {$episodesCount} vertical episodes ad-free on Reelflux.";
        }

        return 'Vertical short drama ready for ad-free streaming on Reelflux.';
    }

    private function userInitial(): string
    {
        if ($this->user === null) {
            return 'R';
        }

        $source = trim($this->user['name'] !== '' ? $this->user['name'] : $this->user['email']);

        if ($source === '') {
            return 'R';
        }

        return mb_strtoupper(mb_substr($source, 0, 1));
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
