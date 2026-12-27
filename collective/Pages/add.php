<?php
namespace Collective;

/** What the button "Add" opens: first the contents, then, at the button "Save as", what they shall become: a format, a template, or something of one's own. */
return ['title' => 'Add', 'about' => 'Write or drop anything, and save it as what you like', 'icon' => 'plus', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $of = Page::back(is_string($page->query['of'] ?? null) ? $page->query['of'] : '', '');
    // Whoever is in a space or an album adds something there
    $place = $of === '' ? null : Page::find(rawurldecode((string) parse_url($of, PHP_URL_PATH)))?->idea;
    if ($place && ($place instanceof Person || ! ($place->word()->holds || $place instanceof Space) || ! $person->may('fill', $place))) { $place = null; }
    $formats = array_filter(Kind::used($place) + ($place ? [] : ['space' => Kinds::get('space')]), static fn ($kind) => $person->may('publish', Idea::make($kind->name, ['place' => (int) $place?->id], $person)));
    if (! $formats) { throw new Problem(t('You are not allowed to post this.'), '', 403); }
    $way = static fn (string $name, string $value, string $icon, string $title, string $says = '') => Html::li(Html::button(['class' => 'way', 'name' => $name, 'value' => $value, 'data-format' => $name === 'kind' ? $value : null], Icon::show($icon), Html::span(Html::b($title), $says === '' ? null : [' ', Html::small($says)])));
    $templates = array_filter(Template::all($person), static fn ($one) => $one['idea'] && isset($formats[$one['kind']->name]));
    return Talk::pop($page, Html::form(['method' => 'post', 'action' => '/do/build', 'enctype' => 'multipart/form-data', 'class' => $page->frame === 'bare' ? 'adds' : 'card adds', 'data-does' => 'act formats'],
        Html::input(['type' => 'hidden', 'name' => 'add', 'value' => '1']), $place ? [Html::input(['type' => 'hidden', 'name' => 'place', 'value' => $place->id]), Html::p(t('It goes here: {place}', ['place' => $place->headline(60)]), ['class' => 'muted'])] : null,
        (new Field('words', ['type' => 'plain', 'title' => 'What do you want to add?', 'help' => 'Write or paste anything: a thought, a list, a link, a date', 'rows' => 6, 'most' => 200000]))->row(is_string($page->query['words'] ?? null) ? $page->query['words'] : ''),
        $person->may('add_file') ? (new Field('files', ['type' => 'files', 'title' => 'Pictures and files', 'many' => true, 'most' => 40]))->row() : null,
        Html::details(['class' => 'save-as', 'open' => $page->frame !== 'bare' || isset($page->query['words'])], Html::summary(['class' => 'button main-button'], Icon::show('save'), t('Save as …')),
            Html::ul(['class' => 'talk-ways', 'data-formats' => true], array_map(static fn ($kind) => $way('kind', $kind->name, (string) $kind->icon, $kind->called('One'), Text::excerpt(htmlspecialchars(t((string) $kind->about)), 70)), array_values($formats))),
            $templates ? [Html::h3(t('My templates'), ['class' => 'group-title']), Html::ul(['class' => 'talk-ways'], array_map(static fn ($one) => $way('template', $one['name'], (string) $one['icon'], $one['title'], $one['kind']->called('One')), array_values($templates)))] : null,
            $person->may('make_format') ? [Html::h3(t('Something of my own'), ['class' => 'group-title']), Html::ul(['class' => 'talk-ways'], $way('own', '1', 'shapes', t('A new format'), t('You answer four questions, and from then on everybody can use it')))] : null)));
}];
