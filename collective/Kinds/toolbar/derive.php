<?php
namespace Collective;

/**
 * What somebody puts together who does not look after the network is for themselves.
 *
 *     [make('toolbar', ['stands' => 'top', 'entries' => [['what' => 'page:search']], 'audience' => 'everyone'], ada())->audience, make('toolbar', ['stands' => 'top', 'entries' => [['what' => 'page:search']], 'audience' => 'everyone'], olivia())->audience]  →  ['me', 'everyone']
 *     make('toolbar', ['stands' => 'bar', 'title' => ''], olivia())->title  →  'The menu at the top'
 *     make('toolbar', ['place' => make('page', [], olivia())->id], olivia())->stands  →  'page'
 */
return static function (Idea $toolbar): void {
    if ($toolbar->place && Idea::get($toolbar->place)?->kind === 'page') { $toolbar->stands = 'page'; } // where it stands is said by where it is
    if (! $toolbar->place && $toolbar->audience !== 'me' && ! Toolbar::isForAll($toolbar)) { $toolbar->audience = 'me'; }
    if ($toolbar->title === '' && $toolbar->stands === 'bar') { $toolbar->title = t('The menu at the top'); }
    if ($toolbar->title === '' && $toolbar->stands === 'local' && $toolbar->state !== 'draft') { $toolbar->title = Toolbar::isForAll($toolbar) ? t('Shortcuts') : t('My shortcuts'); }
};
