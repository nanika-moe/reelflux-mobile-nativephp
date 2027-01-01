<?php

namespace App\NativeLayouts;

use App\Icons\Android;
use App\Icons\Ios;
use Native\Mobile\Edge\Layouts\Builders\Tab;
use Native\Mobile\Edge\Layouts\Builders\TabBar;
use Native\Mobile\Edge\Layouts\NativeLayout;
use Native\Mobile\Edge\NativeComponent;

class MainTabsLayout extends NativeLayout
{
    public function tabBar(NativeComponent $screen): ?TabBar
    {
        return TabBar::make()
            ->dark()
            ->minimizeOnScroll()
            ->edgeBlur('hard')
            ->activeColor(theme('primary'))
            ->textColor(theme('on-surface-variant'))
            ->backgroundColor(theme('surface'))
            ->add(Tab::link('Home', '/', icon: 'home')->ref('tab-home'))
            ->add(Tab::link('Search', '/search', icon: 'search')->ref('tab-search'))
            ->add(Tab::link('Diary', '/archive', ios: Ios::BookClosed, android: Android::AutoStories)->ref('tab-archive'))
            ->add(Tab::link('Account', '/account', ios: Ios::PersonCropCircle, android: Android::AccountCircle)->ref('tab-account'));
    }
}
