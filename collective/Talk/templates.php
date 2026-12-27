<?php
namespace Collective;

/**
 * Shows the templates with which somebody can begin, or says how one comes about.
 *
 *     Person::current(ada());
 *     str_contains(Talk::templates(), 'There is no template yet')  →  true
 *     Template::keep(make('event', ['title' => 'Tea'], ada()), 'Weekly tea');
 *     str_contains(Talk::templates(), 'Weekly tea')  →  true
 */
return function (): Html {
    $all = array_slice(Template::all(), 0, 40);
    if (! $all) { return Talk::said(t('There is no template yet. Whatever you make can become one: the last step of it offers “Keep it as a template”.')); }
    $whose = static fn (Idea $idea) => $idea->person === Person::current()->id ? t('yours') : (string) $idea->author()?->title;
    return Talk::said(Html::join([Html::p(t('With these you can begin. Whatever you make can be kept as one more.')),
        Talk::ways(array_values(array_map(static fn ($one) => ['title' => $one['title'], 'icon' => $one['icon'], 'says' => $one['kind']->called('One') . ' · ' . $whose($one['idea']), 'sends' => ['template' => $one['name'], 'words' => '']], $all)))]));
};
