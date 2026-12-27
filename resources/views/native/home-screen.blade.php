@use('App\Icons\Android')
@use('App\Icons\Ios')

<native:column class="w-full h-full bg-theme-background">
    {{-- Flux Studio Brand Header --}}
    <native:row class="w-full items-center justify-between gap-2 px-4 py-1.5 bg-theme-background border-b border-theme-outline-variant">
        <native:row class="items-center gap-2.5 flex-1">
            <native:column class="w-[30] h-[30] rounded-lg bg-theme-card border border-theme-outline items-center justify-center shrink-0">
                <native:icon :ios="Ios::PlayFill" :android="Android::PlayArrow" :size="15" class="text-theme-primary" />
            </native:column>

            <native:column class="gap-0">
                <native:text class="text-[15] font-bold text-theme-on-surface leading-tight" max-lines="1">
                    Reelflux-N
                </native:text>
                <native:text class="text-[9] font-mono font-semibold uppercase tracking-widest text-theme-muted" max-lines="1">
                    Studio
                </native:text>
            </native:column>
        </native:row>

        <native:row class="items-center gap-1 shrink-0">
            <native:pressable
                ref="header-sync-pill"
                @press="openAccount"
                :a11y-label="$isSignedIn ? 'Account synced. Open account settings.' : 'On-device only. Open account to sign in.'"
                class="min-h-[44] items-center justify-center"
            >
                <native:row class="h-[30] px-2.5 rounded-full border items-center gap-1.5 {{ $isSignedIn ? 'bg-theme-success/10 border-theme-success/35' : 'bg-theme-card border-theme-outline' }}">
                    <native:rect class="w-[7] h-[7] rounded-full {{ $isSignedIn ? 'bg-theme-success' : 'bg-theme-muted' }}" />
                    <native:text class="text-[11] font-mono font-medium {{ $isSignedIn ? 'text-green-200' : 'text-theme-on-surface-variant' }}" max-lines="1">
                        {{ $isSignedIn ? 'Synced' : 'On-device' }}
                    </native:text>
                    @if ($isSignedIn)
                        <native:column class="w-[18] h-[18] rounded-full bg-theme-primary items-center justify-center">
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
        <native:column class="w-full pt-3.5 pb-12 gap-4">
            {{-- Continue Watching Horizontal Rail --}}
            @if ($continueCards !== [])
                <native:column class="w-full gap-2.5">
                    <native:row class="w-full px-4 items-center justify-between gap-2">
                        <native:row class="items-center gap-2">
                            <native:rect class="w-[24] h-[2] bg-theme-primary rounded-sm" />
                            <native:text class="text-[11] font-mono font-semibold uppercase tracking-widest text-theme-on-surface">
                                Continue Watching
                            </native:text>
                            <native:badge :count="count($continueCards)" variant="primary" />
                        </native:row>

                        @if ($isSignedIn)
                            <native:pressable
                                ref="continue-archive-btn"
                                @press="openArchive"
                                a11y-label="Open Archive"
                                class="min-w-[44] min-h-[44] px-3 items-center justify-center"
                            >
                                <native:row class="items-center gap-1">
                                    <native:text class="text-[11] font-mono font-semibold uppercase tracking-wider text-theme-primary">
                                        Archive
                                    </native:text>
                                    <native:icon :ios="Ios::ChevronRight" :android="Android::ChevronRight" :size="13" class="text-theme-primary" />
                                </native:row>
                            </native:pressable>
                        @else
                            <native:text class="text-[11] font-mono text-theme-muted">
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
                                    $historyEpLine = $historyTotal > 0
                                        ? "EP {$historyEp} / {$historyTotal} · {$historyItem['timeLabel']}"
                                        : "EP {$historyEp} · {$historyItem['timeLabel']}";
                                @endphp
                                <native:column :native:key="'cw-'.$historySlug" class="w-[124] gap-1.5">
                                    <native:stack class="w-[124] h-[186] rounded-xl overflow-hidden bg-theme-surface-variant border border-theme-outline-variant">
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

                                                <native:rect class="absolute top-0 left-0 w-full h-[44] bg-gradient-to-b from-black/55 to-transparent" />
                                                <native:rect class="absolute bottom-0 left-0 w-full h-[76] bg-gradient-to-t from-black/95 via-black/50 to-transparent" />

                                                <native:column class="absolute bottom-0 left-0 w-full px-2 pb-2 gap-1.5">
                                                    <native:row class="self-start items-center gap-1 px-1.5 py-0.5 rounded bg-theme-background/85 border border-theme-outline">
                                                        <native:text class="text-[10] font-mono font-semibold text-theme-primary" max-lines="1">
                                                            EP {{ $historyEp }}
                                                        </native:text>
                                                        @if ($historyTotal > 0)
                                                            <native:text class="text-[10] font-mono text-theme-on-surface" max-lines="1">
                                                                / {{ $historyTotal }}
                                                            </native:text>
                                                        @endif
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
                                            class="absolute top-0 right-0 w-[44] h-[44] p-1.5 items-end justify-start"
                                        >
                                            <native:column class="w-[26] h-[26] rounded-full bg-black/75 border border-white/15 items-center justify-center">
                                                @if ($isSignedIn)
                                                    <native:icon :ios="Ios::Archivebox" :android="Android::Inventory2" :size="12" class="text-theme-on-surface" />
                                                @else
                                                    <native:icon :ios="Ios::Xmark" :android="Android::Close" :size="12" class="text-theme-on-surface" />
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
                                            <native:text class="text-[12] font-semibold text-theme-on-surface leading-snug" max-lines="2">
                                                {{ $historyTitle }}
                                            </native:text>
                                            <native:text class="text-[10] font-mono text-theme-muted" max-lines="1">
                                                {{ $historyEpLine }}
                                            </native:text>
                                        </native:column>
                                    </native:pressable>
                                </native:column>
                            @endforeach
                        </native:row>
                    </native:scroll-view>
                </native:column>
            @endif

            {{-- Featured Drama Hero Card --}}
            @if ($featured !== null)
                <native:column class="w-full px-4 gap-2.5">
                    <native:row class="w-full items-center justify-between gap-2">
                        <native:row class="items-center gap-2">
                            <native:rect class="w-[24] h-[2] bg-theme-primary rounded-sm" />
                            <native:text class="text-[11] font-mono font-semibold uppercase tracking-widest text-theme-on-surface">
                                Featured Drama
                            </native:text>
                        </native:row>
                        <native:text class="text-[11] font-mono text-theme-muted">
                            Latest
                        </native:text>
                    </native:row>

                    <native:column
                        ref="featured-hero-card"
                        class="w-full bg-theme-card border border-theme-outline-variant rounded-2xl p-3 gap-3"
                    >
                        <native:row class="w-full items-start gap-3">
                            <native:pressable
                                @press="openFeaturedDetails"
                                :a11y-label="'View details for '.$featured['title']"
                                class="w-[96] shrink-0"
                            >
                                <native:column class="w-[96] h-[144] rounded-xl overflow-hidden bg-theme-surface-variant border border-theme-outline">
                                    @if ($featured['poster'] !== '')
                                        <native:image
                                            :src="$featured['poster']"
                                            fit="cover"
                                            class="w-full h-full"
                                            :alt="$featured['title']"
                                        />
                                    @else
                                        <native:column class="w-full h-full items-center justify-center bg-theme-surface">
                                            <native:icon :ios="Ios::Film" :android="Android::Movie" :size="26" class="text-theme-muted" />
                                        </native:column>
                                    @endif
                                </native:column>
                            </native:pressable>

                            <native:column class="flex-1 gap-1.5">
                                <native:row class="w-full flex-wrap items-center gap-1">
                                    <native:row class="px-1.5 py-0.5 rounded bg-theme-primary/15 border border-theme-primary/40">
                                        <native:text class="text-[10] font-mono font-semibold uppercase text-theme-primary" max-lines="1">
                                            SERIES
                                        </native:text>
                                    </native:row>

                                    @if ($featured['episodesCount'] > 0)
                                        <native:row class="px-1.5 py-0.5 rounded bg-theme-surface-variant border border-theme-outline">
                                            <native:text class="text-[10] font-mono font-medium text-theme-on-surface-variant" max-lines="1">
                                                {{ $featured['episodesCount'] }} eps
                                            </native:text>
                                        </native:row>
                                    @endif

                                    @if ($featuredRating !== null)
                                        <native:row class="items-center gap-1 px-1.5 py-0.5 rounded bg-amber-400/10 border border-amber-400/30">
                                            <native:icon :ios="Ios::StarFill" :android="Android::Star" :size="10" color="#FBBF24" />
                                            <native:text class="text-[10] font-mono font-semibold text-amber-400" max-lines="1">
                                                {{ $featuredRating }}
                                            </native:text>
                                        </native:row>
                                    @endif

                                    @if ($featuredLanguage !== null)
                                        <native:row class="px-1.5 py-0.5 rounded bg-theme-surface-variant border border-theme-outline">
                                            <native:text class="text-[10] font-mono font-medium text-theme-on-surface-variant" max-lines="1">
                                                {{ $featuredLanguage }}
                                            </native:text>
                                        </native:row>
                                    @endif
                                </native:row>

                                <native:text class="text-base font-bold text-theme-on-surface leading-tight" max-lines="2">
                                    {{ $featured['title'] }}
                                </native:text>

                                @if ($featuredSynopsis !== '')
                                    <native:text ref="featured-synopsis" class="text-xs text-theme-on-surface-variant leading-snug" max-lines="2">
                                        {{ $featuredSynopsis }}
                                    </native:text>
                                    @if ($featuredGenresLine !== '')
                                        <native:text class="text-[10] font-mono text-theme-muted" max-lines="1">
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

                        <native:row class="w-full items-center gap-2">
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
                    </native:column>
                </native:column>
            @endif

            {{-- 13 Category Filter Pills --}}
            <native:column class="w-full gap-2.5">
                <native:column class="w-full px-4">
                    <native:divider class="bg-theme-outline-variant" />
                </native:column>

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

            {{-- Catalog Section Header --}}
            <native:row class="w-full px-4 items-center justify-between gap-2">
                <native:row class="items-center gap-2 flex-1">
                    <native:rect class="w-[24] h-[2] bg-theme-primary rounded-sm" />
                    <native:text class="text-[11] font-mono font-semibold uppercase tracking-widest text-theme-on-surface" max-lines="1">
                        {{ $activeCategoryLabel }}
                    </native:text>
                    @if ($items !== [])
                        <native:text class="text-[11] font-mono text-theme-muted">
                            {{ count($items) }}
                        </native:text>
                    @endif
                </native:row>

                <native:text class="text-[11] font-mono text-theme-muted">
                    Page {{ $page }}
                </native:text>
            </native:row>

            {{-- Catalog Content: Loading / Error / Empty / 2-Column Grid --}}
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
                    class="w-full bg-theme-surface border border-theme-outline rounded-2xl p-5 items-center gap-3.5"
                >
                    <native:column class="w-[48] h-[48] rounded-xl bg-theme-primary/15 border border-theme-primary/40 items-center justify-center">
                        <native:icon :ios="Ios::ExclamationmarkTriangle" :android="Android::ErrorOutline" :size="22" class="text-theme-primary" />
                    </native:column>

                    <native:column class="w-full items-center gap-1">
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
                <native:column class="w-full bg-theme-surface border border-theme-outline rounded-2xl p-5 items-center gap-3">
                    <native:icon :ios="Ios::Film" :android="Android::Movie" :size="24" class="text-theme-muted" />
                    <native:text class="text-base font-semibold text-theme-on-surface text-center">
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

            {{-- Pagination Footer Bar --}}
            @if ($items !== [] || $page > 1)
                <native:column class="w-full pt-2 gap-3">
                    <native:divider class="bg-theme-outline-variant" />

                    <native:row class="w-full items-center justify-between gap-2">
                        <native:button
                            ref="page-prev-btn"
                            variant="secondary"
                            size="lg"
                            class="min-w-[44] min-h-[44]"
                            :disabled="$page <= 1 || $loading"
                            :ios-icon="Ios::ChevronLeft"
                            :android-icon="Android::ChevronLeft"
                            @press="previousPage"
                            a11y-label="Previous page"
                        >
                            Previous
                        </native:button>

                        <native:text class="text-xs font-mono font-medium text-theme-on-surface-variant">
                            Page {{ $page }}
                        </native:text>

                        <native:button
                            ref="page-next-btn"
                            variant="secondary"
                            size="lg"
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
                </native:column>
            @endif
            </native:column>
        </native:column>
    </native:refreshable>
</native:column>
