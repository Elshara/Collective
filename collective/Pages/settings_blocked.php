<?php
namespace Collective;

return ['title' => 'Muted and blocked', 'about' => 'People whom I do not want to see', 'menu' => 'settings/mine', 'icon' => 'user-x', 'who' => ['member'], 'part' => 'settings', 'group' => 'People', 'order' => 22, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/settings' => t('Settings')];
    $person = Person::current();
    $boxes = [];
    foreach (['blocks' => ['Blocked', 'block', 'You do not see each other.'], 'mutes' => ['Muted', 'mute', 'You do not see what they post. They do not notice.']] as $relation => [$title, $action, $about]) {
        $people = array_filter(Idea::many(Link::targets($person->id, $relation, 500)));
        $boxes[] = Html::section(['class' => 'card'], Html::h2(t($title)), Html::p(t($about), ['class' => 'muted']), $people ? Html::ul(['class' => 'lines'], array_map(static fn ($one) => Html::li(['class' => 'line'], $one->avatar(), Html::div(['class' => 'grow'], Html::b($one->title), Html::div("@$one->name", ['class' => 'muted'])),
            Html::form(['method' => 'post', 'action' => "/do/$action"], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $one->id]), Html::input(['type' => 'hidden', 'name' => 'state', 'value' => 'off']), Html::button(t((string) Actions::get($action)->back), ['class' => 'small-button']))), $people)) : Html::p(t('Nobody'), ['class' => 'muted']));
    }
    return Html::join($boxes);
}];
