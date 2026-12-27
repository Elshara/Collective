<?php
namespace Collective;

/**
 * Answers what somebody has written, without changing anything: shows what they want to see, or offers what can be made of it.
 *
 *     Person::current(ada()); make('photo', ['title' => 'Red rose'], ada());
 *     str_contains(Talk::reply('show me photos'), 'Red rose')  →  true
 *     str_contains(Talk::reply('my templates'), 'Recipe')  →  true
 *     [str_contains(Talk::reply('Picnic tomorrow'), 'value="event"'), str_contains(Talk::reply('help'), 'Everything begins')]  →  [true, true]
 */
return function (string $words): Html {
    $words = trim($words);
    if ($words === '') { return Talk::greet(Person::current()); }
    if (in_array(trim(mb_strtolower($words), " ?!."), array_map('trim', explode(',', mb_strtolower(t('help,what can i do here,what can i do,what can you do,how does this work')))), true)) { return Talk::help(); }
    if (in_array(trim(mb_strtolower($words), " ?!."), array_map('trim', explode(',', mb_strtolower(t('templates,my templates,show templates,show my templates')))), true)) {
        return Talk::said(Html::join([Html::p(t('With these you can begin. Whatever you build can be kept as one more.')), Talk::ways(array_values(array_map(static fn ($one) => ['title' => $one['title'], 'icon' => $one['icon'], 'says' => $one['kind']->called('One') . ($one['idea'] ? ' · ' . ($one['idea']->person === Person::current()->id ? t('yours') : $one['idea']->author()->title) : ''), 'sends' => ['template' => $one['name'], 'words' => '']], array_slice(Template::all(), 0, 40))))]));
    }
    if ($address = Talk::looks($words)) { return Talk::shown($address); }
    $offers = Talk::offers($words);
    return Talk::said(Html::join([Html::p($offers ? t('What shall it be?') : t('I have no idea what to make of it. Write it in other words, or ask: What can I do here?')), $offers ? Talk::ways($offers) : null]));
};
