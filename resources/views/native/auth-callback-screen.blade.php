@use('App\Icons\Android')
@use('App\Icons\Ios')

<native:top-bar title="Google Sign-In" :show-navigation-icon="false" />

<native:column class="w-full h-full bg-theme-background items-center justify-center px-4 pb-[72]">
    <native:column class="w-full bg-theme-surface border border-theme-outline-variant rounded-2xl p-6 items-center gap-4">
        @if ($status === 'processing')
            <native:activity-indicator size="lg" />

            <native:column class="w-full items-center gap-2">
                <native:text class="text-lg font-bold text-theme-on-surface text-center">
                    Finishing sign-in
                </native:text>
                <native:text class="text-sm text-theme-on-surface-variant text-center leading-snug">
                    Verifying your Google account and syncing your watch diary.
                </native:text>
            </native:column>
        @else
            @if ($cancelled)
                <native:column class="w-[56] h-[56] rounded-2xl bg-theme-primary/15 border border-theme-primary/40 items-center justify-center">
                    <native:icon :ios="Ios::InfoCircle" :android="Android::Info" :size="26" class="text-theme-primary" />
                </native:column>
            @else
                <native:column class="w-[56] h-[56] rounded-2xl bg-theme-destructive/15 border border-theme-destructive/40 items-center justify-center">
                    <native:icon :ios="Ios::ExclamationmarkTriangle" :android="Android::Warning" :size="26" class="text-theme-destructive" />
                </native:column>
            @endif

            <native:column class="w-full items-center gap-2">
                <native:text class="text-lg font-bold text-theme-on-surface text-center">
                    {{ $cancelled ? 'Sign-in cancelled' : 'Sign-in failed' }}
                </native:text>
                <native:text class="text-sm text-theme-on-surface-variant text-center leading-snug">
                    {{ $errorMessage }}
                </native:text>
            </native:column>

            <native:column class="w-full gap-2.5 pt-2">
                <native:button
                    variant="primary"
                    size="lg"
                    class="w-full"
                    :ios-icon="Ios::ArrowClockwise"
                    :android-icon="Android::Refresh"
                    @press="signInWithGoogle"
                    a11y-label="Try signing in again">
                    Try again
                </native:button>
                <native:button
                    variant="secondary"
                    size="lg"
                    class="w-full"
                    @press="backToAccount"
                    a11y-label="Back to Account">
                    Back to Account
                </native:button>
            </native:column>
        @endif
    </native:column>
</native:column>
