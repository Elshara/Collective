<?php
namespace Collective;

/**
 * Begins the way through an action, or goes on with it: with the ideas that it is about, what is known already, and how it looks.
 *
 *     Wizard::of(Actions::get('report'), [make('post')])->next()  →  'why'
 *     Wizard::of(Actions::get('report'), [make('post')], ['why' => 'spam'])->next()  →  ''
 *     Wizard::of(Actions::get('shape_network'))->keeps  →  true
 *
 * With "_alone", only that one question is asked, and nothing comes after it:
 *
 *     $html = (string) Wizard::of(Actions::get('shape_network'), [], ['step' => 'name', '_alone' => '1'])->show();
 *     [str_contains($html, 'Keep it'), str_contains($html, 'Previous'), str_contains($html, 'name="_alone"')]  →  [true, false, true]
 */
return function (Word $action, array $ideas = [], array $given = [], array $look = []): Wizard {
    $wizard = new Wizard($action, array_values($ideas), array_diff_key($given, ['walk' => 0, 'step' => 0, 'here' => 0, '_alone' => 0]), $look + (is_string($given['here'] ?? null) ? ['here' => Page::back($given['here'])] : []));
    $kept = is_string($given['walk'] ?? null) ? Wizard::kept($given['walk']) : null;
    if ($kept && $kept['action'] === $action->name) { $wizard->code = $given['walk']; $wizard->sent = $kept['sent']; $wizard->given += $kept['given']; }
    $draft = $action->name === 'edit' && ($wizard->ideas[0] ?? null)?->state === 'draft' ? $wizard->ideas[0] : null;
    $step = Example::at((string) ($draft ? $draft->_example : (is_string($wizard->given['example'] ?? null) ? $wizard->given['example'] : '')));
    $wizard->example = $step && $step['do'] === ($draft ? 'publish' : $action->name) ? $step : null;
    if ($wizard->example && ! $draft) { $wizard->given += $step['also']; }
    $wizard->keeps = $action->can('keeps') ? (bool) $action->keeps($wizard->ideas, $wizard->given) : (bool) $action->keeps;
    // What an example suggests is decided as a whole
    if ($wizard->example && ! $draft) { $wizard->keeps = false; }
    $wizard->at = is_string($given['step'] ?? null) ? $given['step'] : '';
    $wizard->isAlone = $wizard->keeps && ! empty($given['_alone']);
    return $wizard;
};
