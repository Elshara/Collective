<?php
namespace Collective;

/** Ends e-mails of one sort. Mail programs send a POST by themselves; people press the button once more. */
return ['title' => 'No more e-mails like this', 'frame' => 'alone', 'open' => true, 'show' => static function (Page $page): ?Html {
    $page->isIndexed = false;
    $given = array_map(static fn ($value) => is_string($value) ? $value : '', $page->query) + ['of' => '', 'person' => '', 'key' => ''];
    $person = Thing::get((int) $given['person']);
    $type = Notices::find($given['of']);
    $isDaily = $given['of'] === 'daily';
    $title = $isDaily ? t('One e-mail a day with everything new') : t((string) $type?->title);
    if (! $person instanceof Person || ! $type && ! $isDaily || ! Crypto::verify("$given[of] $given[person]", 'unsubscribe', $given['key'])) { throw new Problem(t('This link does not work any more.'), '', 404); }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $own = (array) $person->notices;
        // One sort of notices, or all that come once a day
        foreach ($isDaily ? array_filter(Notices::names(), static fn ($name) => Notice::wants($person, $name)['mail'] === 'daily') : [$type->name] as $name) { $own[$name]['mail'] = 'never'; }
        if ($isDaily && ($own['mail'] ?? '') === 'daily') { $own['mail'] = 'never'; }
        $person->notices = $own;
        $person->save();
        return Html::section(['class' => 'card empty'], Icon::show('circle-check'), Html::p(t('You will not get such e-mails any more: {title}', ['title' => $title])), Html::p(Html::a(t('Choose what you hear about'), ['href' => '/settings/notices'])));
    }
    return Html::form(['method' => 'post', 'class' => 'card'], Html::p(t('You get these e-mails because of your account at {network}: {title}', ['network' => (string) Setting::get('name'), 'title' => $title])), Html::div(['class' => 'buttons'], Html::button(t('End them'), ['class' => 'main-button'])));
}];
