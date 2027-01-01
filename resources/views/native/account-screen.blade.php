@use('App\Icons\Android')
@use('App\Icons\Ios')

@if ($signedIn)
    <native:top-bar title="Account" subtitle="Synced" />
@else
    <native:top-bar title="Account" />
@endif

<native:scroll-view class="w-full flex-1 bg-theme-background">
    <native:column class="w-full px-4 pt-4 pb-12 gap-5">
        @if ($signedIn && $user !== null)
            <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-4 gap-3.5">
                <native:row class="w-full items-center gap-3">
                    @if (! empty($user['image']))
                        <native:column class="w-[52] h-[52] rounded-full overflow-hidden border border-theme-primary/40 bg-theme-surface-variant shrink-0">
                            <native:image :src="$user['image']" fit="cover" class="w-full h-full" :alt="$user['name']" />
                        </native:column>
                    @else
                        <native:column class="w-[52] h-[52] rounded-full bg-theme-primary items-center justify-center shrink-0">
                            <native:text class="text-xl font-bold text-theme-on-primary">
                                {{ $this->userInitial() }}
                            </native:text>
                        </native:column>
                    @endif

                    <native:column class="flex-1 gap-0.5">
                        <native:text class="text-base font-bold text-theme-on-surface" max-lines="1">
                            {{ $user['name'] }}
                        </native:text>
                        <native:text class="text-xs text-theme-on-surface-variant" max-lines="1">
                            {{ $user['email'] }}
                        </native:text>
                    </native:column>

                    <native:badge label="Synced" variant="success" />
                </native:row>

                <native:row class="w-full gap-2">
                    <native:column class="flex-1 bg-theme-surface-variant border border-theme-outline-variant rounded-xl py-3 px-2 items-center gap-1">
                        <native:text class="text-lg font-bold text-theme-on-surface">
                            {{ $watchingCount }}
                        </native:text>
                        <native:text class="text-[11] font-semibold text-theme-muted" max-lines="1" min-scale="0.85">
                            Watching
                        </native:text>
                    </native:column>

                    <native:column class="flex-1 bg-theme-surface-variant border border-theme-outline-variant rounded-xl py-3 px-2 items-center gap-1">
                        <native:text class="text-lg font-bold text-theme-on-surface">
                            {{ $archivedCount }}
                        </native:text>
                        <native:text class="text-[11] font-semibold text-theme-muted" max-lines="1" min-scale="0.85">
                            Archived
                        </native:text>
                    </native:column>

                    <native:column class="flex-1 bg-theme-surface-variant border border-theme-outline-variant rounded-xl py-3 px-2 items-center gap-1">
                        <native:text class="text-lg font-bold text-theme-on-surface">
                            {{ $watchedEpisodesCount }}
                        </native:text>
                        <native:text class="text-[11] font-semibold text-theme-muted" max-lines="1" min-scale="0.85">
                            Episodes
                        </native:text>
                    </native:column>
                </native:row>

                <native:row class="w-full gap-2.5">
                    <native:button
                        variant="secondary"
                        size="lg"
                        class="flex-1"
                        :loading="$syncing"
                        :ios-icon="Ios::ArrowTriangle2Circlepath"
                        :android-icon="Android::Sync"
                        @press="syncNow"
                        a11y-label="Sync watch history now">
                        Sync now
                    </native:button>

                    <native:pressable
                        @press="signOut"
                        a11y-label="Sign out"
                        class="min-h-[48] px-5 rounded-full bg-theme-destructive/15 border border-theme-destructive/40 items-center justify-center">
                        <native:text class="text-sm font-bold text-theme-destructive">
                            Sign out
                        </native:text>
                    </native:pressable>
                </native:row>

                @if ($lastSyncMessage !== '')
                    <native:text class="text-xs font-medium text-theme-on-surface-variant">
                        {{ $lastSyncMessage }}
                    </native:text>
                @endif

                <native:divider class="bg-theme-outline-variant" />

                <native:pressable
                    @press="openArchive"
                    a11y-label="Open Diary"
                    class="w-full min-h-[48] px-3.5 py-2.5 rounded-xl bg-theme-surface-variant border border-theme-outline-variant justify-center">
                    <native:row class="w-full items-center gap-3">
                        <native:icon :ios="Ios::BookClosedFill" :android="Android::AutoStories" :size="20" class="text-theme-primary" />
                        <native:column class="flex-1">
                            <native:text class="text-sm font-bold text-theme-on-surface">
                                Open Diary
                            </native:text>
                            <native:text class="text-xs text-theme-on-surface-variant">
                                {{ $archivedCount }} archived {{ $archivedCount === 1 ? 'drama' : 'dramas' }}
                            </native:text>
                        </native:column>
                        <native:icon :ios="Ios::ChevronRight" :android="Android::ChevronRight" :size="18" class="text-theme-muted" />
                    </native:row>
                </native:pressable>
            </native:column>
        @else
            <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-4 gap-3.5">
                <native:row class="w-full items-center gap-3">
                    <native:column class="w-[48] h-[48] rounded-2xl bg-theme-primary/15 border border-theme-primary/40 items-center justify-center shrink-0">
                        <native:icon :ios="Ios::PersonCropCircle" :android="Android::AccountCircle" :size="24" class="text-theme-primary" />
                    </native:column>

                    <native:column class="flex-1 gap-0.5">
                        <native:text class="text-base font-bold text-theme-on-surface">
                            On-device only
                        </native:text>
                        <native:text class="text-xs text-theme-on-surface-variant" max-lines="1" min-scale="0.85">
                            Local history · Archive locked
                        </native:text>
                    </native:column>

                    <native:row class="px-2.5 py-1 rounded-full bg-theme-surface-variant border border-theme-outline items-center justify-center shrink-0">
                        <native:text class="text-[11] font-semibold text-theme-on-surface-variant">
                            Local
                        </native:text>
                    </native:row>
                </native:row>

                <native:text class="text-sm text-theme-on-surface-variant leading-snug">
                    Watch history stays on this phone. Sign in with Google to sync Up next and your Diary across devices.
                </native:text>

                @if ($watchingCount > 0 || $watchedEpisodesCount > 0)
                    <native:row class="w-full gap-2">
                        <native:column class="flex-1 bg-theme-surface-variant border border-theme-outline-variant rounded-xl py-3 px-2 items-center gap-1">
                            <native:text class="text-lg font-bold text-theme-on-surface">
                                {{ $watchingCount }}
                            </native:text>
                            <native:text class="text-[11] font-semibold text-theme-muted" max-lines="1" min-scale="0.85">
                                Up next
                            </native:text>
                        </native:column>

                        <native:column class="flex-1 bg-theme-surface-variant border border-theme-outline-variant rounded-xl py-3 px-2 items-center gap-1">
                            <native:text class="text-lg font-bold text-theme-on-surface">
                                {{ $watchedEpisodesCount }}
                            </native:text>
                            <native:text class="text-[11] font-semibold text-theme-muted" max-lines="1" min-scale="0.85">
                                Episodes Watched
                            </native:text>
                        </native:column>
                    </native:row>
                @endif

                <native:pressable
                    @press="signInWithGoogle"
                    a11y-label="Sign in with Google"
                    class="w-full min-h-[48] px-4 rounded-full bg-white items-center justify-center">
                    <native:row class="items-center justify-center gap-2.5">
                        <native:image src="img/google-g.png" fit="contain" class="w-[18] h-[18]" alt="" />
                        <native:text class="text-sm font-bold text-black">
                            Sign in with Google
                        </native:text>
                    </native:row>
                </native:pressable>
            </native:column>
        @endif

        <native:column class="w-full gap-3">
            <native:row class="w-full items-center gap-0">
                <native:text class="text-[20] font-bold text-theme-on-surface leading-tight">
                    Playback defaults
                </native:text>
                <native:text class="text-[20] font-bold text-theme-primary leading-tight">
                    .
                </native:text>
            </native:row>

            <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-4 gap-3.5">
                <native:row class="w-full items-center justify-between gap-3 min-h-[44]">
                    <native:column class="flex-1 gap-0.5">
                        <native:text class="text-sm font-bold text-theme-on-surface">
                            Auto-next episode
                        </native:text>
                        <native:text class="text-xs text-theme-on-surface-variant">
                            Advance automatically when a reel finishes
                        </native:text>
                    </native:column>

                    <native:toggle native:model="autoNext" a11y-label="Auto-next episode" class="mr-0.5" />
                </native:row>

                <native:divider class="bg-theme-outline-variant" />

                <native:column class="w-full gap-2.5">
                    <native:text class="text-sm font-bold text-theme-on-surface">
                        Playback speed
                    </native:text>

                    <native:row class="w-full gap-2">
                        @foreach ($speeds as $speed)
                            @php
                                $isSelected = abs($playbackRate - $speed) < 0.001;
                                $label = $this->formatSpeedLabel($speed);
                            @endphp
                            <native:pressable
                                native:key="speed-{{ $this->formatSpeedLabel($speed, withSuffix: false) }}"
                                @press="setPlaybackRate({{ $speed }})"
                                a11y-label="Playback speed {{ $label }}"
                                class="flex-1 min-h-[44] rounded-xl border items-center justify-center {{ $isSelected ? 'bg-theme-primary border-theme-primary' : 'bg-theme-surface-variant border-theme-outline-variant' }}">
                                <native:text class="text-xs font-bold {{ $isSelected ? 'text-theme-on-primary' : 'text-theme-on-surface-variant' }}">
                                    {{ $label }}
                                </native:text>
                            </native:pressable>
                        @endforeach
                    </native:row>
                </native:column>
            </native:column>
        </native:column>

        <native:column class="w-full gap-3">
            <native:row class="w-full items-center gap-0">
                <native:text class="text-[20] font-bold text-theme-on-surface leading-tight">
                    Community
                </native:text>
                <native:text class="text-[20] font-bold text-theme-primary leading-tight">
                    .
                </native:text>
            </native:row>

            @if (! $discordCollapsed)
                <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-4 gap-3.5">
                    <native:row class="w-full items-center gap-3">
                        <native:column class="w-[42] h-[42] rounded-xl bg-indigo-500/15 border border-indigo-500/40 items-center justify-center shrink-0">
                            <native:icon :ios="Ios::BubbleLeftAndBubbleRight" :android="Android::Forum" :size="20" class="text-indigo-300" />
                        </native:column>

                        <native:column class="flex-1">
                            <native:text class="text-sm font-bold text-theme-on-surface">
                                Join us on Discord
                            </native:text>
                            <native:text class="text-xs text-theme-on-surface-variant">
                                nanika.moe community
                            </native:text>
                        </native:column>

                        @if ($discordJoined)
                            <native:badge label="Joined" variant="success" />
                        @endif
                    </native:row>

                    <native:text class="text-sm text-theme-on-surface-variant leading-snug">
                        Get news about new features, report bugs and tell us what to build next.
                    </native:text>

                    <native:row class="w-full gap-2.5">
                        <native:pressable
                            @press="joinDiscord"
                            a11y-label="Join Discord"
                            class="flex-1 min-h-[46] px-4 rounded-full bg-indigo-500 items-center justify-center">
                            <native:row class="items-center justify-center gap-2">
                                <native:icon :ios="Ios::ArrowUpRightSquare" :android="Android::OpenInNew" :size="16" color="#FFFFFF" />
                                <native:text class="text-sm font-bold text-white">
                                    Join Discord
                                </native:text>
                            </native:row>
                        </native:pressable>

                        @if (! $discordJoined)
                            <native:pressable
                                @press="dismissDiscord"
                                a11y-label="Hide Discord card for now"
                                class="min-h-[46] px-5 rounded-full bg-theme-surface-variant border border-theme-outline items-center justify-center">
                                <native:text class="text-sm font-semibold text-theme-on-surface">
                                    Later
                                </native:text>
                            </native:pressable>
                        @endif
                    </native:row>
                </native:column>
            @else
                <native:row class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl px-4 py-3 items-center justify-between gap-3">
                    <native:text class="text-sm text-theme-on-surface-variant flex-1">
                        Discord invite hidden for now.
                    </native:text>
                    <native:pressable @press="showDiscordCard" a11y-label="Show Discord invite card" class="min-h-[44] px-2 items-center justify-center">
                        <native:text class="text-xs font-bold text-theme-primary">
                            Show card
                        </native:text>
                    </native:pressable>
                </native:row>
            @endif
        </native:column>

        <native:column class="w-full gap-3">
            <native:row class="w-full items-center gap-0">
                <native:text class="text-[20] font-bold text-theme-on-surface leading-tight">
                    App Updates
                </native:text>
                <native:text class="text-[20] font-bold text-theme-primary leading-tight">
                    .
                </native:text>
            </native:row>

            <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-4 gap-3.5">
                <native:row class="w-full items-center gap-3">
                    <native:column class="w-[42] h-[42] rounded-xl bg-theme-primary/15 border border-theme-primary/40 items-center justify-center shrink-0">
                        <native:icon :ios="Ios::ArrowDownApp" :android="Android::SystemUpdate" :size="20" class="text-theme-primary" />
                    </native:column>

                    <native:column class="flex-1 gap-0.5">
                        <native:text class="text-sm font-bold text-theme-on-surface" max-lines="1">
                            {{ $this->otaPrimaryVersionLabel() }}
                        </native:text>
                        <native:text class="text-xs text-theme-on-surface-variant" max-lines="1">
                            {{ $this->otaVersionSubtitle() }}
                        </native:text>
                    </native:column>

                    @if ($this->otaIsActive())
                        <native:badge label="OTA" variant="success" />
                    @endif
                </native:row>

                @if ($otaHasPending)
                    <native:column class="w-full gap-2.5 px-3 py-3 rounded-xl bg-theme-primary/15 border border-theme-primary/40">
                        <native:row class="w-full items-center gap-2.5">
                            <native:icon :ios="Ios::Sparkles" :android="Android::NewReleases" :size="18" class="text-theme-primary shrink-0" />
                            <native:text class="text-xs font-semibold text-theme-on-surface flex-1 leading-snug">
                                {{ $this->otaPendingBannerText() }}
                            </native:text>
                        </native:row>

                        <native:button
                            ref="account-ota-restart"
                            variant="primary"
                            size="md"
                            class="w-full"
                            :ios-icon="Ios::ArrowClockwise"
                            :android-icon="Android::Refresh"
                            @press="restartForUpdate"
                            a11y-label="Restart Reelflux to apply update"
                        >
                            Restart
                        </native:button>
                    </native:column>
                @endif

                @if ($otaStatusMessage !== '')
                    <native:text class="text-xs font-medium text-theme-on-surface-variant">
                        {{ $otaStatusMessage }}
                    </native:text>
                @endif

                <native:column class="w-full gap-2.5">
                    <native:button
                        variant="secondary"
                        size="lg"
                        class="w-full"
                        :loading="$otaChecking"
                        :ios-icon="Ios::ArrowTriangle2Circlepath"
                        :android-icon="Android::Update"
                        @press="checkForUpdates"
                        a11y-label="Check for Updates">
                        Check for Updates
                    </native:button>

                    @if ($otaCanRollback || $otaHasPending)
                        <native:pressable
                            @press="rollbackUpdate"
                            a11y-label="Restore Bundled Version"
                            class="w-full min-h-[46] px-4 rounded-full bg-theme-destructive/15 border border-theme-destructive/40 items-center justify-center">
                            <native:row class="items-center justify-center gap-2">
                                <native:icon :ios="Ios::ArrowCounterclockwise" :android="Android::Restore" :size="16" class="text-theme-destructive" />
                                <native:text class="text-sm font-bold text-theme-destructive">
                                    Restore Bundled Version
                                </native:text>
                            </native:row>
                        </native:pressable>
                    @endif
                </native:column>
            </native:column>
        </native:column>

        <native:column class="w-full pt-2 gap-2.5">
            <native:divider class="bg-theme-outline-variant" />
            <native:row class="w-full items-center justify-between py-1">
                <native:text class="text-xs font-medium text-theme-muted">
                    Reelflux · {{ $this->otaPrimaryVersionLabel() }}
                </native:text>
                <native:text class="text-xs font-medium text-theme-muted">
                    @ios
                        iOS
                    @else
                        Android
                    @endios
                </native:text>
            </native:row>
        </native:column>
    </native:column>
</native:scroll-view>
