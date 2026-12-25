<?php
namespace Collective;

/**
 * Sends invitations by mail. Every letter contains a link with which the invited person joins.
 *
 *     Action::run('invite_friends', null, ['emails' => "eve@example.com, fay@example.com\nnonsense", 'text' => 'Come!'], ada())->message  →  '2 invitations are on their way.'
 *     (int) Db::value('SELECT COUNT(*) FROM {mail_queue}')  →  2
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    preg_match_all('/[^\s,;<>"\']+@[^\s,;<>"\']+\.[^\s,;<>"\']+/', (string) $values['emails'], $found);
    $emails = array_slice(array_unique(array_filter(array_map('mb_strtolower', $found[0]), static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)), 0, 50);
    if (! $emails) { throw new Problem(t('There is no e-mail address among them.'), 'emails'); }
    $space = ! empty($values['place']) ? Thing::get((int) $values['place']) : null;
    if ($space && (! $space instanceof Space || ! $person->may('invite', $space))) { throw new Problem(t('You are not allowed to invite people there.'), '', 403); }
    $link = Invitation::make($person, $space);
    $name = $space ? $space->title : (string) Setting::get('name');
    foreach ($emails as $email) { Account::letter($email, t('{person} invites you to “{name}”', ['person' => $person->title, 'name' => $name]), [t('{person} would like to have you here: {name}.', ['person' => $person->title, 'name' => $name]), (string) ($values['text'] ?? ''), (string) Setting::get('description')], t('Have a look'), $link); }
    $outcome->message = Text::count(count($emails), 'One invitation is on its way.', '{n} invitations are on their way.');
    $outcome->go = $space ? $space->url() . '/members' : '/people';
};
