<?php
namespace Collective;

/**
 * Makes the pages with permissions, for the network or for a space: an overview, and one page for each role, on which every
 * permission is a value that leads to its question.
 *
 *     $page = Page::find('/manage/rules'); Person::current(cora());
 *     str_contains(Rule::page($page, '/manage/rules'), 'class="sheet matrix"')  →  true
 *     $page = Page::find('/manage/rules/member', ['kind' => 'photo']);
 *     $html = (string) Rule::page($page, '/manage/rules', 'member');
 *     [str_contains($html, '/do/set_rules?role=member&amp;kind=photo&amp;what=like'), substr_count($html, '<form')]  →  [true, 0]
 */
return function (Page $page, string $address, string $role = '', ?Space $space = null): Html {
    $kind = is_string($page->query['kind'] ?? null) && Kinds::exists($page->query['kind']) ? $page->query['kind'] : '*';
    $rules = $space ? (array) $space->rules : Rule::all();
    $kinds = Rule::kinds($space);
    $here = static fn (string $of) => $address . ($role === '' ? '' : "/$role") . ($of === '*' ? '' : "?kind=$of");
    $about = Html::details(['class' => 'more'], Html::summary(t('What is it about?'), ' ', Html::b($kinds[$kind] ?? $kinds['*'])),
        Html::ul(['class' => 'chips'], array_map(static fn ($name, $title) => Html::li(Html::a($title, ['href' => $here((string) $name), 'aria-current' => $name === $kind ? 'true' : null])), array_keys($kinds), $kinds)));
    if ($role === '') { return Html::join([Html::p(t('Click on a role to change what it may do.'), ['class' => 'muted']), $about, Rule::matrix($rules, $kind, $address, $space !== null)]); }
    $roles = Rule::roles($space !== null);
    if (! isset($roles[$role])) { throw new Problem(t('This page does not exist.'), '', 404); }
    $says = Roles::get($role)->about;
    $groups = [];
    foreach (Rule::actions($kind, $space !== null) as $name => $action) { $groups[$action->group][$name] = $action; }
    $line = static function (string $name, Word $action) use ($rules, $role, $kind, $space, $here): Html {
        $verdict = $rules[$role][$name][$kind] ?? '';
        $text = ['allow' => t('Allowed'), 'never' => t('Never')][$verdict] ?? (Rule::usual($role, $name, $kind) ? t('As usual: yes') : t('As usual: no'));
        $asks = ['role' => $role, 'kind' => $kind, 'what' => $name] + ($space ? ['about' => $space->id] : []) + ['go' => $here($kind)];
        return Html::li(Html::a(['href' => '/do/' . ($space ? 'set_space_rules' : 'set_rules') . '?' . http_build_query($asks, '', '&', PHP_QUERY_RFC3986), 'class' => 'value', 'data-does' => 'ask'],
            Html::span($action->called('Do'), ['class' => 'value-name']), Html::span(':', ['class' => 'only-heard']), ' ', Html::span($text, ['class' => ['value-text', $verdict === '' ? 'is-open' : '']])));
    };
    return Html::join([Html::h2(t('What may this role do? {role}', ['role' => $roles[$role]])), $says ? Html::p(t((string) $says), ['class' => 'muted']) : null, $about, Html::p(t('“Never” wins over “Allowed”. What nobody has decided stays as usual.'), ['class' => 'help']),
        array_map(static fn ($group, $actions) => Html::section(Html::h3(t(Rule::group((string) $group))), Html::ul(['class' => 'values'], array_map($line, array_keys($actions), $actions))), array_keys($groups), $groups)]);
};
