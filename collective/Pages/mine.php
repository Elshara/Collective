<?php
namespace Collective;

/** What the button "Manage" opens: everything that somebody has saved, and next to each sort of it the way to change what it is able to do. */
return ['title' => 'Manage', 'about' => 'What you have saved, and what it is able to do', 'icon' => 'layers', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $drafts = array_map(static fn ($one) => ["/say?draft=$one->id", $one->headline(50), $one->word()->icon, $one->word()->called('One')], array_values(Find::kind(array_keys(Kind::used()), ['person' => $person->id, 'states' => ['draft'], 'sort' => 'active'], $person)->ideas(6)));
    $counts = Db::pairs('SELECT kind, COUNT(*) FROM {idea} WHERE person = ? AND parent = 0 AND state <> \'deleted\' AND kind IN (' . Db::marks(array_keys(Kind::used())) . ') GROUP BY kind', [$person->id, ...array_keys(Kind::used())]);
    $mayChange = $person->may('change_kind');
    $line = static fn (string $address, string $icon, string $title, string $says, ?Html $button = null) => Html::li(['class' => 'line', 'data-sieved' => 'one'], Icon::show($icon), Html::div(['class' => 'grow'], Html::a($title, ['href' => $address, 'class' => 'title']), $says === '' ? null : Html::div($says, ['class' => 'muted'])), $button);
    $able = static fn (Word $kind) => $mayChange ? Html::a(['href' => "/do/change_kind?kind=$kind->name", 'class' => 'button small-button', 'data-does' => 'ask', 'aria-label' => t('What {ideas} can do', ['ideas' => $kind->called('many')])], Icon::show('settings-2'), t('What it can do')) : null;
    $made = $rest = [];
    foreach (Kind::used() as $name => $kind) {
        $n = (int) ($counts[$name] ?? 0);
        $row = $line($n ? "/me?kinds%5B%5D=$name" : "/$kind->address", (string) $kind->icon, $kind->called('Section'), $n ? Text::number($n) : t('none yet'), $able($kind));
        if ($n) { $made[] = $row; } else { $rest[] = $row; }
    }
    $templates = array_map(static fn ($one) => [$one['idea']->url(), $one['title'], $one['icon'], $one['kind']->called('One')], array_values(array_filter(Template::all($person), static fn ($one) => $one['idea']?->person === $person->id)));
    $forget = static fn (string $what, string $address, string $title) => Html::form(['method' => 'post', 'action' => '/do/forget_view', 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'what', 'value' => $what]), Html::input(['type' => 'hidden', 'name' => 'address', 'value' => $address]), Html::button(Icon::show('x'), ['class' => 'plain round', 'aria-label' => t('Take away: {what}', ['what' => $title])]));
    $views = [];
    if ($person->starts) { $views[] = $line((string) $person->starts, 'home', t('What I see first'), (string) $person->starts, $forget('start', '', t('What I see first'))); }
    foreach ((array) $person->shortcuts as $one) { $views[] = $line($one['address'], $one['icon'] ?? 'list-filter', $one['title'], t('a shortcut'), $forget('shortcut', $one['address'], $one['title'])); }
    foreach ((array) $person->usual as $path => $chosen) { $title = (string) (View::at($path)?->facts['title'] ?? $path); $views[] = $line($path, 'eye', $title, t('always shown as I like it'), $forget('usual', $path, $title)); }
    $of = static fn (string $title, array $lines) => $lines ? Html::section(['data-sieved' => 'group'], Html::h3($title, ['class' => 'group-title']), Html::ul(['class' => 'lines'], $lines)) : null;
    $moderates = array_intersect(['moderator'], $person->rank());
    return Talk::pop($page, Html::div(['data-does' => 'sieve'],
        Html::label(['class' => 'sieve', 'data-only' => 'with-script', 'hidden' => true], Html::span(t('What are you looking for?'), ['class' => 'only-heard']), Html::input(['type' => 'search', 'placeholder' => t('What are you looking for?')])),
        Talk::tiles($drafts, t('Not finished yet')),
        $of(t('What I have made'), $made),
        Talk::tiles($templates, t('My templates')),
        $of(t('How I look at things'), $views),
        Talk::tiles([['/me', t('Everything in one table'), 'layout-dashboard', t('change many things at once')], ['/me?tab=answers', t('My answers'), 'message-circle'], ['/me?tab=liked', t('Liked'), 'heart'], ['/me?tab=saved', t('Saved'), 'bookmark'], ['/me?tab=history', t('What I have done'), 'history', t('and take it back')], ['/import', t('Import'), 'upload'], ['/export', t('Export'), 'download']], t('All of mine')),
        $moderates ? Talk::tiles([...array_map(static fn ($address, $word) => [$address, t((string) $word->title), (string) $word->icon, t((string) $word->about)], array_keys($of2 = array_filter(array_merge(...array_values(Page::parts('manage'))), static fn ($word) => $word->level === 'contents')), $of2)], t('What others have made')) : null,
        $mayChange && $rest ? Html::details(['class' => 'more'], Html::summary(t('Everything else that can be saved here')), Html::ul(['class' => 'lines'], $rest)) : null));
}];
