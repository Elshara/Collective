<?php
namespace Collective;

/**
 * Does the action of a command. An answer to a question that nobody has asked is refused, so that a slip does not go
 * unnoticed.
 *
 *     $say = static fn (string ...$words) => Command::act(Command::read($words), ada());
 *     $post = $say('publish', 'post', 'The roses are out')->made;
 *     [$post->kind, $post->person === ada()->id, $post->text]  →  ['post', true, '<p>The roses are out</p>']
 *     $say('tag', (string) $post->id, '--add=roses')->message  →  'Tagged.'
 *     [Idea::get($post->id)->tags, History::of(['idea' => $post->id])[0]['via']]  →  [['roses'], 'terminal']
 *     $say('tag', (string) $post->id, '--colour=red')  →  throws
 *     $say('like')  →  throws
 *     $say('sign_out')  →  throws
 */
return function (Command $command, Person $person): Outcome {
    $action = Command::action($command);
    if ($action->inPerson) { throw new Problem(t('Only the person can do this, on the page itself: {address}', ['address' => Request::origin() . "/do/$action->name"]), '', 403); }
    $name = strtr($action->name, '_', '-');
    $isTyped = $command->via === 'terminal';
    if (! $command->ideas && ! in_array($action->on, ['kind', 'nothing'], true)) { throw new Problem(! $isTyped ? t('Which one? Say it with “about”: the number of an idea, or several.') : t('Which one? For example: {command}', ['command' => "$name 17"])); }
    $values = array_diff_key($command->values, ['yes' => 0, 'more' => 0]);
    $fields = Action::fields($action, array_values(Idea::many(array_slice($command->ideas, 0, 100))), $values);
    foreach (array_diff_key($values, $fields, array_flip((array) $action->takes)) as $asked => $value) {
        if (str_ends_with($asked, '_format') && isset($fields[substr($asked, 0, -7)])) { continue; } // how a text is written
        throw new Problem(! $isTyped ? t('There is no question “{name}” here. {address} shows what there is.', ['name' => $asked, 'address' => Request::origin() . "/api/do/$action->name"]) : t('There is no question “{name}” here. “help {word}” shows what there is.', ['name' => strtr($asked, '_', '-'), 'word' => trim($name . ' ' . ($action->on === 'kind' ? $values['kind'] ?? '' : ''))]), $asked);
    }
    return Action::run($action->name, $command->ideas, $values, $person, $command->via);
};
