@use('App\Icons\Android')
@use('App\Icons\Ios')

@if ($signedIn && $allCount > 0)
    <native:top-bar title="Diary" :subtitle="$allCount.' '.($allCount === 1 ? 'show' : 'shows')" />
@else
    <native:top-bar title="Diary" />
@endif

<native:scroll-view class="w-full flex-1 bg-theme-background">
    <native:column class="w-full px-4 pt-4 pb-12 gap-4">
        {{-- Afterlight Diary Heading --}}
        <native:row class="w-full items-center justify-between gap-2">
            <native:row class="items-center gap-2">
                <native:row class="items-center gap-0">
                    <native:text class="text-[28] font-bold text-theme-on-surface leading-tight">
                        Diary
                    </native:text>
                    <native:text class="text-[28] font-bold text-theme-primary leading-tight">
                        .
                    </native:text>
                </native:row>

                @if ($signedIn && $allCount > 0)
                    <native:text class="text-xs font-medium text-theme-on-surface-variant">
                        {{ $allCount }} {{ $allCount === 1 ? 'show' : 'shows' }}
                    </native:text>
                @endif
            </native:row>

            @if ($signedIn)
                <native:row class="px-2.5 py-1 rounded-full bg-theme-success/10 border border-theme-success/40 items-center gap-1.5">
                    <native:rect class="w-[6] h-[6] rounded-full bg-theme-success" />
                    <native:text class="text-[11] font-semibold text-theme-success">
                        Synced
                    </native:text>
                </native:row>
            @endif
        </native:row>

        {{-- All / Archived Filter Pills --}}
        @if ($signedIn && $allCount > 0)
            <native:row class="w-full items-center gap-2">
                <native:pressable
                    ref="diary-filter-all"
                    @press="setFilter('all')"
                    a11y-label="Show all diary entries"
                    class="min-h-[44] px-4 rounded-full border items-center justify-center {{ $filter === 'all' ? 'bg-theme-primary border-theme-primary' : 'bg-theme-surface border-theme-outline-variant' }}"
                >
                    <native:row class="items-center gap-1.5">
                        <native:text class="text-[13] font-bold {{ $filter === 'all' ? 'text-theme-on-primary' : 'text-theme-on-surface' }}">
                            All
                        </native:text>
                        <native:text class="text-[12] font-semibold {{ $filter === 'all' ? 'text-theme-on-primary' : 'text-theme-muted' }}">
                            {{ $allCount }}
                        </native:text>
                    </native:row>
                </native:pressable>

                <native:pressable
                    ref="diary-filter-archived"
                    @press="setFilter('archived')"
                    a11y-label="Show archived diary entries"
                    class="min-h-[44] px-4 rounded-full border items-center justify-center {{ $filter === 'archived' ? 'bg-theme-primary border-theme-primary' : 'bg-theme-surface border-theme-outline-variant' }}"
                >
                    <native:row class="items-center gap-1.5">
                        <native:text class="text-[13] font-bold {{ $filter === 'archived' ? 'text-theme-on-primary' : 'text-theme-on-surface' }}">
                            Archived
                        </native:text>
                        <native:text class="text-[12] font-semibold {{ $filter === 'archived' ? 'text-theme-on-primary' : 'text-theme-muted' }}">
                            {{ $archivedCount }}
                        </native:text>
                    </native:row>
                </native:pressable>
            </native:row>
        @endif

        @if (! $signedIn)
            {{-- Afterlight Signed-Out State Card --}}
            <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-6 items-center gap-4">
                <native:column class="w-[56] h-[56] rounded-2xl bg-theme-primary/15 border border-theme-primary/40 items-center justify-center">
                    <native:icon :ios="Ios::BookClosedFill" :android="Android::AutoStories" :size="26" class="text-theme-primary" />
                </native:column>

                <native:column class="w-full items-center gap-2">
                    <native:text class="text-lg font-bold text-theme-on-surface text-center">
                        Sign in to see your diary
                    </native:text>
                    <native:text class="text-sm text-theme-on-surface-variant text-center leading-snug">
                        Dramas you watch or remove from Up next are kept here and synced across devices.
                    </native:text>
                </native:column>

                <native:column class="w-full gap-2.5 pt-1">
                    <native:pressable
                        @press="signInWithGoogle"
                        a11y-label="Continue with Google"
                        class="w-full min-h-[48] px-4 rounded-full bg-white items-center justify-center"
                    >
                        <native:row class="items-center justify-center gap-2.5">
                            <native:image src="img/google-g.png" fit="contain" class="w-[18] h-[18]" alt="" />
                            <native:text class="text-sm font-bold text-black">
                                Continue with Google
                            </native:text>
                        </native:row>
                    </native:pressable>

                    <native:button
                        variant="secondary"
                        size="lg"
                        class="w-full"
                        @press="goHome"
                        a11y-label="Browse dramas"
                    >
                        Browse dramas
                    </native:button>
                </native:column>
            </native:column>
        @elseif ($visibleEntries === [])
            <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-6 items-center gap-4">
                <native:column class="w-[56] h-[56] rounded-2xl bg-theme-primary/15 border border-theme-primary/40 items-center justify-center">
                    <native:icon :ios="Ios::Archivebox" :android="Android::Inventory2" :size="24" class="text-theme-primary" />
                </native:column>

                <native:column class="w-full items-center gap-2">
                    <native:text class="text-lg font-bold text-theme-on-surface text-center">
                        {{ $filter === 'archived' ? 'Nothing in your archive yet' : 'Your diary is empty' }}
                    </native:text>
                    <native:text class="text-sm text-theme-on-surface-variant text-center leading-snug">
                        {{ $filter === 'archived' ? 'Series you remove from Up next show up here.' : 'Episodes you watch or archive will appear here by date.' }}
                    </native:text>
                </native:column>

                <native:button variant="primary" size="lg" class="w-full" @press="goHome" a11y-label="Back to Home">
                    Back to Home
                </native:button>
            </native:column>
        @else
            <native:column class="w-full gap-3">
                @foreach ($visibleEntries as $entry)
                    @php
                        $slug = $entry['slug'];
                        $episodeNumber = $entry['episodeNumber'];
                        $episodesCount = $entry['episodesCount'];
                        $completed = $entry['completed'];
                        $archived = $entry['archived'];
                        $dateParts = $entry['dateParts'];

                        if ($completed && $episodesCount > 0) {
                            $episodeLabel = $episodesCount === 1 ? 'Watched' : "All {$episodesCount} episodes";
                        } else {
                            $episodeLabel = $episodesCount > 0
                                ? "Episode {$episodeNumber} of {$episodesCount}"
                                : "Episode {$episodeNumber}";
                        }

                        if ($entry['resumeSeconds'] > 0 && ! $completed) {
                            $episodeLabel .= ' · '.$this->formatDuration($entry['resumeSeconds']);
                        }
                    @endphp

                    <native:column
                        :native:key="($archived ? 'a-' : 'h-').$slug"
                        class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-3.5 gap-3"
                    >
                        <native:pressable
                            @press="watchEntry({{ json_encode($slug) }}, {{ $episodeNumber }}, {{ $archived ? 'true' : 'false' }})"
                            :a11y-label="$entry['actionLabel'].' '.$entry['title'].', episode '.$episodeNumber"
                            class="w-full"
                        >
                            <native:row class="w-full items-center gap-3">
                                {{-- Calendar Date Badge --}}
                                <native:column class="w-[42] items-center justify-center gap-0 shrink-0">
                                    <native:text class="text-[11] font-bold uppercase text-theme-primary" max-lines="1">
                                        {{ $dateParts['month'] }}
                                    </native:text>
                                    <native:text class="text-[22] font-bold text-theme-on-surface leading-tight" max-lines="1">
                                        {{ $dateParts['day'] }}
                                    </native:text>
                                    @if ($dateParts['year'] !== null)
                                        <native:text class="text-[10] text-theme-muted" max-lines="1">
                                            {{ $dateParts['year'] }}
                                        </native:text>
                                    @endif
                                </native:column>

                                {{-- Poster Thumbnail --}}
                                <native:column class="w-[52] h-[76] rounded-xl overflow-hidden bg-theme-surface-variant border border-theme-outline-variant shrink-0 items-center justify-center">
                                    @if ($entry['poster'] !== '')
                                        <native:image :src="$entry['poster']" fit="cover" class="w-full h-full" :alt="$entry['title']" />
                                    @else
                                        <native:icon :ios="Ios::Film" :android="Android::Movie" :size="20" class="text-theme-muted" />
                                    @endif
                                </native:column>

                                {{-- Entry Copy & Progress --}}
                                <native:column class="flex-1 gap-1.5">
                                    <native:text class="text-[15] font-bold text-theme-on-surface leading-snug" max-lines="2">
                                        {{ $entry['title'] }}
                                    </native:text>

                                    <native:row class="w-full flex-wrap items-center gap-1.5">
                                        @if ($archived)
                                            <native:text class="text-xs font-semibold text-theme-on-surface-variant" max-lines="1">
                                                Archived
                                            </native:text>
                                            <native:text class="text-xs text-theme-muted">·</native:text>
                                        @endif

                                        <native:text class="text-xs font-semibold {{ $completed ? 'text-theme-success' : 'text-theme-on-surface-variant' }}" max-lines="1">
                                            {{ $completed ? 'Completed' : 'In progress' }}
                                        </native:text>
                                    </native:row>

                                    <native:text class="text-xs text-theme-muted" max-lines="1">
                                        {{ $episodeLabel }}
                                    </native:text>

                                    @if ($episodesCount > 0)
                                        @if ($completed)
                                            <native:rect class="w-full h-[4] rounded-full bg-theme-success" />
                                        @else
                                            <native:progress-bar :value="$entry['progress']" class="w-full" />
                                        @endif
                                    @endif
                                </native:column>
                            </native:row>
                        </native:pressable>

                        <native:row class="w-full items-center gap-2">
                            <native:button
                                variant="secondary"
                                size="sm"
                                class="flex-1"
                                :ios-icon="Ios::PlayFill"
                                :android-icon="Android::PlayArrow"
                                @press="{{ $archived ? 'restoreAndPlay('.json_encode($slug).')' : 'watchEntry('.json_encode($slug).', '.$episodeNumber.', false)' }}"
                                :a11y-label="$entry['actionLabel'].' '.$entry['title']"
                            >
                                {{ $entry['actionLabel'] }}
                            </native:button>

                            @if ($archived)
                                <native:button
                                    variant="secondary"
                                    size="sm"
                                    :ios-icon="Ios::ArrowUturnBackward"
                                    :android-icon="Android::Restore"
                                    @press="restoreOnly({{ json_encode($slug) }})"
                                    :a11y-label="'Restore '.$entry['title'].' to Up next'"
                                >
                                    Restore
                                </native:button>
                            @endif
                        </native:row>
                    </native:column>
                @endforeach
            </native:column>
        @endif
    </native:column>
</native:scroll-view>
