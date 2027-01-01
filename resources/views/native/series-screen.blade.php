@use('App\Icons\Android')
@use('App\Icons\Ios')

<native:top-bar title="Series" :show-navigation-icon="true">
    @if ($series !== null)
        <native:top-bar-action
            id="share-series"
            label="Share"
            :ios="Ios::SquareAndArrowUp"
            :android="Android::Share"
            @press="shareSeries"
        />
    @endif
</native:top-bar>

<native:column class="w-full h-full bg-theme-background">
    @if ($series === null)
        <native:column class="w-full flex-1 items-center justify-center px-5">
            <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-6 items-center gap-4">
                <native:column class="w-[56] h-[56] rounded-2xl bg-theme-destructive/15 border border-theme-destructive/40 items-center justify-center">
                    <native:icon :ios="Ios::ExclamationmarkTriangle" :android="Android::Warning" :size="24" class="text-theme-destructive" />
                </native:column>

                <native:column class="w-full items-center gap-1.5">
                    <native:text class="text-lg font-bold text-theme-on-surface text-center">
                        Unable to load series
                    </native:text>
                    <native:text class="text-sm text-theme-on-surface-variant text-center leading-snug">
                        {{ $errorMessage !== '' ? $errorMessage : 'This series could not be loaded right now.' }}
                    </native:text>
                </native:column>

                <native:column class="w-full gap-2.5 pt-1">
                    <native:button
                        variant="primary"
                        size="md"
                        class="w-full"
                        :ios-icon="Ios::ArrowClockwise"
                        :android-icon="Android::Refresh"
                        @press="retry"
                        ref="retry-series"
                    >
                        Try again
                    </native:button>
                    <native:button variant="secondary" size="md" class="w-full" @navigate.back>
                        Go back
                    </native:button>
                </native:column>
            </native:column>
        </native:column>
    @else
        <native:scroll-view class="w-full flex-1">
            <native:column class="w-full pt-4 pb-8 gap-5">
                <native:column class="w-full px-4">
                    <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-4 gap-4">
                        <native:row class="w-full gap-3.5 items-start">
                            <native:column class="w-[104] h-[156] rounded-xl overflow-hidden shrink-0 bg-theme-surface-variant border border-theme-outline items-center justify-center">
                                @if ($poster !== '')
                                    <native:image :src="$poster" fit="cover" class="w-full h-full" :alt="$title" />
                                @else
                                    <native:icon :ios="Ios::Film" :android="Android::Movie" :size="28" class="text-theme-muted" />
                                @endif
                            </native:column>

                            <native:column class="flex-1 gap-2">
                                <native:row class="w-full flex-wrap items-center gap-1.5">
                                    <native:row class="px-2.5 py-0.5 rounded-full bg-theme-primary/15 border border-theme-primary/40">
                                        <native:text class="text-[10] font-bold uppercase tracking-wider text-theme-primary">
                                            SERIES
                                        </native:text>
                                    </native:row>

                                    @if ($formattedRating !== null)
                                        <native:row class="px-2 py-0.5 rounded-full bg-theme-surface-variant border border-theme-outline-variant items-center gap-1">
                                            <native:icon :ios="Ios::StarFill" :android="Android::Star" :size="10" color="#FFBF47" />
                                            <native:text class="text-[11] font-bold text-theme-primary">
                                                {{ $formattedRating }}
                                            </native:text>
                                        </native:row>
                                    @endif
                                </native:row>

                                <native:text class="text-[19] font-bold text-theme-on-surface leading-tight">
                                    {{ $title }}
                                </native:text>

                                <native:row class="w-full flex-wrap items-center gap-1.5">
                                    <native:text class="text-xs font-semibold text-theme-on-surface-variant">
                                        {{ $totalEpisodes }} eps
                                    </native:text>

                                    @if ($language !== '')
                                        <native:text class="text-xs text-theme-muted">·</native:text>
                                        <native:text class="text-xs font-semibold text-theme-on-surface-variant">
                                            {{ $language }}
                                        </native:text>
                                    @endif

                                    @if ($source !== '')
                                        <native:text class="text-xs text-theme-muted">·</native:text>
                                        <native:text class="text-xs font-medium text-theme-muted">
                                            {{ $source }}
                                        </native:text>
                                    @endif
                                </native:row>
                            </native:column>
                        </native:row>

                        @if ($genres !== [])
                            <native:row class="w-full flex-wrap items-center gap-1.5">
                                @foreach ($genres as $genre)
                                    <native:column :native:key="'genre-'.$genre" class="px-3 py-1 rounded-full bg-theme-surface-variant border border-theme-outline-variant">
                                        <native:text class="text-xs font-semibold text-theme-on-surface-variant" max-lines="1">
                                            {{ $genre }}
                                        </native:text>
                                    </native:column>
                                @endforeach
                            </native:row>
                        @endif

                        @if ($synopsis !== '')
                            @php
                                $canExpandSynopsis = mb_strlen($synopsis) > 120;
                            @endphp
                            <native:column class="w-full gap-1">
                                @if ($synopsisExpanded || ! $canExpandSynopsis)
                                    <native:text class="text-sm text-theme-on-surface-variant leading-relaxed">
                                        {{ $synopsis }}
                                    </native:text>
                                @else
                                    <native:text max-lines="3" class="text-sm text-theme-on-surface-variant leading-relaxed">
                                        {{ $synopsis }}
                                    </native:text>
                                @endif

                                @if ($canExpandSynopsis)
                                    <native:pressable
                                        @press="toggleSynopsis"
                                        ref="toggle-synopsis"
                                        a11y-label="{{ $synopsisExpanded ? 'Show less synopsis' : 'Show more synopsis' }}"
                                        class="-my-1.5 min-h-[44] justify-center self-start"
                                    >
                                        <native:row class="items-center gap-1">
                                            <native:text class="text-xs font-bold text-theme-primary">
                                                {{ $synopsisExpanded ? 'Show less' : 'Show more' }}
                                            </native:text>
                                            <native:icon
                                                :ios="$synopsisExpanded ? Ios::ChevronUp : Ios::ChevronDown"
                                                :android="$synopsisExpanded ? Android::ExpandLess : Android::ExpandMore"
                                                :size="14"
                                                class="text-theme-primary"
                                            />
                                        </native:row>
                                    </native:pressable>
                                @endif
                            </native:column>
                        @endif

                        <native:column class="w-full bg-theme-background border border-theme-outline-variant rounded-xl p-3 gap-2">
                            <native:row class="w-full items-center justify-between">
                                <native:text class="text-xs font-medium text-theme-on-surface-variant">
                                    {{ $watchedCount }} of {{ $totalEpisodes }} watched
                                </native:text>
                                <native:text class="text-xs font-bold {{ $watchedPercent >= 100 ? 'text-theme-success' : 'text-theme-primary' }}">
                                    {{ $watchedPercent }}%
                                </native:text>
                            </native:row>
                            <native:progress-bar :value="$watchedFraction" class="w-full" />
                        </native:column>

                        <native:button
                            variant="primary"
                            size="lg"
                            class="w-full"
                            :ios-icon="Ios::PlayFill"
                            :android-icon="Android::PlayArrow"
                            @press="playPrimary"
                            ref="primary-cta"
                        >
                            {{ $primaryCtaLabel }}
                        </native:button>
                    </native:column>
                </native:column>

                <native:column class="w-full gap-3">
                    <native:row class="w-full px-4 items-center justify-between">
                        <native:row class="items-center gap-2">
                            <native:row class="items-center gap-0">
                                <native:text class="text-[22] font-bold text-theme-on-surface leading-tight">
                                    Episodes
                                </native:text>
                                <native:text class="text-[22] font-bold text-theme-primary leading-tight">
                                    .
                                </native:text>
                            </native:row>
                            <native:text class="text-xs font-medium text-theme-muted">
                                {{ $totalEpisodes }}
                            </native:text>
                        </native:row>

                        @if ($currentEpisode !== null)
                            <native:row class="px-2.5 py-1 rounded-full bg-theme-primary/15 border border-theme-primary/40">
                                <native:text class="text-xs font-bold text-theme-primary">
                                    EP {{ $currentEpisode }}
                                </native:text>
                            </native:row>
                        @endif
                    </native:row>

                    @if ($totalEpisodes > 100)
                        <native:scroll-view horizontal :shows-indicators="false" class="w-full">
                            <native:row class="items-center gap-2 px-4 py-1">
                                @foreach ($ranges as $range)
                                    @php
                                        $isActiveRange = $range['index'] === $activeRangeIndex;
                                    @endphp
                                    <native:pressable
                                        :native:key="'range-'.$range['index']"
                                        @press="selectRange({{ $range['index'] }})"
                                        ref="range-{{ $range['index'] }}"
                                        a11y-label="Episodes {{ $range['label'] }}"
                                        class="min-h-[44] px-4 py-2 rounded-full border items-center justify-center {{ $isActiveRange ? 'bg-theme-primary border-theme-primary' : 'bg-theme-surface border-theme-outline-variant' }}"
                                    >
                                        <native:text class="text-xs font-bold {{ $isActiveRange ? 'text-theme-on-primary' : 'text-theme-on-surface-variant' }}" max-lines="1">
                                            {{ $range['label'] }}
                                        </native:text>
                                    </native:pressable>
                                @endforeach
                            </native:row>
                        </native:scroll-view>
                    @endif

                    <native:row class="w-full px-4 items-center gap-4">
                        <native:row class="items-center gap-1.5">
                            <native:rect class="w-[14] h-[3] rounded-full bg-theme-primary" />
                            <native:text class="text-xs text-theme-muted">
                                Playing
                            </native:text>
                        </native:row>
                        <native:row class="items-center gap-1.5">
                            <native:rect class="w-[6] h-[6] rounded-full bg-theme-success" />
                            <native:text class="text-xs text-theme-muted">
                                Watched
                            </native:text>
                        </native:row>
                    </native:row>

                    <native:column class="w-full px-4">
                        @if ($episodeRows === [])
                            <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-5 items-center">
                                <native:text class="text-sm text-theme-on-surface-variant">
                                    No episodes available yet.
                                </native:text>
                            </native:column>
                        @else
                            <native:column class="w-full gap-2">
                                @foreach ($episodeRows as $rowIndex => $episodeRow)
                                    <native:row :native:key="'ep-row-'.$activeRangeIndex.'-'.$rowIndex" class="w-full gap-2">
                                        @foreach ($episodeRow as $epNum)
                                            @php
                                                $isCurrent = $currentEpisode !== null && $epNum === $currentEpisode;
                                                $isWatched = ! $isCurrent && isset($watchedLookup[$epNum]);
                                            @endphp

                                            @if ($isCurrent)
                                                <native:pressable
                                                    :native:key="'ep-'.$epNum"
                                                    ref="episode-{{ $epNum }}"
                                                    @press="openEpisode({{ $epNum }})"
                                                    a11y-label="Episode {{ $epNum }}, playing"
                                                    class="flex-1 h-[46] rounded-xl bg-theme-primary/15 border border-theme-primary items-center justify-center gap-1"
                                                >
                                                    <native:text class="text-xs font-bold text-theme-primary" max-lines="1">
                                                        {{ $epNum }}
                                                    </native:text>
                                                    <native:rect class="w-[14] h-[3] rounded-full bg-theme-primary" />
                                                </native:pressable>
                                            @elseif ($isWatched)
                                                <native:pressable
                                                    :native:key="'ep-'.$epNum"
                                                    ref="episode-{{ $epNum }}"
                                                    @press="openEpisode({{ $epNum }})"
                                                    a11y-label="Episode {{ $epNum }}, watched"
                                                    class="flex-1 h-[46] rounded-xl bg-theme-surface border border-theme-outline-variant items-center justify-center gap-1"
                                                >
                                                    <native:text class="text-xs font-semibold text-theme-on-surface-variant" max-lines="1">
                                                        {{ $epNum }}
                                                    </native:text>
                                                    <native:rect class="w-[5] h-[5] rounded-full bg-theme-success" />
                                                </native:pressable>
                                            @else
                                                <native:pressable
                                                    :native:key="'ep-'.$epNum"
                                                    ref="episode-{{ $epNum }}"
                                                    @press="openEpisode({{ $epNum }})"
                                                    a11y-label="Episode {{ $epNum }}"
                                                    class="flex-1 h-[46] rounded-xl bg-theme-surface-variant border border-theme-outline-variant items-center justify-center gap-1"
                                                >
                                                    <native:text class="text-xs font-bold text-theme-on-surface" max-lines="1">
                                                        {{ $epNum }}
                                                    </native:text>
                                                    <native:rect class="w-[5] h-[5] bg-transparent" />
                                                </native:pressable>
                                            @endif
                                        @endforeach

                                        @for ($pad = count($episodeRow); $pad < 6; $pad++)
                                            <native:spacer :native:key="'ep-pad-'.$activeRangeIndex.'-'.$rowIndex.'-'.$pad" class="flex-1" />
                                        @endfor
                                    </native:row>
                                @endforeach
                            </native:column>
                        @endif
                    </native:column>
                </native:column>
            </native:column>
        </native:scroll-view>
    @endif
</native:column>

<native:bottom-sheet
    :visible="$showDiscordSheet"
    title="Join us on Discord"
    detents="fit"
    @dismiss="dismissDiscordLater"
>
    <native:column class="w-full px-5 pt-2 pb-2 gap-4 items-center">
        <native:column class="w-[56] h-[56] rounded-2xl bg-indigo-500/15 border border-indigo-500/40 items-center justify-center">
            <native:icon :ios="Ios::BubbleLeftAndBubbleRightFill" :android="Android::Forum" :size="24" class="text-indigo-300" />
        </native:column>

        <native:text class="text-sm text-theme-on-surface-variant text-center leading-relaxed">
            Get news about new features, report bugs and tell us what to build next for all the nanika.moe apps.
        </native:text>

        <native:column class="w-full gap-2.5 pt-1">
            <native:button
                variant="primary"
                size="lg"
                class="w-full"
                @press="joinDiscord"
                ref="discord-join"
            >
                Join Discord
            </native:button>
            <native:button
                variant="secondary"
                size="lg"
                class="w-full"
                @press="dismissDiscordLater"
                ref="discord-later"
            >
                Maybe later
            </native:button>
        </native:column>
    </native:column>
</native:bottom-sheet>
