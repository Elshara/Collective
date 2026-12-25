<?php
namespace Collective;

/**
 * Makes the hidden parts of a form that catch programs.
 *
 *     str_contains(Trap::fields(), 'name="website_url"')  →  true
 */
return function (): Html {
    return Html::join([Html::input(['type' => 'hidden', 'name' => 'sent_at', 'value' => Trap::stamp()]),
        Html::div(['class' => 'only-heard', 'aria-hidden' => 'true'], Html::label(t('Leave this empty'), Html::input(['name' => 'website_url', 'tabindex' => '-1', 'autocomplete' => 'off'])))]);
};
