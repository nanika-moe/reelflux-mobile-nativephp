@use('App\Icons\Android')
@use('App\Icons\Ios')

<native:stack class="w-full h-full bg-black">
    {{-- Bottom Layer: Full-bleed 9:16 Vertical Video Surface --}}
    @if ($streamUrl !== '' && ! $hasError)
        <video-player
            native:key="player-{{ $slug }}-{{ $episodeNumber }}-{{ $streamKey }}"
            :src="$streamUrl"
            :controls="false"
            :autoplay="true"
            :muted="$muted"
            :rate="$playbackRate"
            :poster="$poster"
            :headers="$streamHeaders"
            class="w-full h-full object-contain"
        />
    @elseif ($poster !== '')
        <native:image
            :src="$poster"
            fit="contain"
            class="w-full h-full opacity-35"
            :alt="$seriesTitle !== '' ? $seriesTitle : 'Drama poster'"
        />
    @else
        <native:rect class="w-full h-full bg-black" />
    @endif

    {{-- Interactive Touch Zones & Afterlight HUD Overlay --}}
    @if (! $hasError && ! $isLoadingStream)
        <native:column class="absolute top-0 left-0 w-full h-full justify-between">
            {{-- Top HUD Bar --}}
            @if ($controlsVisible)
                <native:column class="w-full bg-gradient-to-b from-black via-black/85 to-transparent safe-area-top px-3 pt-2 pb-5 gap-2">
                    <native:row class="w-full items-center gap-2">
                        <native:pressable
                            ref="btn-back"
                            @press="goBack"
                            a11y-label="Go back"
                            class="w-[44] h-[44] rounded-full bg-black/75 border border-white/15 items-center justify-center shrink-0">
                            <native:icon :ios="Ios::ChevronLeft" :android="Android::ArrowBack" :size="20" class="text-white" />
                        </native:pressable>

                        <native:column class="flex-1 gap-1 px-1">
                            <native:text class="text-[15] font-bold text-white" max-lines="1">
                                {{ $seriesTitle !== '' ? $seriesTitle : 'Now Playing' }}
                            </native:text>

                            <native:row class="items-center gap-1.5">
                                <native:row class="items-center px-2.5 py-0.5 rounded-full bg-black/75 border border-white/15">
                                    <native:text class="text-[11] font-bold text-white" max-lines="1">
                                        EP {{ $episodeNumber }} / {{ max(1, $episodesCount) }}
                                    </native:text>
                                </native:row>

                                <native:row class="items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-black/75 border border-white/15">
                                    <native:rect class="w-[6] h-[6] rounded-full bg-theme-success" />
                                    <native:text class="text-[11] font-semibold text-white" max-lines="1">
                                        {{ $this->displayViaLabel() }}
                                    </native:text>
                                </native:row>
                            </native:row>
                        </native:column>

                        <native:row class="items-center gap-1.5 shrink-0">
                            <native:pressable
                                ref="btn-fullscreen"
                                @press="openFullscreen"
                                a11y-label="Open full-screen system player"
                                class="w-[44] h-[44] rounded-full bg-black/75 border border-white/15 items-center justify-center">
                                <native:icon :ios="Ios::ArrowUpLeftAndArrowDownRight" :android="Android::Fullscreen" :size="18" class="text-white" />
                            </native:pressable>

                            <native:pressable
                                ref="btn-report"
                                @press="openReportSheet"
                                a11y-label="Report a problem"
                                class="w-[44] h-[44] rounded-full bg-black/75 border border-white/15 items-center justify-center">
                                <native:icon :ios="Ios::Flag" :android="Android::Flag" :size="18" class="text-white" />
                            </native:pressable>
                        </native:row>
                    </native:row>
                </native:column>
            @else
                <native:rect class="w-full h-[1] bg-transparent" />
            @endif

            {{-- Center Touch Zones (Left -10s Double-Tap, Center Toggle/Play, Right +10s Double-Tap) --}}
            <native:row class="w-full flex-1 items-center">
                <native:pressable
                    ref="zone-seek-back"
                    @press="toggleControls"
                    @doubleTap="seekBackward"
                    a11y-label="Double tap to rewind 10 seconds"
                    class="flex-1 h-full items-center justify-center">
                    @if ($seekBurstSide === 'left' && $seekBurstSeconds > 0)
                        <native:row class="items-center gap-1.5 px-3.5 py-2 rounded-full bg-black/85 border border-theme-primary">
                            <native:icon :ios="Ios::Gobackward10" :android="Android::Replay10" :size="16" class="text-theme-primary" />
                            <native:text class="text-xs font-bold text-white">
                                -{{ $seekBurstSeconds }}s
                            </native:text>
                        </native:row>
                    @elseif ($controlsVisible)
                        <native:pressable
                            ref="btn-seek-back"
                            @press="seekBackward"
                            a11y-label="Seek backward 10 seconds"
                            class="w-[48] h-[48] rounded-full bg-black/65 border border-white/25 items-center justify-center">
                            <native:icon :ios="Ios::Gobackward10" :android="Android::Replay10" :size="22" class="text-white" />
                        </native:pressable>
                    @else
                        <native:rect class="w-full h-full bg-transparent" />
                    @endif
                </native:pressable>

                <native:pressable
                    ref="zone-toggle-controls"
                    @press="toggleControls"
                    a11y-label="Toggle player controls"
                    class="flex-1 h-full items-center justify-center">
                    @if ($controlsVisible)
                        <native:pressable
                            ref="btn-play-pause"
                            @press="togglePlayPause"
                            a11y-label="{{ $playerState === 'playing' ? 'Pause video' : 'Play video' }}"
                            class="w-[64] h-[64] rounded-full bg-black/65 border border-white/25 items-center justify-center">
                            @if ($playerState === 'playing')
                                <native:icon :ios="Ios::PauseFill" :android="Android::Pause" :size="28" class="text-white" />
                            @else
                                <native:icon :ios="Ios::PlayFill" :android="Android::PlayArrow" :size="28" class="text-theme-primary" />
                            @endif
                        </native:pressable>
                    @else
                        <native:rect class="w-full h-full bg-transparent" />
                    @endif
                </native:pressable>

                <native:pressable
                    ref="zone-seek-forward"
                    @press="toggleControls"
                    @doubleTap="seekForward"
                    a11y-label="Double tap to skip forward 10 seconds"
                    class="flex-1 h-full items-center justify-center">
                    @if ($seekBurstSide === 'right' && $seekBurstSeconds > 0)
                        <native:row class="items-center gap-1.5 px-3.5 py-2 rounded-full bg-black/85 border border-theme-primary">
                            <native:text class="text-xs font-bold text-white">
                                +{{ $seekBurstSeconds }}s
                            </native:text>
                            <native:icon :ios="Ios::Goforward10" :android="Android::Forward10" :size="16" class="text-theme-primary" />
                        </native:row>
                    @elseif ($controlsVisible)
                        <native:pressable
                            ref="btn-seek-forward"
                            @press="seekForward"
                            a11y-label="Seek forward 10 seconds"
                            class="w-[48] h-[48] rounded-full bg-black/65 border border-white/25 items-center justify-center">
                            <native:icon :ios="Ios::Goforward10" :android="Android::Forward10" :size="22" class="text-white" />
                        </native:pressable>
                    @else
                        <native:rect class="w-full h-full bg-transparent" />
                    @endif
                </native:pressable>
            </native:row>

            {{-- Floating Tap-to-Unmute Pill & Bottom HUD --}}
            <native:column class="w-full">
                @if ($muted)
                    <native:row class="w-full justify-center pb-3">
                        <native:pressable
                            ref="btn-unmute-pill"
                            @press="unmute"
                            a11y-label="Tap to unmute"
                            class="min-w-[44] min-h-[44] px-4 rounded-full bg-black/85 border border-theme-primary items-center justify-center">
                            <native:row class="items-center gap-2">
                                <native:icon :ios="Ios::SpeakerSlashFill" :android="Android::VolumeOff" :size="16" class="text-theme-primary" />
                                <native:text class="text-xs font-bold text-white">
                                    Tap to unmute
                                </native:text>
                            </native:row>
                        </native:pressable>
                    </native:row>
                @endif

                @if ($controlsVisible)
                    <native:column class="w-full bg-gradient-to-t from-black via-black/90 to-transparent safe-area-bottom px-3 pt-4 pb-3 gap-2.5">
                        {{-- Scrubber & Clock --}}
                        <native:row class="w-full items-center gap-2.5">
                            @if ($durationSeconds > 0.0)
                                <native:slider
                                    ref="player-scrubber"
                                    class="flex-1"
                                    :value="$positionSeconds"
                                    :min="0"
                                    :max="$durationSeconds"
                                    sync-mode="blur"
                                    @change="scrubTo"
                                    a11y-label="Playback position"
                                />
                            @else
                                <native:progress-bar class="flex-1" :value="$this->progressRatio()" />
                            @endif

                            <native:text class="text-[12] font-bold text-white shrink-0" max-lines="1">
                                {{ $this->formatClock($positionSeconds) }} / {{ $this->formatClock($durationSeconds) }}
                            </native:text>
                        </native:row>

                        {{-- Mute Toggle, Cycle-Speed Pill & Auto-next Switch --}}
                        <native:row class="w-full items-center justify-between gap-2">
                            <native:row class="items-center gap-2 shrink-0">
                                <native:pressable
                                    ref="btn-mute-toggle"
                                    @press="toggleMute"
                                    a11y-label="{{ $muted ? 'Unmute audio' : 'Mute audio' }}"
                                    class="w-[44] h-[44] rounded-full bg-black/75 border border-white/15 items-center justify-center shrink-0">
                                    @if ($muted)
                                        <native:icon :ios="Ios::SpeakerSlashFill" :android="Android::VolumeOff" :size="18" class="text-theme-primary" />
                                    @else
                                        <native:icon :ios="Ios::SpeakerWave2Fill" :android="Android::VolumeUp" :size="18" class="text-white" />
                                    @endif
                                </native:pressable>

                                <native:pressable
                                    ref="btn-speed"
                                    @press="cycleSpeed"
                                    a11y-label="Playback speed {{ $this->formatSpeedLabel($playbackRate) }}"
                                    class="min-w-[62] min-h-[44] px-3.5 rounded-full bg-theme-primary/20 border border-theme-primary items-center justify-center shrink-0">
                                    <native:text class="text-xs font-bold text-theme-primary" max-lines="1">
                                        {{ $this->formatSpeedLabel($playbackRate) }}
                                    </native:text>
                                </native:pressable>
                            </native:row>

                            <native:row class="items-center gap-2 pr-1 shrink-0">
                                <native:text class="text-xs font-semibold text-white" max-lines="1">Auto-next</native:text>
                                <native:toggle native:model="autoNext" a11y-label="Auto-next episode" />
                            </native:row>
                        </native:row>

                        {{-- Prev / Episodes Drawer / Next Episode Pill Bar --}}
                        <native:row class="w-full items-center gap-2">
                            <native:pressable
                                ref="btn-prev-ep"
                                @press="previousEpisode"
                                a11y-label="Previous episode"
                                class="min-w-[44] min-h-[44] px-3.5 rounded-full border items-center justify-center shrink-0 {{ $episodeNumber <= 1 ? 'bg-black/60 border-white/15 opacity-35' : 'bg-theme-surface border-theme-outline' }}">
                                <native:row class="items-center gap-1.5">
                                    <native:icon :ios="Ios::BackwardEndFill" :android="Android::SkipPrevious" :size="15" class="text-white" />
                                    <native:text class="text-xs font-bold text-white" max-lines="1">
                                        Prev
                                    </native:text>
                                </native:row>
                            </native:pressable>

                            <native:pressable
                                ref="btn-episodes"
                                @press="openEpisodeSheet"
                                a11y-label="Open episode list"
                                class="flex-1 min-h-[44] px-3.5 rounded-full bg-theme-surface border border-theme-outline items-center justify-center">
                                <native:row class="items-center justify-center gap-2">
                                    <native:icon :ios="Ios::ListBullet" :android="Android::FormatListNumbered" :size="16" class="text-theme-primary" />
                                    <native:text class="text-xs font-bold text-white" max-lines="1">
                                        Episodes · {{ $episodeNumber }}/{{ max(1, $episodesCount) }}
                                    </native:text>
                                </native:row>
                            </native:pressable>

                            <native:pressable
                                ref="btn-next-ep"
                                @press="nextEpisode"
                                a11y-label="Next episode"
                                class="min-w-[44] min-h-[44] px-3.5 rounded-full border items-center justify-center shrink-0 {{ $episodesCount > 0 && $episodeNumber >= $episodesCount ? 'bg-black/60 border-white/15 opacity-35' : 'bg-theme-surface border-theme-outline' }}">
                                <native:row class="items-center gap-1.5">
                                    <native:text class="text-xs font-bold text-white" max-lines="1">
                                        Next
                                    </native:text>
                                    <native:icon :ios="Ios::ForwardEndFill" :android="Android::SkipNext" :size="15" class="text-white" />
                                </native:row>
                            </native:pressable>
                        </native:row>
                    </native:column>
                @endif
            </native:column>
        </native:column>
    @endif

    {{-- Loading Stream Overlay --}}
    @if ($isLoadingStream && ! $hasError)
        <native:column class="absolute top-0 left-0 w-full h-full bg-black/80 safe-area px-5 justify-between">
            <native:row class="w-full items-center justify-between pt-2">
                <native:pressable
                    @press="goBack"
                    a11y-label="Go back"
                    class="w-[44] h-[44] rounded-full bg-black/75 border border-white/15 items-center justify-center">
                    <native:icon :ios="Ios::ChevronLeft" :android="Android::ArrowBack" :size="20" class="text-white" />
                </native:pressable>
                <native:spacer />
            </native:row>

            <native:column class="w-full items-center gap-3">
                <native:activity-indicator size="lg" />
                <native:text class="text-sm font-bold text-white text-center">
                    Loading Episode {{ $episodeNumber }}...
                </native:text>
                @if ($seriesTitle !== '')
                    <native:text class="text-xs font-medium text-theme-on-surface-variant text-center" max-lines="1">
                        {{ $seriesTitle }}
                    </native:text>
                @endif
            </native:column>

            <native:rect class="w-full h-[44] bg-transparent" />
        </native:column>
    @endif

    {{-- Stream Failed or Expired Recovery Overlay --}}
    @if ($hasError)
        <native:column class="absolute top-0 left-0 w-full h-full bg-black/90 safe-area px-5 justify-between">
            <native:row class="w-full items-center justify-between pt-2">
                <native:pressable
                    ref="btn-error-back"
                    @press="goBack"
                    a11y-label="Go back"
                    class="w-[44] h-[44] rounded-full bg-theme-surface border border-theme-outline items-center justify-center">
                    <native:icon :ios="Ios::ChevronLeft" :android="Android::ArrowBack" :size="20" class="text-white" />
                </native:pressable>

                @if (! $seriesMissing)
                    <native:pressable
                        @press="openReportSheet"
                        a11y-label="Report a problem"
                        class="w-[44] h-[44] rounded-full bg-theme-surface border border-theme-outline items-center justify-center">
                        <native:icon :ios="Ios::Flag" :android="Android::Flag" :size="18" class="text-white" />
                    </native:pressable>
                @endif
            </native:row>

            <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-5 items-center gap-4">
                <native:column class="w-[56] h-[56] rounded-2xl bg-theme-destructive/15 border border-theme-destructive/40 items-center justify-center">
                    <native:icon :ios="Ios::ExclamationmarkTriangleFill" :android="Android::Warning" :size="24" class="text-theme-destructive" />
                </native:column>

                <native:column class="w-full items-center gap-1.5">
                    <native:text class="text-base font-bold text-theme-on-surface text-center">
                        {{ $errorTitle }}
                    </native:text>
                    <native:text class="text-sm text-theme-on-surface-variant text-center leading-snug">
                        {{ $errorMessage }}
                    </native:text>
                </native:column>

                @if ($streamVia !== '' && ! $seriesMissing)
                    <native:row class="items-center gap-1.5 px-3 py-1 rounded-full bg-theme-surface-variant border border-theme-outline-variant">
                        <native:rect class="w-[6] h-[6] rounded-full bg-theme-destructive" />
                        <native:text class="text-xs font-medium text-theme-on-surface-variant">
                            Last mirror: {{ $this->displayViaLabel() }}
                        </native:text>
                    </native:row>
                @endif

                <native:column class="w-full gap-2.5 pt-1">
                    <native:button
                        ref="btn-refresh-stream"
                        variant="primary"
                        size="lg"
                        class="w-full"
                        :ios-icon="Ios::ArrowClockwise"
                        :android-icon="Android::Refresh"
                        @press="refreshStream"
                        a11y-label="Fetch fresh URL">
                        Fetch fresh URL
                    </native:button>

                    @if (! $seriesMissing)
                        @if ($candidatesCount > 1)
                            <native:button
                                ref="btn-try-next-mirror"
                                variant="secondary"
                                size="lg"
                                class="w-full"
                                @press="tryNextMirror"
                                a11y-label="Try next mirror">
                                Try next mirror
                            </native:button>
                        @endif

                        <native:button
                            variant="ghost"
                            size="md"
                            class="w-full min-h-[44]"
                            :ios-icon="Ios::Flag"
                            :android-icon="Android::Flag"
                            @press="openReportSheet"
                            a11y-label="Report a problem">
                            Report a problem
                        </native:button>
                    @endif
                </native:column>
            </native:column>

            <native:rect class="w-full h-[44] bg-transparent" />
        </native:column>
    @endif

    {{-- Quick Episode Drawer (100-Episode Range Picker) --}}
    <native:bottom-sheet
        :visible="$episodeSheetOpen"
        title="Episodes"
        detents="medium,large"
        @dismiss="closeEpisodeSheet">
        <native:column class="w-full h-full pt-2 pb-6 gap-3">
            <native:row class="w-full px-4 items-center justify-between gap-2">
                <native:text class="text-xs font-medium text-theme-on-surface-variant" max-lines="1">
                    {{ count($watchedEpisodes) }} of {{ max(1, $episodesCount) }} watched
                </native:text>

                <native:row class="px-2.5 py-1 rounded-full bg-theme-primary/15 border border-theme-primary/40">
                    <native:text class="text-xs font-bold text-theme-primary" max-lines="1">
                        Current: EP {{ $episodeNumber }}
                    </native:text>
                </native:row>
            </native:row>

            @if (count($episodeRanges) > 1)
                <native:scroll-view horizontal :shows-indicators="false" class="w-full">
                    <native:row class="items-center gap-2 px-4 pb-1">
                        @foreach ($episodeRanges as $range)
                            @php
                                $isRangeActive = $range['index'] === $episodeRangeIndex;
                            @endphp
                            <native:pressable
                                native:key="range-{{ $range['index'] }}"
                                @press="selectEpisodeRange({{ $range['index'] }})"
                                a11y-label="Episodes {{ $range['label'] }}"
                                class="min-w-[44] min-h-[44] px-4 rounded-full border items-center justify-center {{ $isRangeActive ? 'bg-theme-primary border-theme-primary' : 'bg-theme-surface border-theme-outline-variant' }}">
                                <native:text class="text-xs font-bold {{ $isRangeActive ? 'text-theme-on-primary' : 'text-theme-on-surface-variant' }}" max-lines="1">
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

            <native:lazy-grid :columns="6" :gap="8" class="w-full flex-1 px-4 pb-6">
                @foreach ($visibleEpisodes as $ep)
                    @php
                        $isPlaying = $ep === $episodeNumber;
                        $isWatched = isset($watchedLookup[$ep]);
                    @endphp
                    <native:pressable
                        native:key="ep-{{ $ep }}"
                        @press="selectEpisode({{ $ep }})"
                        a11y-label="Episode {{ $ep }}{{ $isPlaying ? ', playing' : ($isWatched ? ', watched' : '') }}"
                        class="w-full min-h-[46] py-2 rounded-xl border items-center justify-center gap-1 {{ $isPlaying ? 'bg-theme-primary/15 border-theme-primary' : ($isWatched ? 'bg-theme-surface border-theme-outline-variant' : 'bg-theme-surface-variant border-theme-outline-variant') }}">
                        <native:text class="text-xs font-bold {{ $isPlaying ? 'text-theme-primary' : ($isWatched ? 'text-theme-on-surface-variant' : 'text-theme-on-surface') }}" max-lines="1">
                            {{ $ep }}
                        </native:text>

                        @if ($isPlaying)
                            <native:rect class="w-[14] h-[3] rounded-full bg-theme-primary" />
                        @elseif ($isWatched)
                            <native:rect class="w-[5] h-[5] rounded-full bg-theme-success" />
                        @else
                            <native:rect class="w-[5] h-[5] bg-transparent" />
                        @endif
                    </native:pressable>
                @endforeach
            </native:lazy-grid>
        </native:column>
    </native:bottom-sheet>

    {{-- 4-Reason Report a Problem Bottom Sheet --}}
    <native:bottom-sheet
        :visible="$reportSheetOpen"
        title="Report a problem"
        detents="medium,large"
        @dismiss="closeReportSheet">
        <native:scroll-view class="w-full">
            <native:column class="w-full px-4 pt-2 pb-6 gap-3.5">
                @if ($reportSubmitted)
                    <native:column class="w-full bg-theme-success/10 border border-theme-success/40 rounded-2xl p-5 items-center gap-3">
                        <native:icon :ios="Ios::CheckmarkCircleFill" :android="Android::CheckCircle" :size="28" class="text-theme-success" />
                        <native:text class="text-sm font-bold text-theme-on-surface text-center leading-snug">
                            Thanks. We got your report for Episode {{ $episodeNumber }}.
                        </native:text>
                        <native:button
                            variant="secondary"
                            size="md"
                            class="w-full"
                            @press="closeReportSheet"
                            a11y-label="Close report sheet">
                            Done
                        </native:button>
                    </native:column>
                @else
                    <native:text class="text-sm font-bold text-theme-on-surface">
                        What is wrong with Episode {{ $episodeNumber }}?
                    </native:text>

                    <native:column class="w-full gap-2">
                        @foreach ($reportReasons as $reasonKey => $reasonLabel)
                            @php
                                $isSelectedReason = $reportReason === $reasonKey;
                            @endphp
                            <native:pressable
                                native:key="report-reason-{{ $reasonKey }}"
                                @press="selectReportReason('{{ $reasonKey }}')"
                                a11y-label="{{ $reasonLabel }}"
                                class="w-full min-h-[46] px-3.5 py-2.5 rounded-xl border {{ $isSelectedReason ? 'bg-theme-primary/15 border-theme-primary' : 'bg-theme-surface border-theme-outline-variant' }}">
                                <native:row class="w-full items-center gap-3">
                                    <native:column class="w-[18] h-[18] rounded-full border items-center justify-center shrink-0 {{ $isSelectedReason ? 'border-theme-primary bg-theme-primary/20' : 'border-theme-muted' }}">
                                        @if ($isSelectedReason)
                                            <native:rect class="w-[8] h-[8] rounded-full bg-theme-primary" />
                                        @else
                                            <native:rect class="w-[8] h-[8] rounded-full bg-transparent" />
                                        @endif
                                    </native:column>

                                    <native:text class="flex-1 text-sm {{ $isSelectedReason ? 'font-bold text-white' : 'text-theme-on-surface-variant' }}">
                                        {{ $reasonLabel }}
                                    </native:text>
                                </native:row>
                            </native:pressable>
                        @endforeach
                    </native:column>

                    <native:column class="w-full gap-1.5">
                        <native:outlined-text-input
                            ref="report-note-input"
                            class="w-full"
                            placeholder="Add details (optional)"
                            multiline
                            :min-lines="2"
                            :max-lines="4"
                            :max-length="300"
                            native:model.debounce.300ms="reportNote"
                            @submit="submitReport"
                            a11y-label="Problem details"
                        />

                        <native:row class="w-full justify-end">
                            <native:text class="text-xs text-theme-muted">
                                {{ mb_strlen($reportNote) }}/300
                            </native:text>
                        </native:row>
                    </native:column>

                    @if ($reportError !== '')
                        <native:column class="w-full bg-theme-destructive/15 border border-theme-destructive/40 rounded-xl px-3.5 py-2.5">
                            <native:text class="text-xs font-semibold text-theme-destructive">
                                {{ $reportError }}
                            </native:text>
                        </native:column>
                    @endif

                    @if ($reportReason === '')
                        <native:text class="text-xs text-theme-muted text-center">
                            Select a reason above to send report
                        </native:text>
                    @endif

                    <native:button
                        ref="btn-submit-report"
                        variant="primary"
                        size="lg"
                        class="w-full"
                        :loading="$reportSending"
                        :disabled="$reportReason === '' || $reportSending"
                        @press="submitReport"
                        a11y-label="Send report">
                        Send report
                    </native:button>
                @endif
            </native:column>
        </native:scroll-view>
    </native:bottom-sheet>
</native:stack>
