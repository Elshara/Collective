<?php
namespace Collective;

/** How a program or a terminal reads an idea, and does what its menu offers: /same?about=17. */
return ['title' => 'The same in a terminal or a program', 'who' => ['member'], 'frame' => 'full', 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    if (! empty($page->query['part'])) { $page->frame = 'bare'; }
    $person = Person::current();
    $idea = Idea::get((int) ($page->query['about'] ?? 0));
    if (! $idea || ! $person->sees($idea)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    if (! $person->may('make_key')) { throw new Problem(t('Those who manage the network have not allowed you to use keys.'), '', 403); }
    $isServer = in_array('administrator', $person->rank(), true);
    $offers = array_filter(Action::offers($idea, $person), static fn ($action) => ! $action->inPerson && ($action->can('do') || $action->relation));
    $both = static fn (string $request, string $command) => [Api::copied($request, t('The request'), t('Copy the request')), $isServer ? Api::copied("php collective.php $command", t('The command'), t('Copy the command')) : null];
    return Html::join([$page->frame === 'bare' ? Html::h2($page->title) : null, Html::p(t('About: {title}', ['title' => $idea->headline(100)]), ['class' => 'muted']),
        Html::p(t('A program needs a key of yours:'), ' ', Html::a(t('My keys'), ['href' => '/settings/keys'])),
        Html::h3(t('Read it')), $both(Api::request("/$idea->id"), (string) $idea->id),
        $offers ? Html::h3(t('Do something with it')) : null, $offers ? Html::p(t('Put the name of the action in the place of “{name}”. Its form says what it asks.', ['name' => strtr((string) array_key_first($offers), '_', '-')])) : null,
        $offers ? $both(Api::request('/do/' . array_key_first($offers), ['about' => $idea->id]), Command::spoken((string) array_key_first($offers), [$idea->id])) : null,
        $offers ? Html::ul(['class' => 'names'], array_map(static fn ($name, $action) => Html::li(Html::code(strtr((string) $name, '_', '-')), ' ', $action->called('Do', [], $idea)), array_keys($offers), $offers)) : null]);
}];
