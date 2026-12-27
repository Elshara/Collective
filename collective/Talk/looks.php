<?php
namespace Collective;

/**
 * Returns the address of what somebody wants to see: "photos", "show me photos of roses", "my albums", "what is new", or null
 * if they want something else.
 *
 *     Person::current(ada());
 *     [Talk::looks('photos'), Talk::looks('Show me photos of roses'), Talk::looks('my albums'), Talk::looks('what is new?')]  →  ['/photos', '/photos?words=roses', '/@ada/albums', '/?tab=new']
 *     [Talk::looks('photos by @ben'), Talk::looks('to do'), Talk::looks('open settings')]  →  ['/@ben/photos', '/me?tab=todo', '/settings']
 *     [Talk::looks('Photos are nice'), Talk::looks('The roses are out')]  →  [null, null]
 */
return function (string $words): ?string {
    $text = trim(mb_strtolower($words), " \t\n?!.");
    if ($text === '' || mb_strlen($text) > 80) { return null; }
    if ($text[0] === '/' && preg_match('~^/[\w@][\w@/.?=&%:-]*$~u', $text)) { return Command::means($text) instanceof Page ? trim($words) : null; }
    $said = [];
    foreach (['/?tab=new' => 'news,the news,what is new,what\'s new,what’s new,newest', '/?tab=following' => 'from those whom i follow', '/me?tab=todo' => 'to do,todo,my to-do list,to-do list,to-do,what do i have to do,what is left to do', '/notices' => 'notices,my notices,what happened,what has happened', '/messages' => 'messages,my messages,my conversations', '/me' => 'everything of mine,my things,what i have made', '/me?tab=saved' => 'saved,what i have saved', '/people' => 'people,members,who is here', '/spaces' => 'spaces,groups', '/me?tab=history' => 'history,my history,what have i done'] + (Person::current()->may('update') ? ['/manage/news' => 'version,the version,changes,what has changed,what is new in the program'] : []) as $address => $list) { foreach (explode(',', t($list)) as $one) { $said[mb_strtolower(trim($one))] = $address; } }
    $rest = preg_replace('/^(?:' . implode('|', array_map(static fn ($one) => preg_quote(trim($one), '/'), explode(',', t('show me,show,open,go to,take me to,list,see,look at')))) . ')\s+(?:(?:the|all|all the)\s+)?/iu', '', $text);
    if (isset($said[$rest]) || isset($said[$text])) { return $said[$rest] ?? $said[$text]; }
    foreach (Kind::used() + ['space' => Kinds::get('space'), 'person' => Kinds::get('person'), 'tag' => Kinds::get('tag')] as $kind) {
        foreach (array_unique([mb_strtolower($kind->called('many')), mb_strtolower($kind->called('Section')), $kind->address]) as $name) {
            if ($rest === $name) { return "/$kind->address"; }
            if ($rest === t('my') . " $name" && Person::current()->id) { return '/@' . Person::current()->name . "/$kind->address"; }
            if (preg_match('/^' . preg_quote($name, '/') . '\s+(?:by|from|of)\s+@([\w.-]+)$/u', $rest, $match)) { return "/@$match[1]/$kind->address"; }
            if (preg_match('/^' . preg_quote($name, '/') . '\s+(?:of|about|with|for|on)\s+(.+)$/u', $rest, $match)) { return "/$kind->address?words=" . rawurlencode($match[1]); }
        }
    }
    foreach (Pages::all() as $page) { if ($page->title && ! $page->inner && ! $page->isData && $page->name !== 'any' && $rest === mb_strtolower(t((string) $page->title)) && array_intersect((array) $page->who, ['visitor', ...Person::current()->rank()])) { return '/' . strtr($page->name, '_', '/'); } }
    return null;
};
