<?php
namespace Collective;

/** What somebody can add: they write or drop anything, and put it on the page that is open, save it as one of the formats of this network, or as something of their own. What they have begun comes first. */
return ['title' => 'Add', 'ask' => 'What do you want to add?', 'about' => 'Write or drop anything, and save it as what you like', 'icon' => 'plus', 'pops' => true, 'opens' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    if (! $person->id) {
        // Visitors choose what it shall be, answer one question after the other, and say in the end who they are
        $formats = array_filter(Kind::offered(), static fn ($kind) => Action::begins(Actions::get('publish'), $kind->name));
        if (! $formats) { throw new Problem(t('Please sign in first.'), '', 401); }
        return Menu::panel($page, Menu::entries(array_map(static fn ($kind) => ['title' => $kind->called('One'), 'address' => "/do/publish?kind=$kind->name", 'icon' => $kind->icon, 'says' => Kind::about($kind), 'asks' => true], array_values($formats))));
    }
    $path = rawurldecode((string) parse_url(Menu::of($page), PHP_URL_PATH));
    $here = $path === '' ? null : Page::find($path);
    $place = Menu::about($page);
    // On a page, what is added can stand there: also on the first one, as long as it is blank
    $onto = $path === '/' ? Home::canvas($person) : ($place?->kind === 'page' && $person->may('fill', $place) ? $place : null);
    $pieces = $onto ? array_filter(Kind::pieces(), static fn ($kind) => $person->may('publish', $kind->name)) : [];
    // Whoever is in a space or an album adds something there
    if ($place && ($place instanceof Person || $place->word()->group === 'building' || ! ($place->word()->holds || $place instanceof Space) || ! $person->may('fill', $place))) { $place = null; }
    $offered = Kind::offered($place);
    $formats = array_filter($offered, static fn ($kind) => $person->may('publish', Idea::make($kind->name, ['place' => (int) $place?->id], $person)));
    $mayBuild = ! $place && $person->may('shape');
    $builds = $mayBuild ? array_filter([Kinds::get('page'), Kinds::get('view'), Kinds::get('action')], static fn ($kind) => $person->may('publish', $kind->name)) : [];
    if (! $formats && ! $mayBuild && ! $pieces) { return Menu::panel($page, Html::p($offered ? t('You are not allowed to post this.') : t('Nothing can be added yet: this network is still being built.'))); }
    $way = static fn (string $name, string $value, string $icon, string $title, string $says = '') => Html::li(Html::button(['class' => 'way', 'name' => $name, 'value' => $value, 'data-format' => $name === 'kind' ? $value : null], Icon::show($icon), Html::span(Html::b($title), $says === '' ? null : [' ', Html::small($says)])));
    // Whoever comes from the list of events probably wants to add one
    $first = $here?->word->name === 'kind' ? (string) $here->rest[0] : '';
    // A button stands on each idea of some formats: probably of the one that is open
    $on = $first ?: (string) $here?->idea?->kind;
    $on = isset((Kind::offered() + ['person' => 1])[$on]) ? Kinds::get($on) : null;
    if (isset($formats[$first])) { $formats = [$first => $formats[$first]] + $formats; }
    $templates = array_filter(Template::all($person), static fn ($one) => $one['idea'] && isset($formats[$one['kind']->name]));
    // What is not finished yet
    $kinds = [...array_keys($offered), ...array_map(static fn ($kind) => $kind->name, array_values($builds))];
    $begun = $kinds ? array_map(static fn ($draft) => ['title' => t('Go on with “{title}”', ['title' => $draft->headline(50)]), 'address' => "/do/edit?about=$draft->id", 'icon' => $draft->word()->icon, 'says' => $draft->word()->called('One'), 'asks' => true], array_values(Find::kind($kinds, ['person' => $person->id, 'states' => ['draft'], 'sort' => 'active'], $person)->ideas(3))) : [];
    foreach (array_slice(Wizard::waiting($person), 0, 2) as $one) { $begun[] = ['title' => t('Go on with “{title}”', ['title' => $one['title']]), 'address' => "/do/$one[action]?walk=$one[code]", 'icon' => Actions::get($one['action'])->icon, 'says' => t('what you have said so far is kept'), 'asks' => true]; }
    return Menu::panel($page, $begun && $page->frame !== 'bare' ? Menu::entries($begun) : null, Html::form(['method' => 'post', 'action' => '/do/build', 'enctype' => 'multipart/form-data', 'class' => $page->frame === 'bare' ? 'adds' : 'card adds', 'data-does' => 'act formats'],
        Html::input(['type' => 'hidden', 'name' => 'add', 'value' => '1']), $on && $builds ? Html::input(['type' => 'hidden', 'name' => 'on', 'value' => $on->name]) : null, $pieces ? Html::input(['type' => 'hidden', 'name' => 'page', 'value' => $onto->id ?: 'first']) : null, $place ? [Html::input(['type' => 'hidden', 'name' => 'place', 'value' => $place->id]), Html::p(t('It goes here: {place}', ['place' => $place->headline(60)]), ['class' => 'muted'])] : null,
        (new Field('words', ['type' => 'plain', 'title' => 'Write or paste anything', 'help' => 'A thought, a list, a link, a date', 'rows' => 4, 'most' => 200000]))->row(is_string($page->query['words'] ?? null) ? $page->query['words'] : ''),
        $person->may('add_file') ? (new Field('files', ['type' => 'files', 'title' => 'Pictures and files', 'many' => true, 'most' => 40]))->row() : null,
        Html::details(['class' => 'save-as', 'open' => $page->frame !== 'bare' || isset($page->query['words'])], Html::summary(['class' => 'button main-button'], Icon::show('save'), t('Save as …')),
            $pieces ? [Html::h3(t('On this page'), ['class' => 'group-title']), Html::ul(['class' => 'ways'], array_map(static fn ($kind) => $way('onto', $kind->name, (string) $kind->icon, $kind->called('One'), Kind::about($kind)), array_values($pieces)))] : null,
            $pieces && $formats ? Html::h3(t('As something of its own'), ['class' => 'group-title']) : null,
            $formats ? Html::ul(['class' => 'ways', 'data-formats' => true], array_map(static fn ($kind) => $way('kind', $kind->name, (string) $kind->icon, $kind->called('One'), Kind::about($kind)), array_values($formats))) : null,
            $templates ? [Html::h3(t('My templates'), ['class' => 'group-title']), Html::ul(['class' => 'ways'], array_map(static fn ($one) => $way('template', $one['name'], (string) $one['icon'], $one['title'], $one['kind']->called('One')), array_values($templates)))] : null,
            $mayBuild ? [Html::h3(t('To build with'), ['class' => 'group-title']), Html::ul(['class' => 'ways'], $way('own', '1', 'shapes', t('Something of my own'), t('a new format: a few questions, and everybody can use it')),
                array_map(static fn ($kind) => $way('kind', $kind->name, (string) $kind->icon, $kind->called('One'), $kind->name === 'action' ? ($on ? t('on each of these: {ideas}', ['ideas' => $on->called('Section')]) : t('on each idea of the formats that you choose')) : ($pieces ? t('with an address of its own') : Kind::about($kind))), array_values($builds)))] : null)),
        $begun && $page->frame === 'bare' ? Menu::entries($begun, t('Not finished yet')) : null,
        ($holder = $place ?? $onto)?->id && Action::fits(Actions::get('attach'), $holder, $person) ? Menu::besides([t($place ? 'Something that you have already' : 'Put something here that exists already') => "/do/attach?about=$holder->id"]) : null);
}];
