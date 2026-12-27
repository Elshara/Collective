<?php
namespace Collective;

/**
 * Shows the version of the program, what is new in it, and a button for getting the newest one.
 *
 *     Person::current(olivia());
 *     $html = (string) Version::shown();
 *     [str_contains($html, COLLECTIVE_VERSION), str_contains($html, '/manage/news'), str_contains($html, '/do/update')]  →  [true, true, false]
 */
return function (): Html {
    [$source, $state] = Fetch::origin(NF_APP_BASE);
    $how = (string) Setting::get('updates');
    return Html::section(['class' => 'card', 'id' => 'version'], Html::h2(t('Version')),
        Html::p(t('This is version {version}.', ['version' => COLLECTIVE_VERSION]), ' ', Html::a(t('What is new'), ['href' => '/manage/news'])),
        $source === '' ? Html::p(t('The program was uploaded, so new versions have to be uploaded as well.'), ['class' => 'muted']) : [
            Html::p($how === 'soon' ? t('New versions come by themselves, within a few minutes.') : ($how === 'ask' ? t('You are told when there is a new one.') : t('Nobody looks for new ones.')), ' ', Html::a(t('Change this'), ['href' => '/manage/settings'])),
            Html::div(['class' => 'buttons'], Html::form(['method' => 'post', 'action' => '/do/update', 'data-does' => 'act'], Html::button(t('Get the newest version')))),
        ]);
};
