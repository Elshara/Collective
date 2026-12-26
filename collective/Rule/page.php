<?php
namespace Collective;

/**
 * Makes the pages with permissions, for the network or for a space: an overview, and one page for each role.
 *
 *     $page = Page::find('/manage/rules'); Person::current(cora());
 *     str_contains(Rule::page($page, '/manage/rules'), 'class="sheet matrix"')  →  true
 *     $page = Page::find('/manage/rules/member', ['kind' => 'photo']);
 *     str_contains(Rule::page($page, '/manage/rules', 'member'), 'action="/do/set_rules"')  →  true
 */
return function (Page $page, string $address, string $role = '', ?Space $space = null): Html {
    $kind = is_string($page->query['kind'] ?? null) && Kinds::exists($page->query['kind']) ? $page->query['kind'] : '*';
    $rules = $space ? (array) $space->rules : Rule::all();
    $kinds = ['*' => t('Everything')];
    foreach (Kind::used($space) + array_filter(Kinds::all(), static fn ($one) => ! $space && in_array($one->name, ['comment', 'person', 'space', 'message', 'page', 'automation', 'view', 'action', 'kind'], true)) as $name => $word) { $kinds[$name] = $word->called('Many'); }
    $path = $address . ($role === '' ? '' : "/$role");
    $choose = Html::form(['action' => $path, 'class' => 'view-bar', 'data-does' => 'sift'], Html::label(['class' => 'choose-kind'], Html::span(t('What is it about?')), Html::select(['name' => 'kind'], array_map(static fn ($name, $title) => Html::option($title, ['value' => $name, 'selected' => $name === $kind]), array_keys($kinds), $kinds))), Html::button(t('Show this'), ['class' => 'small-button', 'data-only' => 'without-script']));
    if ($role === '') { return Html::join([$choose, Html::p(t('Click on a role to change what it may do.'), ['class' => 'muted']), Rule::matrix($rules, $kind, $address, $space !== null)]); }
    if (! isset(Rule::roles($space !== null)[$role])) { throw new Problem(t('This page does not exist.'), '', 404); }
    $title = Rule::roles($space !== null)[$role];
    $about = Roles::get($role)->about;
    $now = array_map(static fn ($of) => $of[$kind] ?? '', $rules[$role] ?? []);
    return Html::join([Html::h2(t('What may this role do? {role}', ['role' => $title])), $about ? Html::p(t((string) $about), ['class' => 'muted']) : null, $choose, Html::p(t('“Never” wins over “Allowed”. What nobody has decided stays as usual.'), ['class' => 'muted small']),
        Action::form(Actions::get($space ? 'set_space_rules' : 'set_rules'), $space ? [$space] : [], ['role' => $role, 'kind' => $kind, 'rules' => array_filter($now)])]);
};
