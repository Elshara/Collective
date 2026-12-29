<?php
namespace Collective;

/**
 * Says what becomes of the answers of a wizard, before the first one is given: whether each counts at once, which button does it in the end, and whether it can be taken
 * back.
 *
 *     Person::current(ada());
 *     $says = static fn (string $action, array $ideas = [], array $given = []) => Wizard::of(Actions::get($action), $ideas, $given)->becomes();
 *     $says('publish', [], ['kind' => 'event'])  →  'What you say is kept as you go. Nobody else sees it before everything that is needed has been answered and you press “Publish”.'
 *     $says('move', [make('post', [], ada())])  →  'Nothing happens before you press “Move” at the end. “Undo” takes it back.'
 *     Person::current(olivia());
 *     $says('shape_network')  →  'Each answer counts as soon as you give it. “Undo” takes it back.'
 *     $says('erase', [make('post', ['state' => 'deleted'], olivia())])  →  'Nothing happens before you press “Delete for good” at the end. After that, it cannot be taken back.'
 */
return function (Wizard $wizard): string {
    $action = $wizard->action;
    $button = (string) ($wizard->finish()['title'] ?? '');
    if (! Person::current()->id && $action->begins) { return t('What you say is kept as you go. At the end you say who you are; before that, nobody sees it.'); }
    if ($action->can('starts') || $action->name === 'edit' && ($wizard->ideas[0] ?? null)?->state === 'draft') { return t('What you say is kept as you go. Nobody else sees it before everything that is needed has been answered and you press “{button}”.', ['button' => $button]); }
    $undo = match (true) { (bool) $action->isFinal => ' ' . t('After that, it cannot be taken back.'), (bool) $action->silent => '', default => ' ' . t('“Undo” takes it back.') };
    return ($wizard->keeps ? t('Each answer counts as soon as you give it.') : t('Nothing happens before you press “{button}” at the end.', ['button' => $button])) . $undo;
};
