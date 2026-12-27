<?php
namespace Collective;

/**
 * Shows the dialog of a tool, filled in with what is there already.
 *
 *     str_contains(Tool::form(Tools::get('link'), ['address' => '/roses']), 'value="/roses"')  →  true
 */
return function (Word $tool, array $values = [], array $problems = [], bool $isThere = false): Html {
    $about = (string) $tool->about;
    return Html::form(['method' => 'post', 'action' => '/part/tool/' . $tool->name, 'class' => 'tool-form', 'enctype' => 'multipart/form-data'],
        Html::h2(t($tool->title)), $about === '' ? null : Html::p(t($about), ['class' => 'quiet']),
        Html::input(['type' => 'hidden', 'name' => '_form', 'value' => '1']),
        Form::fields(Field::list($tool->fields), $values, $problems),
        Html::output(['class' => 'tool-preview prose', 'aria-live' => 'polite', 'hidden' => true]),
        Html::div(['class' => 'buttons'], Html::button($isThere ? t('Change') : t($tool->button ?: 'Insert'), ['class' => 'main-button']), Html::button(['type' => 'button', 'data-closes' => true], t('Cancel'))));
};
