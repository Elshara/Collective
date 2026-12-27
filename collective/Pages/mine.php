<?php
namespace Collective;

/** What the button "Manage" opens: what somebody has saved, by what it is. Each leads to a list in which it can be changed; "View" says how that list looks. */
return ['title' => 'Manage', 'about' => 'Choose what you want to change', 'icon' => 'layers', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $used = Kind::used();
    $rows = Db::all('SELECT kind, state, COUNT(*) AS n FROM {idea} WHERE person = ? AND parent = 0 AND state <> \'deleted\' AND kind IN (' . Db::marks(array_keys($used)) . ') GROUP BY kind, state', [$person->id, ...array_keys($used)]);
    $counts = [];
    $drafts = 0;
    foreach ($rows as $row) { $counts[$row['kind']] = ($counts[$row['kind']] ?? 0) + (int) $row['n']; if ($row['state'] === 'draft') { $drafts += (int) $row['n']; } }
    $templates = count(array_filter(Template::all($person), static fn ($one) => $one['idea']?->person === $person->id));
    $tiles = [$drafts ? ['/me?states%5B%5D=draft', t('Not finished yet'), 'pencil', Text::number($drafts)] : null, $counts ? ['/me', t('Everything of mine'), 'layers', Text::number(array_sum($counts))] : null];
    foreach ($counts as $name => $n) { $tiles[] = ["/me?kinds%5B%5D=$name", $used[$name]->called('Section'), $used[$name]->icon, Text::number($n)]; }
    if ($templates) { $tiles[] = ['/me?tab=built', t('My templates'), 'layout-template', Text::number($templates)]; }
    if (array_intersect(['moderator'], $person->rank())) { $tiles[] = ['/manage/content', t('What others have made'), 'users', t('all of it')]; $tiles[] = ['/manage/people', Kinds::get('person')->called('Section'), 'user', t('members and guests')]; }
    $forget = static fn (string $what, string $address, string $title) => Html::form(['method' => 'post', 'action' => '/do/forget_view', 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'what', 'value' => $what]), Html::input(['type' => 'hidden', 'name' => 'address', 'value' => $address]), Html::button(Icon::show('x'), ['class' => 'plain round', 'aria-label' => t('Take away: {what}', ['what' => $title])]));
    $line = static fn (string $address, string $title, string $says, Html $button) => Html::li(['class' => 'line'], Html::div(['class' => 'grow'], Html::a($title, ['href' => $address, 'class' => 'title']), Html::div($says, ['class' => 'muted'])), $button);
    $views = $person->starts ? [$line((string) $person->starts, t('What I see first'), t('on the home page'), $forget('start', '', t('What I see first')))] : [];
    foreach ((array) $person->shortcuts as $one) { $views[] = $line($one['address'], $one['title'], t('a shortcut'), $forget('shortcut', $one['address'], $one['title'])); }
    foreach ((array) $person->usual as $path => $chosen) { $title = (string) (View::at($path)?->facts['title'] ?? $path); $views[] = $line($path, $title, t('shown as I like it'), $forget('usual', $path, $title)); }
    $tiles = array_filter($tiles);
    return Talk::pop($page, $tiles ? Talk::tiles($tiles) : Html::p(t('You have not saved anything yet. “Add” is the way to begin.')),
        Html::details(['class' => 'more'], Html::summary(t('More to choose')), $views ? Html::section(Html::h3(t('How I look at things'), ['class' => 'group-title']), Html::ul(['class' => 'lines'], $views)) : null,
            Talk::tiles([['/me?tab=answers', t('My answers'), 'message-circle'], ['/me?tab=liked', t('Liked'), 'heart'], ['/me?tab=saved', t('Saved'), 'bookmark'], ['/me?tab=history', t('What I have done'), 'history', t('and take it back')], ['/import', t('Import'), 'upload'], ['/export', t('Export'), 'download']])));
}];
