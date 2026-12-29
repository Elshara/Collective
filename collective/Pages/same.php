<?php
namespace Collective;

/** How a program or a terminal reads what is open, and does what its menu offers: /same?about=17 for an idea, /same?of=/photos for a page. */
return ['title' => 'The same in a terminal or a program', 'who' => ['member'], 'frame' => 'full', 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    if (! empty($page->query['part'])) { $page->frame = 'bare'; }
    $person = Person::current();
    if (! $person->may('make_key')) { throw new Problem(t('Those who manage the network have not allowed you to use keys.'), '', 403); }
    $isServer = in_array('administrator', $person->rank(), true);
    $both = static fn (string $request, string $command) => [Api::copied($request, t('The request'), t('Copy the request')), $isServer ? Api::copied("php collective.php $command", t('The command'), t('Copy the command')) : null];
    $head = static fn (string $title) => [$page->frame === 'bare' ? Html::h2($page->title) : null, Html::p(t('About: {title}', ['title' => $title]), ['class' => 'muted']), Html::p(t('A program needs a key of yours:'), ' ', Html::a(t('My keys'), ['href' => '/settings/keys']))];
    if (empty($page->query['about'])) {
        $of = Page::back(is_string($page->query['of'] ?? null) ? $page->query['of'] : '', '');
        $menu = Menu::at($of !== '' && Page::opens($of) ? $of : '/');
        [$path, $values] = [rawurldecode((string) parse_url($menu->of, PHP_URL_PATH)), []];
        parse_str((string) parse_url($menu->of, PHP_URL_QUERY), $values);
        return Html::join([$head($path === '/' ? (string) Setting::get('name') : (string) ($menu->kind()?->called('Section') ?? $menu->page->title)),
            Html::h3(t('Read it')), $path === '/' ? $both(Api::request(''), 'help') : $both(Api::request($menu->of), Command::spoken(trim($path, '/'), [], $values)),
            Html::p(t('All that a program can ask for, and how:'), ' ', Html::a('/api', ['href' => '/api']))]);
    }
    $idea = Idea::get((int) $page->query['about']);
    if (! $idea || ! $person->sees($idea)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    $offers = array_filter(Action::offers($idea, $person), static fn ($action) => ! $action->inPerson && ($action->can('do') || $action->relation));
    return Html::join([$head($idea->headline(100)),
        Html::h3(t('Read it')), $both(Api::request("/$idea->id"), (string) $idea->id),
        $offers ? Html::h3(t('Do something with it')) : null, $offers ? Html::p(t('Put the name of the action in the place of “{name}”. Its form says what it asks.', ['name' => strtr((string) array_key_first($offers), '_', '-')])) : null,
        $offers ? $both(Api::request('/do/' . array_key_first($offers), ['about' => $idea->id]), Command::spoken((string) array_key_first($offers), [$idea->id])) : null,
        $offers ? Html::ul(['class' => 'names'], array_map(static fn ($name, $action) => Html::li(Html::code(strtr((string) $name, '_', '-')), ' ', $action->called('Do', [], $idea)), array_keys($offers), $offers)) : null]);
}];
