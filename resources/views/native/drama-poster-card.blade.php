@use('App\Icons\Android')
@use('App\Icons\Ios')

<native:pressable
    @press="open"
    :a11y-label="$displayTitle"
    class="w-full"
>
    <native:column class="w-full gap-2">
        <native:stack class="w-full aspect-[2/3] rounded-xl overflow-hidden bg-theme-surface-variant border border-theme-outline-variant">
            @if ($poster !== '')
                <native:image
                    :src="$poster"
                    fit="cover"
                    class="w-full h-full"
                    :alt="$displayTitle"
                />
            @else
                <native:column class="w-full h-full items-center justify-center bg-theme-surface">
                    <native:icon :ios="Ios::Film" :android="Android::Movie" :size="24" class="text-theme-muted" />
                </native:column>
            @endif

            @if ($formattedRating !== null)
                <native:row class="absolute top-2 left-2 items-center gap-1 px-2 py-1 rounded-lg bg-black/85">
                    <native:icon :ios="Ios::StarFill" :android="Android::Star" :size="11" color="#FFBF47" />
                    <native:text class="text-[11] font-bold text-white" max-lines="1">
                        {{ $formattedRating }}
                    </native:text>
                </native:row>
            @endif
        </native:stack>

        <native:column class="w-full gap-0.5">
            <native:text class="text-[14] font-bold text-theme-on-surface leading-snug" max-lines="2">
                {{ $displayTitle }}
            </native:text>

            @if ($episodesCount > 0 || $displayLanguage !== null)
                <native:row class="items-center gap-1.5">
                    @if ($episodesCount > 0)
                        <native:text class="text-[12] text-theme-on-surface-variant" max-lines="1">
                            {{ $episodesCount === 1 ? '1 episode' : $episodesCount.' episodes' }}
                        </native:text>
                    @endif

                    @if ($displayLanguage !== null)
                        @if ($episodesCount > 0)
                            <native:text class="text-[12] text-theme-muted" max-lines="1">·</native:text>
                        @endif
                        <native:text class="text-[12] text-theme-on-surface-variant" max-lines="1">
                            {{ $displayLanguage }}
                        </native:text>
                    @endif
                </native:row>
            @endif
        </native:column>
    </native:column>
</native:pressable>
