<?php
namespace Collective;

/**
 * Returns in how many conversations there is something new for a person.
 *
 *     $chat = Chat::between([ada(), ben()]); Chat::write($chat, ada(), ['text' => '<p>Hello Ben</p>']);
 *     [Chat::unread(ben()), Chat::unread(ada())]  →  [1, 0]
 *     Chat::read($chat, ben());
 *     Chat::unread(ben())  →  0
 */
return function (Person $person): int {
    if (! $person->id) { return 0; }
    return (int) Db::value('SELECT COUNT(*) FROM {link} i JOIN {thing} c ON c.id = i.source AND c.kind = \'chat\' AND c.state = \'public\' LEFT JOIN {link} r ON r.source = i.target AND r.relation = \'reads\' AND r.target = c.id WHERE i.target = ? AND i.relation = \'invites\' AND c.replies > 0 AND c.active > COALESCE(r.number, 0)', [$person->id]);
};
