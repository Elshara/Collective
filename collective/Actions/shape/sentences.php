<?php
namespace Collective;

/**
 * The sentences about a format.
 *
 *     $say = Actions::get('shape')->part('sentences');
 *     [str_contains($say([], [])['why'], '{like}'), str_contains($say([], ['kind' => 'post'])['why'], '{like}'), $say([], ['kind' => 'person'])['what']]  →  [true, false, 'A profile holds {parts}.']
 */
return function (array $ideas = [], array $values = []): array {
    $kind = is_string($values['kind'] ?? null) ? $values['kind'] : '';
    if ($kind === 'person') { return ['what' => t('A profile holds {parts}.'), 'how' => t('People are seen as {display}. First comes: {sort}.')]; }
    if (Kinds::find($kind)?->group === 'inner') { return ['what' => t('One of them is called {title}. It holds {parts}.')]; }
    return ['what' => t('One of them is called {title}. It holds {parts}.'), 'how' => t('They are seen as {display}. First comes: {sort}.'), 'why' => ($kind === '' ? t('{like}.') . ' ' : '') . t('It is for {text}. People can {does}.'), 'who' => t('{who} can make one, and {sees} can see it.') . ' ' . t('What visitors can begin before they have an account: {guests}.')];
};
