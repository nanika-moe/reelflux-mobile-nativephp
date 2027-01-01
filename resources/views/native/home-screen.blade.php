@use('App\Icons\Android')
@use('App\Icons\Ios')

<native:column class="w-full h-full bg-theme-background">
    {{-- Afterlight Reelflux Brand Header --}}
    <native:row class="w-full items-center justify-between gap-2 px-4 py-2 bg-theme-background border-b border-theme-outline-variant">
        <native:row class="items-center gap-2.5 flex-1">
            <native:column class="w-[32] h-[32] rounded-xl bg-theme-primary items-center justify-center shrink-0">
                <native:icon :ios="Ios::PlayFill" :android="Android::PlayArrow" :size="16" class="text-theme-on-primary" />
            </native:column>

            <native:text class="text-[20] font-bold text-theme-on-surface leading-tight" max-lines="1">
                Reelflux
            </native:text>
        </native:row>

        <native:row class="items-center gap-1 shrink-0">
            <native:pressable
                ref="header-sync-pill"
                @press="openAccount"
                :a11y-label="$isSignedIn ? 'Account synced. Open account settings.' : 'Sign in to sync your diary and history.'"
                class="min-h-[44] items-center justify-center"
            >
                <native:row class="h-[34] px-3 rounded-full border items-center gap-2 {{ $isSignedIn ? 'bg-theme-success/10 border-theme-success/40' : 'bg-theme-surface border-theme-outline' }}">
                    <native:rect class="w-[7] h-[7] rounded-full {{ $isSignedIn ? 'bg-theme-success' : 'bg-theme-primary' }}" />
                    <native:text class="text-[12] font-semibold {{ $isSignedIn ? 'text-theme-success' : 'text-theme-on-surface' }}" max-lines="1">
                        {{ $isSignedIn ? 'Synced' : 'Sign in' }}
                    </native:text>
                    @if ($isSignedIn)
                        <native:column class="w-[20] h-[20] rounded-full bg-theme-primary items-center justify-center">
                            <native:text class="text-[10] font-bold text-theme-on-primary">
                                {{ $userInitial }}
                            </native:text>
                        </native:column>
                    @endif
                </native:row>
            </native:pressable>
        </native:row>
    </native:row>

    {{-- Scrollable Feed with Pull-to-Refresh --}}
    <native:refreshable @refresh="refreshCatalog" class="w-full flex-1 bg-theme-background">
        <native:column class="w-full pt-4 pb-12 gap-5">
            {{-- Spotlight Hero Card --}}
            @if ($featured !== null)
                <native:column class="w-full px-4">
                    <native:column
                        ref="featured-hero-card"
                        class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-4 gap-3.5"
                    >
                        <native:row class="w-full items-center justify-between gap-2">
                            <native:row class="items-center gap-2">
                                <native:rect class="w-[6] h-[6] rounded-full bg-theme-primary" />
                                <native:text class="text-[11] font-bold uppercase tracking-widest text-theme-primary" max-lines="1">
                                    Spotlight
                                </native:text>
                                <native:row class="px-2.5 py-0.5 rounded-full bg-theme-surface-variant border border-theme-outline-variant">
                                    <native:text class="text-[11] font-semibold text-theme-on-surface" max-lines="1">
                                        Newest
                                    </native:text>
                                </native:row>
                            </native:row>

                            @if ($spotlightCounter !== null)
                                <native:text class="text-[11] font-semibold text-theme-muted" max-lines="1">
                                    {{ $spotlightCounter }}
                                </native:text>
                            @endif
                        </native:row>

                        <native:row class="w-full items-start gap-3.5">
                            <native:pressable
                                @press="openFeaturedDetails"
                                :a11y-label="'View details for '.$featured['title']"
                                class="w-[104] shrink-0"
                            >
                                <native:column class="w-[104] h-[156] rounded-xl overflow-hidden bg-theme-surface-variant border border-theme-outline">
                                    @if ($featured['poster'] !== '')
                                        <native:image
                                            :src="$featured['poster']"
                                            fit="cover"
                                            class="w-full h-full"
                                            :alt="$featured['title']"
                                        />
                                    @else
                                        <native:column class="w-full h-full items-center justify-center bg-theme-surface-variant">
                                            <native:icon :ios="Ios::Film" :android="Android::Movie" :size="26" class="text-theme-muted" />
                                        </native:column>
                                    @endif
                                </native:column>
                            </native:pressable>

                            <native:column class="flex-1 gap-2">
                                <native:text class="text-[19] font-bold text-theme-on-surface leading-tight" max-lines="2">
                                    {{ $featured['title'] }}
                                </native:text>

                                <native:row class="w-full flex-wrap items-center gap-1.5">
                                    @if ($featuredRating !== null)
                                        <native:row class="items-center gap-1">
                                            <native:icon :ios="Ios::StarFill" :android="Android::Star" :size="12" color="#FFBF47" />
                                            <native:text class="text-xs font-bold text-theme-primary" max-lines="1">
                                                {{ $featuredRating }}
                                            </native:text>
                                        </native:row>
                                    @endif

                                    @if ($featured['episodesCount'] > 0)
                                        @if ($featuredRating !== null)
                                            <native:text class="text-xs text-theme-muted">·</native:text>
                                        @endif
                                        <native:text class="text-xs font-semibold text-theme-on-surface-variant" max-lines="1">
                                            {{ $featured['episodesCount'] === 1 ? '1 episode' : $featured['episodesCount'].' episodes' }}
                                        </native:text>
                                    @endif

                                    @if ($featuredLanguage !== null)
                                        <native:text class="text-xs text-theme-muted">·</native:text>
                                        <native:text class="text-xs font-semibold text-theme-on-surface-variant" max-lines="1">
                                            {{ $featuredLanguage }}
                                        </native:text>
                                    @endif
                                </native:row>

                                @if ($featuredSynopsis !== '')
                                    <native:text ref="featured-synopsis" class="text-xs text-theme-on-surface-variant leading-snug" max-lines="2">
                                        {{ $featuredSynopsis }}
                                    </native:text>
                                    @if ($featuredGenresLine !== '')
                                        <native:text class="text-[11] font-medium text-theme-muted" max-lines="1">
                                            {{ $featuredGenresLine }}
                                        </native:text>
                                    @endif
                                @elseif ($featuredSubtitle !== '')
                                    <native:text ref="featured-synopsis" class="text-xs text-theme-on-surface-variant leading-snug" max-lines="2">
                                        {{ $featuredSubtitle }}
                                    </native:text>
                                @endif
                            </native:column>
                        </native:row>

                        <native:row class="w-full items-center gap-2.5">
                            <native:button
                                ref="featured-play-btn"
                                variant="primary"
                                size="lg"
                                class="flex-1"
                                :ios-icon="Ios::PlayFill"
                                :android-icon="Android::PlayArrow"
                                @press="playFeatured"
                                :a11y-label="$featuredCtaLabel.' of '.$featured['title']"
                            >
                                {{ $featuredCtaLabel }}
                            </native:button>

                            <native:button
                                ref="featured-details-btn"
                                variant="secondary"
                                size="lg"
                                :ios-icon="Ios::InfoCircle"
                                :android-icon="Android::Info"
                                @press="openFeaturedDetails"
                                :a11y-label="'Details for '.$featured['title']"
                            >
                                Details
                            </native:button>
                        </native:row>

                        @if (count($spotlightItems) > 1)
                            <native:row class="w-full items-center gap-2 pt-1">
                                @foreach ($spotlightItems as $slideIdx => $slide)
                                    @php
                                        $isSlideActive = $slideIdx === $spotlightIndex;
                                    @endphp
                                    <native:pressable
                                        :native:key="'spotlight-slide-'.$slide['slug']"
                                        ref="spotlight-thumb-{{ $slideIdx }}"
                                        @press="selectSpotlight({{ $slideIdx }})"
                                        :a11y-label="'Show spotlight slide '.($slideIdx + 1)"
                                        class="flex-1 h-[44] rounded-lg overflow-hidden border {{ $isSlideActive ? 'border-theme-primary' : 'border-theme-outline-variant' }}"
                                    >
                                        <native:stack class="w-full h-full bg-theme-surface-variant">
                                            @if ($slide['poster'] !== '')
                                                <native:image
                                                    :src="$slide['poster']"
                                                    fit="cover"
                                                    class="w-full h-full {{ $isSlideActive ? '' : 'opacity-35' }}"
                                                    alt=""
                                                />
                                            @endif

                                            @if ($isSlideActive)
                                                <native:rect class="absolute bottom-0 left-0 w-full h-[3] bg-theme-primary" />
                                            @endif
                                        </native:stack>
                                    </native:pressable>
                                @endforeach
                            </native:row>
                        @endif
                    </native:column>
                </native:column>
            @endif

            {{-- Afterlight Shortcut Tiles Horizontal Row --}}
            <native:scroll-view horizontal :shows-indicators="false" class="w-full">
                <native:row class="items-center gap-2.5 px-4">
                    <native:pressable
                        ref="shortcut-surprise"
                        @press="surpriseMe"
                        a11y-label="Surprise me with a random drama"
                        class="min-h-[54] px-3.5 py-2.5 rounded-2xl bg-theme-surface border border-theme-outline-variant items-center justify-center"
                    >
                        <native:row class="items-center gap-2.5">
                            <native:column class="w-[34] h-[34] rounded-xl bg-theme-primary/15 items-center justify-center shrink-0">
                                <native:icon :ios="Ios::Sparkles" :android="Android::AutoAwesome" :size="17" class="text-theme-primary" />
                            </native:column>
                            <native:text class="text-[13] font-bold text-theme-on-surface" max-lines="1">
                                Surprise me
                            </native:text>
                        </native:row>
                    </native:pressable>

                    <native:pressable
                        ref="shortcut-revenge"
                        @press="selectCategory('revenge')"
                        a11y-label="Browse Revenge dramas"
                        class="min-h-[54] px-3.5 py-2.5 rounded-2xl border items-center justify-center {{ $category === 'revenge' ? 'bg-theme-surface-variant border-theme-primary' : 'bg-theme-surface border-theme-outline-variant' }}"
                    >
                        <native:row class="items-center gap-2.5">
                            <native:column class="w-[34] h-[34] rounded-xl bg-theme-primary/15 items-center justify-center shrink-0">
                                <native:icon :ios="Ios::FlameFill" :android="Android::LocalFireDepartment" :size="17" class="text-theme-primary" />
                            </native:column>
                            <native:text class="text-[13] font-bold text-theme-on-surface" max-lines="1">
                                Revenge
                            </native:text>
                        </native:row>
                    </native:pressable>

                    <native:pressable
                        ref="shortcut-romance"
                        @press="selectCategory('romance')"
                        a11y-label="Browse Romance dramas"
                        class="min-h-[54] px-3.5 py-2.5 rounded-2xl border items-center justify-center {{ $category === 'romance' ? 'bg-theme-surface-variant border-theme-primary' : 'bg-theme-surface border-theme-outline-variant' }}"
                    >
                        <native:row class="items-center gap-2.5">
                            <native:column class="w-[34] h-[34] rounded-xl bg-theme-primary/15 items-center justify-center shrink-0">
                                <native:icon :ios="Ios::HeartFill" :android="Android::Favorite" :size="17" class="text-theme-primary" />
                            </native:column>
                            <native:text class="text-[13] font-bold text-theme-on-surface" max-lines="1">
                                Romance
                            </native:text>
                        </native:row>
                    </native:pressable>

                    <native:pressable
                        ref="shortcut-billionaire"
                        @press="selectCategory('ceo-billionaire')"
                        a11y-label="Browse Billionaire dramas"
                        class="min-h-[54] px-3.5 py-2.5 rounded-2xl border items-center justify-center {{ $category === 'ceo-billionaire' ? 'bg-theme-surface-variant border-theme-primary' : 'bg-theme-surface border-theme-outline-variant' }}"
                    >
                        <native:row class="items-center gap-2.5">
                            <native:column class="w-[34] h-[34] rounded-xl bg-theme-primary/15 items-center justify-center shrink-0">
                                <native:icon :ios="Ios::CrownFill" :android="Android::Diamond" :size="17" class="text-theme-primary" />
                            </native:column>
                            <native:text class="text-[13] font-bold text-theme-on-surface" max-lines="1">
                                Billionaire
                            </native:text>
                        </native:row>
                    </native:pressable>

                    <native:pressable
                        ref="shortcut-hidden"
                        @press="selectCategory('hidden-identity')"
                        a11y-label="Browse Hidden Identity dramas"
                        class="min-h-[54] px-3.5 py-2.5 rounded-2xl border items-center justify-center {{ $category === 'hidden-identity' ? 'bg-theme-surface-variant border-theme-primary' : 'bg-theme-surface border-theme-outline-variant' }}"
                    >
                        <native:row class="items-center gap-2.5">
                            <native:column class="w-[34] h-[34] rounded-xl bg-theme-primary/15 items-center justify-center shrink-0">
                                <native:icon :ios="Ios::EyeSlashFill" :android="Android::VisibilityOff" :size="17" class="text-theme-primary" />
                            </native:column>
                            <native:text class="text-[13] font-bold text-theme-on-surface" max-lines="1">
                                Hidden Identity
                            </native:text>
                        </native:row>
                    </native:pressable>

                    <native:pressable
                        ref="shortcut-diary"
                        @press="openArchive"
                        a11y-label="Open My diary"
                        class="min-h-[54] px-3.5 py-2.5 rounded-2xl bg-theme-surface border border-theme-outline-variant items-center justify-center"
                    >
                        <native:row class="items-center gap-2.5">
                            <native:column class="w-[34] h-[34] rounded-xl bg-theme-primary/15 items-center justify-center shrink-0">
                                <native:icon :ios="Ios::BookClosedFill" :android="Android::AutoStories" :size="17" class="text-theme-primary" />
                            </native:column>
                            <native:text class="text-[13] font-bold text-theme-on-surface" max-lines="1">
                                My diary
                            </native:text>
                        </native:row>
                    </native:pressable>
                </native:row>
            </native:scroll-view>

            {{-- Up Next Horizontal Rail --}}
            @if ($continueCards !== [])
                <native:column class="w-full gap-3">
                    <native:row class="w-full px-4 items-center justify-between gap-2">
                        <native:row class="items-center gap-2">
                            <native:row class="items-center gap-0">
                                <native:text class="text-[22] font-bold text-theme-on-surface leading-tight">
                                    Up next
                                </native:text>
                                <native:text class="text-[22] font-bold text-theme-primary leading-tight">
                                    .
                                </native:text>
                            </native:row>

                            <native:text class="text-xs font-medium text-theme-on-surface-variant">
                                {{ count($continueCards) }} to watch
                            </native:text>
                        </native:row>

                        @if ($isSignedIn)
                            <native:pressable
                                ref="continue-archive-btn"
                                @press="openArchive"
                                a11y-label="Open diary"
                                class="min-w-[44] min-h-[44] px-2 items-center justify-center"
                            >
                                <native:row class="items-center gap-1">
                                    <native:text class="text-xs font-semibold text-theme-on-surface-variant">
                                        Open diary
                                    </native:text>
                                    <native:icon :ios="Ios::ChevronRight" :android="Android::ChevronRight" :size="13" class="text-theme-primary" />
                                </native:row>
                            </native:pressable>
                        @else
                            <native:text class="text-xs font-medium text-theme-muted">
                                Local
                            </native:text>
                        @endif
                    </native:row>

                    <native:scroll-view horizontal :shows-indicators="false" class="w-full">
                        <native:row class="items-start gap-3 px-4">
                            @foreach ($continueCards as $historyItem)
                                @php
                                    $historySlug = $historyItem['slug'];
                                    $historyEp = (int) $historyItem['episodeNumber'];
                                    $historyTotal = (int) $historyItem['episodesCount'];
                                    $historyTitle = $historyItem['title'] !== '' ? $historyItem['title'] : $historySlug;
                                    $historySubLine = $historyTotal > 0
                                        ? "Episode {$historyEp} of {$historyTotal} · {$historyItem['timeLabel']}"
                                        : "Episode {$historyEp} · {$historyItem['timeLabel']}";
                                @endphp
                                <native:column :native:key="'cw-'.$historySlug" class="w-[216] gap-2">
                                    <native:stack class="w-[216] h-[122] rounded-2xl overflow-hidden bg-theme-surface-variant border border-theme-outline-variant">
                                        <native:pressable
                                            ref="continue-card-{{ $historySlug }}"
                                            @press="resumeSeries({{ json_encode($historySlug) }}, {{ $historyEp }})"
                                            :a11y-label="'Resume '.$historyTitle.' Episode '.$historyEp"
                                            class="w-full h-full"
                                        >
                                            <native:stack class="w-full h-full">
                                                @if ($historyItem['poster'] !== '')
                                                    <native:image
                                                        :src="$historyItem['poster']"
                                                        fit="cover"
                                                        class="w-full h-full"
                                                        :alt="$historyTitle"
                                                    />
                                                @else
                                                    <native:column class="w-full h-full items-center justify-center bg-theme-surface">
                                                        <native:icon :ios="Ios::Film" :android="Android::Movie" :size="24" class="text-theme-muted" />
                                                    </native:column>
                                                @endif

                                                <native:rect class="absolute bottom-0 left-0 w-full h-[76] bg-gradient-to-t from-black/95 via-black/50 to-transparent" />

                                                <native:column class="absolute bottom-0 left-0 w-full px-3 pb-2.5 gap-2">
                                                    <native:row class="self-start items-center gap-1.5 px-2.5 py-1 rounded-full bg-black/80 border border-white/15">
                                                        <native:icon :ios="Ios::PlayFill" :android="Android::PlayArrow" :size="10" class="text-theme-primary" />
                                                        <native:text class="text-[11] font-bold text-white" max-lines="1">
                                                            {{ $historyItem['resumeSeconds'] > 0 ? $historyItem['timeLabel'] : 'Ep '.$historyEp }}
                                                        </native:text>
                                                    </native:row>

                                                    <native:progress-bar :value="$historyItem['progress']" class="w-full" />
                                                </native:column>
                                            </native:stack>
                                        </native:pressable>

                                        <native:pressable
                                            ref="remove-history-{{ $historySlug }}"
                                            :native:key="'cw-remove-'.$historySlug"
                                            @press="removeHistoryItem({{ json_encode($historySlug) }})"
                                            :a11y-label="$isSignedIn ? 'Move to archive' : 'Remove from history'"
                                            class="absolute top-0 right-0 w-[44] h-[44] p-2 items-end justify-start"
                                        >
                                            <native:column class="w-[28] h-[28] rounded-full bg-black/80 border border-white/15 items-center justify-center">
                                                @if ($isSignedIn)
                                                    <native:icon :ios="Ios::Archivebox" :android="Android::Inventory2" :size="13" class="text-white" />
                                                @else
                                                    <native:icon :ios="Ios::Xmark" :android="Android::Close" :size="13" class="text-white" />
                                                @endif
                                            </native:column>
                                        </native:pressable>
                                    </native:stack>

                                    <native:pressable
                                        @press="resumeSeries({{ json_encode($historySlug) }}, {{ $historyEp }})"
                                        :a11y-label="'Resume '.$historyTitle"
                                        class="w-full min-h-[44] justify-start"
                                    >
                                        <native:column class="w-full gap-0.5">
                                            <native:text class="text-[14] font-bold text-theme-on-surface leading-snug" max-lines="1">
                                                {{ $historyTitle }}
                                            </native:text>
                                            <native:text class="text-xs text-theme-on-surface-variant" max-lines="1">
                                                {{ $historySubLine }}
                                            </native:text>
                                        </native:column>
                                    </native:pressable>
                                </native:column>
                            @endforeach
                        </native:row>
                    </native:scroll-view>
                </native:column>
            @endif

            {{-- The Catalog Section Heading & Filter Chips --}}
            <native:column class="w-full gap-3">
                <native:row class="w-full px-4 items-center justify-between gap-2">
                    <native:row class="items-center gap-2 flex-1">
                        <native:row class="items-center gap-0">
                            <native:text class="text-[24] font-bold text-theme-on-surface leading-tight" max-lines="1">
                                {{ $catalogHeading }}
                            </native:text>
                            <native:text class="text-[24] font-bold text-theme-primary leading-tight">
                                .
                            </native:text>
                        </native:row>

                        @if ($items !== [])
                            <native:text class="text-xs font-medium text-theme-on-surface-variant" max-lines="1">
                                {{ count($items) }} {{ count($items) === 1 ? 'title' : 'titles' }}
                            </native:text>
                        @endif
                    </native:row>

                    <native:text class="text-xs font-semibold text-theme-muted" max-lines="1">
                        Page {{ $page }}
                    </native:text>
                </native:row>

                <native:scroll-view horizontal :shows-indicators="false" class="w-full">
                    <native:row class="items-center gap-2 px-4">
                        @foreach ($categories as $cat)
                            <native:chip
                                :native:key="'cat-'.($cat['id'] === '' ? 'all' : $cat['id'])"
                                :label="$cat['label']"
                                :selected="$category === $cat['id']"
                                @change="selectCategory({{ json_encode($cat['id']) }})"
                            />
                        @endforeach
                    </native:row>
                </native:scroll-view>
            </native:column>

            {{-- Catalog Content: Loading / Error / Empty / 2-Column Poster Grid --}}
            <native:column class="w-full px-4 gap-4">
                @if ($loading && $items === [])
                    <native:column class="w-full py-12 items-center justify-center gap-3">
                        <native:activity-indicator size="md" />
                        <native:text class="text-sm text-theme-on-surface-variant">
                            Loading {{ $activeCategoryLabel }}...
                        </native:text>
                    </native:column>
                @elseif ($errorMessage !== null && $items === [])
                    <native:column
                        ref="catalog-error-card"
                        class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-6 items-center gap-3.5"
                    >
                        <native:column class="w-[52] h-[52] rounded-2xl bg-theme-destructive/15 border border-theme-destructive/40 items-center justify-center">
                            <native:icon :ios="Ios::ExclamationmarkTriangle" :android="Android::ErrorOutline" :size="24" class="text-theme-destructive" />
                        </native:column>

                        <native:column class="w-full items-center gap-1.5">
                            <native:text class="text-base font-bold text-theme-on-surface text-center">
                                Connection error
                            </native:text>
                            <native:text class="text-sm text-theme-on-surface-variant text-center leading-snug">
                                {{ $errorMessage }}
                            </native:text>
                        </native:column>

                        <native:button
                            ref="catalog-retry-btn"
                            variant="primary"
                            size="lg"
                            class="min-w-[44] min-h-[44]"
                            :ios-icon="Ios::ArrowClockwise"
                            :android-icon="Android::Refresh"
                            @press="retryCatalog"
                            a11y-label="Retry loading dramas"
                        >
                            Retry
                        </native:button>
                    </native:column>
                @elseif ($items === [])
                    <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-6 items-center gap-3">
                        <native:column class="w-[52] h-[52] rounded-2xl bg-theme-primary/15 border border-theme-primary/40 items-center justify-center">
                            <native:icon :ios="Ios::Film" :android="Android::Movie" :size="24" class="text-theme-primary" />
                        </native:column>
                        <native:text class="text-base font-bold text-theme-on-surface text-center">
                            No more dramas on Page {{ $page }}
                        </native:text>
                        <native:text class="text-sm text-theme-on-surface-variant text-center">
                            You reached the end of {{ $activeCategoryLabel }}.
                        </native:text>
                        @if ($page > 1)
                            <native:button variant="secondary" size="lg" @press="previousPage">
                                Back to Page {{ $page - 1 }}
                            </native:button>
                        @else
                            <native:button variant="primary" size="lg" @press="retryCatalog">
                                Reload
                            </native:button>
                        @endif
                    </native:column>
                @else
                    <native:column class="w-full gap-4">
                        @foreach ($itemRows as $rowIndex => $rowItems)
                            <native:row :native:key="'catalog-row-'.$page.'-'.$rowIndex" class="w-full items-start gap-3">
                                @foreach ($rowItems as $series)
                                    <native:column :native:key="'catalog-col-'.$series['slug']" class="flex-1">
                                        <native:drama-poster-card
                                            :key="'drama-'.$series['slug']"
                                            :slug="$series['slug']"
                                            :title="$series['title']"
                                            :poster="$series['poster']"
                                            :episodes-count="$series['episodesCount']"
                                            :rating="$series['rating']"
                                            :language="$series['language']"
                                        />
                                    </native:column>
                                @endforeach

                                @if (count($rowItems) === 1)
                                    <native:spacer class="flex-1" />
                                @endif
                            </native:row>
                        @endforeach
                    </native:column>
                @endif

                {{-- Afterlight Pill Pager --}}
                @if ($items !== [] || $page > 1)
                    <native:row class="w-full pt-3 items-center justify-center gap-2.5">
                        <native:button
                            ref="page-prev-btn"
                            variant="secondary"
                            size="md"
                            class="min-w-[44] min-h-[44]"
                            :disabled="$page <= 1 || $loading"
                            :ios-icon="Ios::ChevronLeft"
                            :android-icon="Android::ChevronLeft"
                            @press="previousPage"
                            a11y-label="Previous page"
                        >
                            Prev
                        </native:button>

                        <native:row class="min-h-[44] px-4 rounded-xl bg-theme-primary items-center justify-center">
                            <native:text class="text-xs font-bold text-theme-on-primary" max-lines="1">
                                Page {{ $page }}
                            </native:text>
                        </native:row>

                        <native:button
                            ref="page-next-btn"
                            variant="secondary"
                            size="md"
                            class="min-w-[44] min-h-[44]"
                            :disabled="! $hasNextPage || $loading"
                            :ios-icon-trailing="Ios::ChevronRight"
                            :android-icon-trailing="Android::ChevronRight"
                            @press="nextPage"
                            a11y-label="Next page"
                        >
                            Next
                        </native:button>
                    </native:row>
                @endif
            </native:column>
        </native:column>
    </native:refreshable>

    @if ($otaHasPending && ! $otaNoticeDismissed)
        <native:row class="w-full px-4 py-2.5 bg-theme-surface border-t border-theme-outline-variant items-center gap-2">
            <native:row class="flex-1 items-center gap-2">
                <native:icon :ios="Ios::Sparkles" :android="Android::NewReleases" :size="18" class="text-theme-primary shrink-0" />
                <native:text class="text-sm font-bold text-theme-on-surface flex-1" max-lines="1">
                    {{ $otaUpdateLabel }}
                </native:text>
            </native:row>

            <native:button
                ref="ota-notice-later"
                variant="secondary"
                size="sm"
                @press="dismissOtaNotice"
                a11y-label="Dismiss update notice"
            >
                Later
            </native:button>

            <native:button
                ref="ota-notice-restart"
                variant="primary"
                size="sm"
                @press="restartForUpdate"
                a11y-label="Restart app to apply update"
            >
                Restart
            </native:button>
        </native:row>
    @endif
</native:column>
