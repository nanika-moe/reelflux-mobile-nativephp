<?php

namespace App\NativeComponents;

use App\Models\AppSetting;
use App\Models\WatchHistory;
use App\Services\ReelfluxSyncClient;
use App\Services\WatchHistoryService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Native\Mobile\Attributes\Lazy;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Facades\Dialog;
use Throwable;

#[Lazy]
class ArchiveScreen extends NativeComponent
{
    private const int HISTORY_SYNC_THROTTLE_MS = 30_000;

    public bool $signedIn = false;

    public string $filter = 'all';

    /**
     * @var list<array{slug: string, title: string, poster: string, episodeNumber: int, episodesCount: int, watched?: list<int>, resumeSeconds?: int, archivedAt: int}>
     */
    public array $items = [];

    /**
     * @var list<array{slug: string, title: string, poster: string, episodeNumber: int, episodesCount: int, watched: list<int>, resumeSeconds: int, updatedAt: int, deleted: bool, dirty: bool, synced: bool}>
     */
    public array $historyItems = [];

    public function mount(): void
    {
        $this->reloadLocalState();

        if ($this->signedIn) {
            $this->dispatchRemoteSync();
        }
    }

    public function onResume(): void
    {
        $this->reloadLocalState();

        if ($this->signedIn) {
            $this->dispatchRemoteSync();
        }
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter === 'archived' ? 'archived' : 'all';
    }

    public function signInWithGoogle(): void
    {
        app(ReelfluxSyncClient::class)->startGoogleSignIn();
    }

    public function watchEntry(string $slug, int $episodeNumber, bool $archived = false): void
    {
        if ($archived) {
            $this->restoreAndPlay($slug);

            return;
        }

        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return;
        }

        $this->navigate('/watch/'.rawurlencode($cleanSlug).'/'.max(1, $episodeNumber));
    }

    public function restoreAndPlay(string $slug): void
    {
        $meta = $this->findItem($slug);
        $restored = app(WatchHistoryService::class)->restoreFromArchive($slug, $meta);

        $episode = max(1, (int) ($restored['episodeNumber'] ?? $meta['episodeNumber'] ?? 1));
        $this->navigate('/watch/'.rawurlencode($slug).'/'.$episode);
    }

    public function restoreOnly(string $slug): void
    {
        $meta = $this->findItem($slug);
        $restored = app(WatchHistoryService::class)->restoreFromArchive($slug, $meta);

        $this->reloadLocalState();

        if ($this->signedIn) {
            $this->dispatchRemoteSync();
        }

        if ($restored !== null) {
            $title = trim((string) ($restored['title'] ?? $meta['title'] ?? $slug));
            $this->showToast('Restored "'.$title.'" to Up next');
        }
    }

    public function goHome(): void
    {
        $this->navigate('/');
    }

    public function formatArchiveDate(int $timestamp): string
    {
        if ($timestamp <= 0) {
            return 'Archived recently';
        }

        $seconds = $timestamp > 1_000_000_000_000 ? intdiv($timestamp, 1000) : $timestamp;
        $date = Carbon::createFromTimestamp($seconds);

        if ($date->year !== now()->year) {
            return 'Archived '.$date->format('M j, Y');
        }

        return 'Archived '.$date->format('M j');
    }

    /**
     * @return array{month: string, day: string, year: ?string}
     */
    public function formatDiaryDateParts(int $timestamp): array
    {
        $date = $timestamp > 0
            ? Carbon::createFromTimestamp($timestamp > 1_000_000_000_000 ? intdiv($timestamp, 1000) : $timestamp)
            : now();

        return [
            'month' => $date->format('M'),
            'day' => $date->format('d'),
            'year' => $date->year !== now()->year ? (string) $date->year : null,
        ];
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

        return min(1.0, max(0.0, $episodeNumber / $episodesCount));
    }

    public function render(): View
    {
        $entries = $this->buildDiaryEntries();
        $visibleEntries = $this->filter === 'archived'
            ? array_values(array_filter($entries, static fn (array $entry): bool => $entry['archived']))
            : $entries;

        return view('native.archive-screen', [
            'entries' => $entries,
            'visibleEntries' => $visibleEntries,
            'allCount' => count($entries),
            'archivedCount' => count($this->items),
        ]);
    }

    /**
     * @return list<array{
     *     slug: string,
     *     title: string,
     *     poster: string,
     *     episodeNumber: int,
     *     episodesCount: int,
     *     watchedCount: int,
     *     resumeSeconds: int,
     *     timestamp: int,
     *     completed: bool,
     *     archived: bool,
     *     progress: float,
     *     actionLabel: string,
     *     dateParts: array{month: string, day: string, year: ?string}
     * }>
     */
    private function buildDiaryEntries(): array
    {
        $archivedSlugs = [];

        foreach ($this->items as $archivedItem) {
            $archivedSlugs[$archivedItem['slug']] = true;
        }

        $entries = [];

        foreach ($this->historyItems as $item) {
            if (isset($archivedSlugs[$item['slug']])) {
                continue;
            }

            $episodeNumber = max(1, (int) $item['episodeNumber']);
            $episodesCount = max(0, (int) $item['episodesCount']);
            $watchedCount = count($item['watched']) > 0 ? count($item['watched']) : $episodeNumber;
            $clampedWatched = $episodesCount > 0 ? min($episodesCount, $watchedCount) : $watchedCount;
            $resumeSeconds = max(0, (int) $item['resumeSeconds']);
            $completed = $episodesCount > 0 && $episodeNumber >= $episodesCount && $resumeSeconds === 0;
            $timestamp = max(0, (int) $item['updatedAt']);

            $entries[] = [
                'slug' => $item['slug'],
                'title' => $item['title'] !== '' ? $item['title'] : $item['slug'],
                'poster' => $item['poster'],
                'episodeNumber' => $episodeNumber,
                'episodesCount' => $episodesCount,
                'watchedCount' => $clampedWatched,
                'resumeSeconds' => $resumeSeconds,
                'timestamp' => $timestamp,
                'completed' => $completed,
                'archived' => false,
                'progress' => $completed ? 1.0 : $this->progressRatio($clampedWatched, $episodesCount),
                'actionLabel' => $completed ? 'Watch' : 'Resume',
                'dateParts' => $this->formatDiaryDateParts($timestamp),
            ];
        }

        foreach ($this->items as $item) {
            $episodeNumber = max(1, (int) $item['episodeNumber']);
            $episodesCount = max(0, (int) $item['episodesCount']);
            $watchedList = is_array($item['watched'] ?? null) ? $item['watched'] : [];
            $watchedCount = count($watchedList) > 0 ? count($watchedList) : $episodeNumber;
            $clampedWatched = $episodesCount > 0 ? min($episodesCount, $watchedCount) : $watchedCount;
            $resumeSeconds = max(0, (int) ($item['resumeSeconds'] ?? 0));
            $completed = $episodesCount > 0 && $episodeNumber >= $episodesCount;
            $timestamp = max(0, (int) $item['archivedAt']);

            $entries[] = [
                'slug' => $item['slug'],
                'title' => $item['title'] !== '' ? $item['title'] : $item['slug'],
                'poster' => $item['poster'],
                'episodeNumber' => $episodeNumber,
                'episodesCount' => $episodesCount,
                'watchedCount' => $clampedWatched,
                'resumeSeconds' => $resumeSeconds,
                'timestamp' => $timestamp,
                'completed' => $completed,
                'archived' => true,
                'progress' => $completed ? 1.0 : $this->progressRatio($clampedWatched, $episodesCount),
                'actionLabel' => 'Watch',
                'dateParts' => $this->formatDiaryDateParts($timestamp),
            ];
        }

        usort($entries, static fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']);

        return $entries;
    }

    private function reloadLocalState(): void
    {
        try {
            $syncClient = app(ReelfluxSyncClient::class);
            $user = $syncClient->currentUser(false);
            $this->signedIn = $user !== null && $syncClient->isSignedIn();
        } catch (Throwable) {
            $this->signedIn = false;
        }

        if (! $this->signedIn) {
            $this->items = [];
            $this->historyItems = [];

            return;
        }

        $this->items = $this->loadLocalArchiveItems();
        $this->historyItems = $this->loadLocalActiveHistory();
    }

    private function dispatchRemoteSync(): void
    {
        $this->async(static function (): array {
            try {
                $syncClient = app(ReelfluxSyncClient::class);
                $user = $syncClient->verifySessionIfStale(300);

                if ($user === null || ! $syncClient->isSignedIn()) {
                    return ['signedIn' => false, 'items' => []];
                }
            } catch (Throwable) {
                return ['signedIn' => false, 'items' => null];
            }

            $nowMs = now()->getTimestampMs();
            $lastSyncRaw = AppSetting::getValue(HomeScreen::SETTING_LAST_HISTORY_SYNC_MS);
            $shouldSync = true;

            if ($lastSyncRaw !== null && is_numeric($lastSyncRaw)) {
                $elapsedMs = $nowMs - (int) $lastSyncRaw;

                if ($elapsedMs >= 0 && $elapsedMs < self::HISTORY_SYNC_THROTTLE_MS) {
                    $shouldSync = false;
                }
            }

            if ($shouldSync) {
                try {
                    app(WatchHistoryService::class)->syncWithServer();
                    AppSetting::setValue(HomeScreen::SETTING_LAST_HISTORY_SYNC_MS, (string) $nowMs);
                } catch (Throwable) {
                    // Keep Diary screen responsive when offline or sync endpoint fails.
                }
            }

            try {
                $items = app(WatchHistoryService::class)->listArchive();
            } catch (Throwable) {
                $items = null;
            }

            return ['signedIn' => true, 'items' => $items];
        })
            ->finished(function (mixed $result): void {
                if (! is_array($result)) {
                    $this->reloadLocalState();

                    return;
                }

                $this->signedIn = (bool) ($result['signedIn'] ?? false);

                if (! $this->signedIn) {
                    $this->items = [];
                    $this->historyItems = [];

                    return;
                }

                if (is_array($result['items'] ?? null)) {
                    $this->items = array_values($result['items']);
                } else {
                    $this->items = $this->loadLocalArchiveItems();
                }

                $this->historyItems = $this->loadLocalActiveHistory();
            })
            ->failed(static function (): void {});
    }

    /**
     * @return list<array{slug: string, title: string, poster: string, episodeNumber: int, episodesCount: int, watched: list<int>, resumeSeconds: int, archivedAt: int}>
     */
    private function loadLocalArchiveItems(): array
    {
        try {
            $rows = WatchHistory::query()
                ->where('deleted', true)
                ->orderByDesc('updated_at_ms')
                ->get();
        } catch (Throwable) {
            return [];
        }

        $items = [];

        foreach ($rows as $row) {
            $items[] = [
                'slug' => (string) $row->slug,
                'title' => (string) $row->title,
                'poster' => (string) $row->poster,
                'episodeNumber' => max(1, (int) $row->episode_number),
                'episodesCount' => max(0, (int) $row->episodes_count),
                'watched' => is_array($row->watched) ? array_values(array_map('intval', $row->watched)) : [],
                'resumeSeconds' => max(0, (int) $row->resume_seconds),
                'archivedAt' => max(0, (int) $row->updated_at_ms),
            ];
        }

        return $items;
    }

    /**
     * @return list<array{slug: string, title: string, poster: string, episodeNumber: int, episodesCount: int, watched: list<int>, resumeSeconds: int, updatedAt: int, deleted: bool, dirty: bool, synced: bool}>
     */
    private function loadLocalActiveHistory(): array
    {
        try {
            return array_values(
                app(WatchHistoryService::class)->continueWatching(WatchHistoryService::HISTORY_LIMIT),
            );
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{slug: string, title: string, poster: string, episodeNumber: int, episodesCount: int, watched?: list<int>, resumeSeconds?: int, archivedAt: int}|null
     */
    private function findItem(string $slug): ?array
    {
        foreach ($this->items as $item) {
            if ($item['slug'] === $slug) {
                return $item;
            }
        }

        return null;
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
