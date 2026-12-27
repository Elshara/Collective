<?php
namespace Collective;

/**
 * Shows what is being built, with all its parts, each of which can be changed or taken out. It stands beside the conversation.
 *
 *     Person::current(ada()); $event = Talk::begin(Kinds::get('event'), "Picnic tomorrow 14:00\nBring cake");
 *     $html = (string) Talk::built($event);
 *     [str_contains($html, 'Picnic'), str_contains($html, 'Bring cake'), str_contains($html, "/say?draft=$event->id&amp;ask=time"), str_contains($html, 'Only you see it')]  →  [true, true, true, true]
 */
return function (Idea $draft): Html {
    $parts = [];
    foreach (Template::parts($draft) as $name => $field) {
        $value = $draft->$name;
        $shown = $field->type()->is('rich') ? Html::div(['class' => 'prose'], Html::raw((string) Markup::shown((string) $value, $draft))) : $field->show($value, $draft);
        $title = t((string) $field->title);
        $parts[] = Html::li(Html::span($title, ['class' => 'part-name']), Html::div($shown, ['class' => 'part-value']), Html::span(['class' => 'part-ways'], Html::a(['href' => "/say?draft=$draft->id&ask=$name", 'class' => 'small-button button plain', 'aria-label' => t('Change: {what}', ['what' => $title])], Icon::show('pencil')),
            Html::a(['href' => "/do/keep_template?about=$draft->id&only=$name", 'class' => 'small-button button plain', 'data-does' => 'ask', 'aria-label' => t('Keep this part as a template: {what}', ['what' => $title])], Icon::show('layout-template'))));
    }
    $held = array_filter(Idea::many($draft->word()->holds ? $draft->held() : []), static fn ($one) => Person::current()->sees($one));
    return Html::section(['class' => 'card building', 'data-building' => $draft->id, 'aria-labelledby' => 'building-title'],
        Html::h2(['id' => 'building-title'], Icon::show($draft->word()->icon ?? 'pencil'), ' ', t('Your {kind}', ['kind' => $draft->word()->called('one')])),
        Html::p($draft->state === 'draft' ? t('Only you see it. Every part is saved.') : t('Others can see it.'), ['class' => 'muted small']),
        $parts ? Html::ul(['class' => 'parts'], $parts) : Html::p(t('There is nothing in it yet.'), ['class' => 'muted']),
        $held ? Html::ul(['class' => 'parts'], array_map(static fn ($one) => Html::li(Html::div($one->headline(80), ['class' => 'part-value'])), $held)) : null,
        Html::div(['class' => 'buttons'], Html::a(['href' => "/do/edit?about=$draft->id", 'class' => 'button small-button', 'data-does' => 'ask'], Icon::show('list'), t('All of it as a form')), Html::a(['href' => "/do/keep_template?about=$draft->id", 'class' => 'button small-button', 'data-does' => 'ask'], Icon::show('layout-template'), t('Keep as a template')),
            $draft->state === 'draft' ? Html::form(['method' => 'post', 'action' => '/do/delete'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $draft->id]), Html::button(['class' => 'plain small-button'], Icon::show('trash'), t('Throw it away'))) : null));
};
