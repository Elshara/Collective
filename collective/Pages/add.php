<?php
namespace Collective;

/** What the button "Add" opens: first the contents, then, at the button "Save as", what they shall become: a format, a template, or something of one's own. */
return ['title' => 'Add', 'ask' => 'What do you want to add?', 'about' => 'Write or drop anything, and save it as what you like', 'icon' => 'plus', 'pops' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    if (! $person->id) {
        // Visitors choose what it shall be, answer one question after the other, and say in the end who they are
        $formats = array_filter(Kind::used(), static fn ($kind) => Action::begins(Actions::get('publish'), $kind->name));
        if (! $formats) { throw new Problem(t('Please sign in first.'), '', 401); }
        return Talk::pop($page, Talk::tiles(array_map(static fn ($kind) => ["/do/publish?kind=$kind->name", $kind->called('One'), $kind->icon, Text::excerpt(htmlspecialchars(t((string) $kind->about)), 70), true], array_values($formats))));
    }
    $of = Page::back(is_string($page->query['of'] ?? null) ? $page->query['of'] : '', '');
    // Whoever is in a space or an album adds something there
    $place = $of === '' ? null : Page::find(rawurldecode((string) parse_url($of, PHP_URL_PATH)))?->idea;
    if ($place && ($place instanceof Person || ! ($place->word()->holds || $place instanceof Space) || ! $person->may('fill', $place))) { $place = null; }
    $used = Kind::used($place);
    $shelf = ! $place && $person->may('switch_kind') ? Kind::library() : [];
    $formats = array_filter($used + ($place || ! $used ? [] : ['space' => Kinds::get('space')]), static fn ($kind) => $person->may('publish', Idea::make($kind->name, ['place' => (int) $place?->id], $person)));
    if (! $formats && ! $shelf) { return Talk::pop($page, Html::p($used ? t('You are not allowed to post this.') : t('Nothing can be added yet: this network is still being built.'))); }
    $way = static fn (string $name, string $value, string $icon, string $title, string $says = '') => Html::li(Html::button(['class' => 'way', 'name' => $name, 'value' => $value, 'data-format' => $name === 'kind' ? $value : null], Icon::show($icon), Html::span(Html::b($title), $says === '' ? null : [' ', Html::small($says)])));
    // Whoever comes from the list of events probably wants to add one
    $here = $of === '' ? null : Page::find(rawurldecode((string) parse_url($of, PHP_URL_PATH)));
    $first = $here?->word->name === 'kind' ? (string) $here->rest[0] : '';
    if (isset($formats[$first])) { $formats = [$first => $formats[$first]] + $formats; }
    $templates = array_filter(Template::all($person), static fn ($one) => $one['idea'] && isset($formats[$one['kind']->name]));
    $attach = $place && Action::fits(Actions::get('attach'), $place, $person) ? Talk::besides([t('Something that you have already') => "/do/attach?about=$place->id"]) : null;
    return Talk::pop($page, Html::form(['method' => 'post', 'action' => '/do/build', 'enctype' => 'multipart/form-data', 'class' => $page->frame === 'bare' ? 'adds' : 'card adds', 'data-does' => 'act formats'],
        Html::input(['type' => 'hidden', 'name' => 'add', 'value' => '1']), $place ? [Html::input(['type' => 'hidden', 'name' => 'place', 'value' => $place->id]), Html::p(t('It goes here: {place}', ['place' => $place->headline(60)]), ['class' => 'muted'])] : null,
        (new Field('words', ['type' => 'plain', 'title' => 'Write or paste anything', 'help' => 'A thought, a list, a link, a date', 'rows' => 6, 'most' => 200000]))->row(is_string($page->query['words'] ?? null) ? $page->query['words'] : ''),
        $person->may('add_file') ? (new Field('files', ['type' => 'files', 'title' => 'Pictures and files', 'many' => true, 'most' => 40]))->row() : null,
        Html::details(['class' => 'save-as', 'open' => $page->frame !== 'bare' || isset($page->query['words'])], Html::summary(['class' => 'button main-button'], Icon::show('save'), t('Save as …')),
            $formats ? Html::ul(['class' => 'talk-ways', 'data-formats' => true], array_map(static fn ($kind) => $way('kind', $kind->name, (string) $kind->icon, $kind->called('One'), Text::excerpt(htmlspecialchars(t((string) $kind->about)), 70)), array_values($formats))) : null,
            $templates ? [Html::h3(t('My templates'), ['class' => 'group-title']), Html::ul(['class' => 'talk-ways'], array_map(static fn ($one) => $way('template', $one['name'], (string) $one['icon'], $one['title'], $one['kind']->called('One')), array_values($templates)))] : null,
            $person->may('shape') ? Html::ul(['class' => 'talk-ways own'], $way('own', '1', 'shapes', t('Something of my own'), t('A new format: a few sentences with blanks, and everybody can use it'))) : null,
            $shelf ? Html::details(['class' => 'more', 'open' => ! $formats], Html::summary(t('Ready-made ones')), Html::ul(['class' => 'talk-ways'], array_map(static fn ($kind) => $way('kind', $kind->name, (string) $kind->icon, $kind->called('One'), Text::excerpt(htmlspecialchars(t((string) $kind->about)), 70)), array_values($shelf)))) : null)), $attach);
}];
