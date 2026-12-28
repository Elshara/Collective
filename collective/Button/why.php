<?php
namespace Collective;

/**
 * Says to whoever has made a button why they do not see it as others do, or '' if they do.
 *
 *     $page = make('page', [], olivia()); Person::current(olivia());
 *     $why = static fn (array $values) => Button::why(Idea::make('action', ['title' => 'Go', 'place' => $page->id] + $values, olivia()), $page);
 *     [$why(['does' => 'open', 'opens' => 'page:sign_up']), $why(['does' => 'open', 'opens' => 'kind:post'])]  →  ['Only visitors see it.', '']
 *     $why(['does' => 'open', 'opens' => 'idea:999999'])  →  'What it leads to does not exist any more.'
 *     $draft = make('page', ['title' => 'Later', 'state' => 'draft'], olivia());
 *     $why(['does' => 'open', 'opens' => "idea:$draft->id"])  →  'Others see it as soon as “Later” is published.'
 *     $why(['does' => 'act', 'deed' => 'follow', 'with' => olivia()->id])  →  'You do not see it, because this is not possible for you.'
 */
return function (Idea $button, ?Idea $on = null): string {
    [$sort, $name] = explode(':', (string) $button->opens, 2) + ['', ''];
    $other = $button->does === 'open' && $sort === 'idea' ? Idea::get((int) $name) : ($button->does === 'act' && $button->with ? Idea::get((int) $button->with) : null);
    if ($other?->state === 'draft') { return t('Others see it as soon as “{title}” is published.', ['title' => $other->headline(50)]); }
    if (! Button::show($button, $on)->isEmpty()) { return ''; }
    if ($button->does === 'open' && in_array($name, ['sign_up', 'sign_in'], true)) { return $name === 'sign_up' && ! in_array(Setting::get('joining'), ['everyone', 'ask'], true) ? t('Nobody sees it, because nobody can join by themselves.') : t('Only visitors see it.'); }
    if (! $other && ($sort === 'idea' && $button->does === 'open' || $button->does === 'act' && $button->with) || $button->does === 'add' && ! (($kind = Kinds::find((string) $button->adds)) && Kind::isOn($kind))) { return t('What it leads to does not exist any more.'); }
    if ($on && $on->state === 'draft') { return t('It works as soon as this page is published.'); }
    return t('You do not see it, because this is not possible for you.');
};
