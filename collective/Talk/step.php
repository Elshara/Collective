<?php
namespace Collective;

/**
 * Says what comes next for a draft: the question that is asked now, or, if nothing is missing any more, how it can be
 * finished and what could be added. Whoever writes something else adds it as the next part.
 *
 *     Person::current(ada()); $event = Talk::begin(Kinds::get('event'), 'Picnic');
 *     $html = (string) Talk::step($event);
 *     [str_contains($html, 'data-ask="time"'), str_contains($html, 'When?'), str_contains($html, '/do/release')]  →  [true, true, false]
 *     $event->time = ['from' => 1893456000]; $event->save();
 *     $html = (string) Talk::step($event);
 *     [str_contains($html, 'data-ask=""'), str_contains($html, '/do/release'), str_contains($html, 'ask=spot')]  →  [true, true, true]
 *     str_contains(Talk::step($event, 'spot'), 'data-ask="spot"')  →  true
 */
return function (Idea $draft, string $ask = ''): Html {
    $fields = Field::askedIn($draft->kind, Idea::get($draft->place));
    $missing = Talk::missing($draft);
    $field = $ask !== '' ? ($fields[$ask] ?? null) : (reset($missing) ?: null);
    if ($field) {
        $around = Field::$form;
        Field::$form = "say-$draft->id";
        try { $row = (new Field($field->name, ['required' => false] + $field->facts))->row($draft->{$field->name} ?? $field->default); } finally { Field::$form = $around; }
        $isWritten = $field->type()->group_of === 'Text' || $field->type()->is('span') || $field->type()->is('moment') || $field->type()->is('number');
        return Talk::said(Html::join([
            Html::form(['method' => 'post', 'action' => '/do/build', 'class' => 'talk-question', 'enctype' => 'multipart/form-data'], Html::input(['type' => 'hidden', 'name' => 'draft', 'value' => $draft->id]), Html::input(['type' => 'hidden', 'name' => 'ask', 'value' => $field->name]), Html::input(['type' => 'hidden', 'name' => '_form', 'value' => '1']), $row,
                Html::div(['class' => 'buttons'], Html::button(t('Keep it'), ['class' => 'main-button']), isset($missing[$field->name]) ? null : Html::a(t('Not now'), ['href' => "/say?draft=$draft->id", 'class' => 'button plain']))),
            $isWritten ? Html::p(t('You can also write the answer below.'), ['class' => 'muted small']) : null,
        ]), false, ['data-draft' => $draft->id, 'data-ask' => $field->name]);
    }
    // Nothing is missing: finish it, or add something
    $kind = $draft->word();
    $has = array_filter($draft->row() + $draft->data, static fn ($value) => ! in_array($value, [null, '', []], true)) + array_map(static fn ($field) => $field->default, $fields);
    $open = array_filter($fields, static fn ($field) => ! $field->computed && ! $field->auto && ! in_array($field->type()->name, ['hidden'], true) && $field->applies($has) && in_array($draft->{$field->name}, [null, '', []], true));
    $isShort = static fn ($field) => $field->group === null || in_array($field->name, ['tags', 'audience'], true);
    $offers = [['title' => t('Publish it'), 'icon' => 'send', 'says' => $draft->audience === '' ? '' : View::nameOf('audience', $draft->audience, [$draft->kind]), 'sends' => ['about' => $draft->id], 'to' => '/do/release'],
        ...array_map(static fn ($field) => ['title' => t((string) $field->title), 'icon' => $field->type()->icon ?? 'plus', 'says' => '', 'address' => "/say?draft=$draft->id&ask=$field->name"], array_values(array_filter($open, $isShort)))];
    $offers[] = ['title' => t('Keep it as a template'), 'icon' => 'layout-template', 'says' => t('to begin with it again'), 'address' => "/do/keep_template?about=$draft->id", 'asks' => true];
    $more = array_filter($open, static fn ($field) => ! $isShort($field));
    return Talk::said(Html::join([
        Html::p(t('It can be published now, or grow: write the next part, or choose something to add.')),
        Talk::ways($offers, t('What comes next')),
        $more ? Html::details(['class' => 'more'], Html::summary(t('More options')), Html::ul(['class' => 'talk-more'], array_map(static fn ($field) => Html::li(Html::a(t((string) $field->title), ['href' => "/say?draft=$draft->id&ask=$field->name"])), $more))) : null,
    ]), false, ['data-draft' => $draft->id, 'data-ask' => '']);
};
