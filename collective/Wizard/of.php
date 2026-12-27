<?php
namespace Collective;

/**
 * Begins the way through an action, or goes on with it: with the ideas that it is about, what is known already, and how it looks.
 *
 *     Wizard::of(Actions::get('report'), [make('post')])->next()  →  'why'
 *     Wizard::of(Actions::get('report'), [make('post')], ['why' => 'spam'])->next()  →  ''
 *     Wizard::of(Actions::get('shape_network'))->keeps  →  true
 */
return function (Word $action, array $ideas = [], array $given = [], array $look = []): Wizard {
    $wizard = new Wizard($action, array_values($ideas), array_diff_key($given, ['walk' => 0, 'step' => 0, 'here' => 0]), $look + (is_string($given['here'] ?? null) ? ['here' => Page::back($given['here'])] : []));
    $kept = is_string($given['walk'] ?? null) ? Wizard::kept($given['walk']) : null;
    if ($kept && $kept['action'] === $action->name) { $wizard->code = $given['walk']; $wizard->sent = $kept['sent']; $wizard->given += $kept['given']; }
    $wizard->keeps = $action->can('keeps') ? (bool) $action->keeps($wizard->ideas, $wizard->given) : (bool) $action->keeps;
    $wizard->at = is_string($given['step'] ?? null) ? $given['step'] : '';
    return $wizard;
};
