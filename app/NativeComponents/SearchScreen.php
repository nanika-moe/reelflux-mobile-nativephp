<?php

namespace App\NativeComponents;

use App\Services\DramaTipClient;
use App\Services\ReelfluxSyncClient;
use App\Services\WatchHistoryService;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Throwable;

/**
 * Afterlight search, genre browse, and direct series link-paste screen.
 */
class SearchScreen extends NativeComponent
{
    public const ALL_CATEGORY_KEY = 'all';

    public string $query = '';

    public string $selectedCategory = '';

    public string $selectedCategoryLabel = '';

    public bool $hasSearched = false;

    public bool $loading = false;

    public ?string $errorMessage = null;

    public bool $isSignedIn = false;

    /**
     * @var array{slug: string, episode: ?int}|null
     */
    public ?array $detectedLink = null;

    /**
     * @var list<array{slug: string, title: string, poster: string, episodesCount: int, rating: ?float, language: ?string, genres: list<string>}>
     */
    public array $results = [];

    /**
     * @var list<array{slug: string, title: string, poster: string, episodeNumber: int, episodesCount: int, watched: list<int>, resumeSeconds: int, updatedAt: int, deleted: bool, dirty: bool, synced: bool}>
     */
    public array $recentHistory = [];

    public function mount(): void
    {
        $this->refreshLocalContext();

        $initialQuery = trim((string) ($this->query('q') ?? ''));
        $initialCategory = trim((string) ($this->query('category') ?? ''));

        if ($initialQuery !== '') {
            $this->query = $initialQuery;
            $this->detectedLink = $this->parseLink($initialQuery);

            if ($this->detectedLink === null) {
                $this->performSearch($initialQuery);
            }

            return;
        }

        if ($initialCategory !== '') {
            $this->selectCategory($initialCategory);
        }
    }

    public function onResume(): void
    {
        $this->refreshLocalContext();
    }

    public function updatedQuery(string $value): void
    {
        $trimmed = trim($value);
        $this->errorMessage = null;

        if ($trimmed === '') {
            $this->detectedLink = null;
            $this->hasSearched = false;
            $this->results = [];
            $this->selectedCategory = '';
            $this->selectedCategoryLabel = '';
            $this->loading = false;

            return;
        }

        $link = $this->parseLink($trimmed);
        $this->detectedLink = $link;

        if ($link !== null) {
            $this->hasSearched = false;
            $this->results = [];
            $this->selectedCategory = '';
            $this->selectedCategoryLabel = '';
            $this->loading = false;

            return;
        }

        $this->performSearch($trimmed);
    }

    public function runSearch(?string $submitted = null): void
    {
        $raw = $submitted ?? $this->query;
        $this->query = $raw;
        $trimmed = trim($raw);
        $this->errorMessage = null;

        if ($trimmed === '') {
            $this->clearSearch();

            return;
        }

        $link = $this->parseLink($trimmed);
        $this->detectedLink = $link;

        if ($link !== null) {
            $this->navigateToLink($link);

            return;
        }

        $this->performSearch($trimmed);
    }

    public function openDetectedLink(): void
    {
        $link = $this->detectedLink ?? $this->parseLink($this->query);

        if ($link === null) {
            return;
        }

        $this->navigateToLink($link);
    }

    public function openDetectedSeries(): void
    {
        $link = $this->detectedLink ?? $this->parseLink($this->query);

        if ($link === null) {
            return;
        }

        $this->navigate('/series/'.$link['slug']);
    }

    public function selectCategory(string $categoryKey, ?bool $selected = null): void
    {
        $normalizedKey = $categoryKey === '' ? self::ALL_CATEGORY_KEY : $categoryKey;
        $isDefaultAllChipTap = $selected === false
            && $normalizedKey === self::ALL_CATEGORY_KEY
            && $this->selectedCategory === ''
            && trim($this->query) === '';

        if (! $isDefaultAllChipTap && ($selected === false || ($selected === null && $this->selectedCategory === $normalizedKey))) {
            $this->clearCategory();

            return;
        }

        $label = $this->resolveCategoryLabel($normalizedKey);
        $apiCategory = $normalizedKey === self::ALL_CATEGORY_KEY ? '' : $normalizedKey;

        $this->query = '';
        $this->detectedLink = null;
        $this->hasSearched = false;
        $this->selectedCategory = $normalizedKey;
        $this->selectedCategoryLabel = $label;
        $this->errorMessage = null;
        $this->loading = true;

        try {
            $dramaTip = app(DramaTipClient::class);
            $this->results = array_values($dramaTip->listSeries(1, $apiCategory));
            $upstreamError = method_exists($dramaTip, 'lastError') ? $dramaTip->lastError() : null;

            if ($this->results === [] && is_string($upstreamError) && trim($upstreamError) !== '') {
                $this->errorMessage = 'Connection error — could not load '.$label.' dramas right now. Check your connection and try again.';
            }
        } catch (Throwable) {
            $this->results = [];
            $this->errorMessage = 'Connection error — could not load '.$label.' dramas right now. Check your connection and try again.';
        } finally {
            $this->loading = false;
        }
    }

    public function clearCategory(): void
    {
        $this->selectedCategory = '';
        $this->selectedCategoryLabel = '';
        $this->results = [];
        $this->errorMessage = null;
        $this->loading = false;
    }

    public function clearSearch(): void
    {
        $this->query = '';
        $this->detectedLink = null;
        $this->selectedCategory = '';
        $this->selectedCategoryLabel = '';
        $this->hasSearched = false;
        $this->results = [];
        $this->errorMessage = null;
        $this->loading = false;
    }

    public function retrySearch(): void
    {
        $trimmed = trim($this->query);

        if ($trimmed !== '' && $this->detectedLink === null) {
            $this->performSearch($trimmed);

            return;
        }

        if ($this->selectedCategory !== '') {
            $categoryToRetry = $this->selectedCategory;
            $this->selectedCategory = '';
            $this->selectCategory($categoryToRetry, true);
        }
    }

    public function openSeries(string $slug): void
    {
        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return;
        }

        $this->navigate('/series/'.$cleanSlug);
    }

    public function resumeSeries(string $slug, int $episodeNumber): void
    {
        $cleanSlug = trim($slug);

        if ($cleanSlug === '') {
            return;
        }

        $this->navigate('/watch/'.$cleanSlug.'/'.max(1, $episodeNumber));
    }

    public function render(): View
    {
        return view('native.search-screen', [
            'activeCategory' => $this->selectedCategory !== ''
                ? $this->selectedCategory
                : (trim($this->query) === '' ? self::ALL_CATEGORY_KEY : ''),
            'activeQuery' => trim($this->query),
            'categories' => $this->browseCategories(),
            'detectedTitle' => $this->detectedLink !== null ? $this->formatSlugTitle($this->detectedLink['slug']) : null,
            'historyCards' => $this->formattedHistoryCards(),
            'searchPlaceholder' => 'Search dramas or paste /series/... link',
        ]);
    }

    private function performSearch(string $query): void
    {
        $this->selectedCategory = '';
        $this->selectedCategoryLabel = '';
        $this->hasSearched = true;
        $this->errorMessage = null;
        $this->loading = true;

        try {
            $dramaTip = app(DramaTipClient::class);
            $this->results = array_values($dramaTip->searchSeries($query));
            $upstreamError = method_exists($dramaTip, 'lastError') ? $dramaTip->lastError() : null;

            if ($this->results === [] && is_string($upstreamError) && trim($upstreamError) !== '') {
                $this->errorMessage = 'Connection error — search failed to reach the catalog. Check your connection and try again.';
            }
        } catch (Throwable) {
            $this->results = [];
            $this->errorMessage = 'Connection error — search failed to reach the catalog. Check your connection and try again.';
        } finally {
            $this->loading = false;
        }
    }

    /**
     * @return array{slug: string, episode: ?int}|null
     */
    private function parseLink(string $input): ?array
    {
        $trimmed = trim($input);

        if ($trimmed === '') {
            return null;
        }

        $parsed = DramaTipClient::parseSeriesLink($trimmed);

        if ($parsed === null || ($parsed['slug'] ?? '') === '') {
            return null;
        }

        $episode = isset($parsed['episode']) && (int) $parsed['episode'] > 0
            ? (int) $parsed['episode']
            : null;

        return [
            'slug' => (string) $parsed['slug'],
            'episode' => $episode,
        ];
    }

    /**
     * @param  array{slug: string, episode: ?int}  $link
     */
    private function navigateToLink(array $link): void
    {
        if ($link['episode'] !== null) {
            $this->navigate('/watch/'.$link['slug'].'/'.$link['episode']);

            return;
        }

        $this->navigate('/series/'.$link['slug']);
    }

    private function refreshLocalContext(): void
    {
        try {
            $this->isSignedIn = app(ReelfluxSyncClient::class)->isSignedIn();
        } catch (Throwable) {
            $this->isSignedIn = false;
        }

        try {
            $this->recentHistory = array_values(app(WatchHistoryService::class)->continueWatching(8));
        } catch (Throwable) {
            $this->recentHistory = [];
        }
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    private function browseCategories(): array
    {
        $configured = config('reelflux.categories', []);
        $categories = [];

        if (! is_array($configured)) {
            return $categories;
        }

        foreach ($configured as $item) {
            if (! is_array($item)) {
                continue;
            }

            $id = (string) ($item['id'] ?? '');
            $label = (string) ($item['label'] ?? '');

            if ($label === '') {
                continue;
            }

            $categories[] = [
                'key' => $id === '' ? self::ALL_CATEGORY_KEY : $id,
                'label' => $label,
            ];
        }

        return $categories;
    }

    private function resolveCategoryLabel(string $categoryKey): string
    {
        foreach ($this->browseCategories() as $category) {
            if ($category['key'] === $categoryKey) {
                return $category['label'];
            }
        }

        return $this->formatSlugTitle($categoryKey);
    }

    /**
     * @return list<array{slug: string, title: string, poster: string, episodeNumber: int, episodesCount: int, timeLabel: string, progress: float}>
     */
    private function formattedHistoryCards(): array
    {
        $cards = [];

        foreach ($this->recentHistory as $item) {
            $episodeNumber = max(1, (int) ($item['episodeNumber'] ?? 1));
            $episodesCount = max($episodeNumber, (int) ($item['episodesCount'] ?? 1));
            $progress = min(1.0, max(0.04, $episodeNumber / $episodesCount));

            $cards[] = [
                'slug' => (string) ($item['slug'] ?? ''),
                'title' => (string) ($item['title'] ?? ''),
                'poster' => (string) ($item['poster'] ?? ''),
                'episodeNumber' => $episodeNumber,
                'episodesCount' => $episodesCount,
                'timeLabel' => $this->formatSeconds((int) ($item['resumeSeconds'] ?? 0)),
                'progress' => $progress,
            ];
        }

        return $cards;
    }

    private function formatSeconds(int $seconds): string
    {
        $clamped = max(0, $seconds);
        $minutes = intdiv($clamped, 60);
        $remainder = $clamped % 60;

        return $minutes.':'.str_pad((string) $remainder, 2, '0', STR_PAD_LEFT);
    }

    private function formatSlugTitle(string $slug): string
    {
        $words = array_filter(explode('-', str_replace('_', '-', trim($slug))));

        if ($words === []) {
            return $slug;
        }

        return implode(' ', array_map(static fn (string $word): string => ucfirst($word), $words));
    }
}
