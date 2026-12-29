<?php
namespace Collective;

return ['title' => 'Roles', 'doors' => ['' => ['All roles', 'list']], 'about' => 'Groups of people with the same permissions', 'icon' => 'award', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'People', 'order' => 21, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $page->buttons = [Html::a(['href' => '/do/publish?kind=role', 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('plus'), t('New role'))];
    $count = static fn (string $name) => match ($name) {
        'visitor' => null, 'member' => (int) Db::value('SELECT COUNT(*) FROM {idea} WHERE kind = \'person\' AND origin = \'\' AND state = \'public\''),
        'moderator', 'administrator' => (int) Db::value('SELECT COUNT(*) FROM {idea_value} v JOIN {idea} t ON t.id = v.idea WHERE t.kind = \'person\' AND v.field = \'role\' AND v.text = ?', [$name]),
        default => (int) Db::value('SELECT COUNT(*) FROM {idea_value} v JOIN {idea} t ON t.id = v.idea WHERE t.kind = \'person\' AND v.field = \'groups\' AND v.text = ?', [$name]),
    };
    $made = [];
    foreach (Find::kind('role', ['states' => ['public']])->ideas(200) as $idea) { $made[$idea->name ?: Text::slug($idea->title)] = $idea; }
    $general = $relative = [];
    foreach (Rule::roles() as $name => $title) {
        $role = Roles::get($name);
        $people = $role->can('fits') ? null : $count($name);
        $line = Html::li(['class' => 'line'], Icon::show($role->icon ?? 'user'), Html::div(['class' => 'grow'], Html::a($title, ['href' => "/manage/rules/$name", 'class' => 'title']), $role->about ? Html::div(t((string) $role->about), ['class' => 'muted small']) : null),
            $people === null ? null : (! $people ? Html::span(t('nobody yet'), ['class' => 'muted']) : Html::a([Text::count($people, 'One person', '{n} people'), Html::span(": $title", ['class' => 'only-heard'])], ['href' => '/manage/people' . (in_array($name, ['moderator', 'administrator'], true) ? "?where[0][0]=role&where[0][1]=is&where[0][2]=$name" : ($name === 'member' ? '' : "?where[0][0]=groups&where[0][1]=is&where[0][2]=$name")), 'class' => 'muted'])),
            isset($made[$name]) ? Html::a(t('Change'), ['href' => "/do/edit?about={$made[$name]->id}", 'class' => 'button small-button', 'data-does' => 'ask', 'aria-label' => $made[$name]->label(t('Change'))]) : null, Html::a(t('Permissions'), ['href' => "/manage/rules/$name", 'class' => 'button small-button', 'aria-hidden' => 'true', 'tabindex' => '-1'])); // the name of the role leads there as well
        if ($role->can('fits')) { $relative[] = $line; } else { $general[] = $line; }
    }
    return Html::join([Html::section(['class' => 'card'], Html::h2(t('Roles that people have')), Html::ul(['class' => 'lines'], $general)), Html::section(['class' => 'card'], Html::h2(t('Roles that depend on what it is about')), Html::p(t('Everybody has them by themselves: whoever writes something is its author, whoever follows somebody is a follower.'), ['class' => 'muted']), Html::ul(['class' => 'lines'], $relative))]);
}];
