<?php
namespace Collective;

/**
 * Does what a command says, and returns the answer: what has become of an action, a list, an idea, or a text.
 *
 *     $post = Command::run(Command::read(['post', 'The roses are out']), ada())->made;
 *     $post->text  →  '<p>The roses are out</p>'
 *     Command::run(Command::read(['posts']), ada())->count()  →  1
 *     Command::run(Command::read([(string) $post->id]), ben())->id === $post->id  →  true
 *     Command::run(Command::read(['nonsense']), ada())  →  throws
 *     $diary = make('post', ['title' => 'Diary', 'audience' => 'me'], ada());
 *     Command::run(Command::read([(string) $diary->id]), ben())  →  throws
 */
return function (Command $command, ?Person $person = null): Outcome|View|Idea|string {
    $person ??= Person::current();
    if (Command::action($command)) { return Command::act($command, $person); }
    if (in_array($command->word, ['', 'help'], true)) { return Command::help($command->about, $person); }
    $means = Command::means($command->word);
    if (! $means || $means instanceof Idea && ! ctype_digit($command->word) && ! $person->sees($means)) { throw new Problem(t('Nothing here is called “{word}”.', ['word' => $command->word]) . ' ' . t('“help” shows what there is.'), '', 404); }
    if ($means instanceof Page) { return Command::look($command, $means, $person); }
    if (! $person->sees($means)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    $locked = $means->word()->can('closed') ? $means->word()->closed($means, $person) : null; // a lesson whose turn has not come
    return $locked ? throw new Problem((string) $locked, '', 403) : $means;
};
