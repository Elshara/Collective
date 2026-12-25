<?php
namespace Collective;

/**
 * Notes that somebody has read a conversation up to now.
 */
return function (Chat $chat, Person $person): void {
    Link::add($person->id, 'reads', $chat->id, '', max(time(), $chat->active));
};
