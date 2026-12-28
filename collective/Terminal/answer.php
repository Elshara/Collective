<?php
namespace Collective;

/**
 * Does one command and says what has become of it. If somebody is there, what is still missing is asked, and what is wrong
 * is asked again; without anybody, it is only said. Returns whether it has worked.
 *
 *     Person::current(ada()); $say = static function (array $words, string $typed = '', bool $isAsked = false) { $in = fopen('php://memory', 'r+'); fwrite($in, $typed); rewind($in); $out = fopen('php://memory', 'r+'); $is = Terminal::answer($words, $in, $out, $isAsked); rewind($out); return [$is, trim(stream_get_contents($out))]; };
 *     $say(['post', 'Hello'])[0]  →  true
 *     $say(['like', 'it'])  →  [true, 'Liked.']
 *     $say(['event', 'Picnic'])  →  [false, "Please check what is marked.\n  --time  This is needed. When? For example 2030-05-01 14:00 – 18:00."]
 *     [$isGood, $said] = $say(['event', 'Picnic'], "2030-05-01 14:00\n", true);
 *     [$isGood, str_contains($said, 'When?'), str_contains($said, 'Published.')]  →  [true, true, true]
 *
 * "-" stands for what comes from the command before: numbers of ideas, or a text.
 *
 *     $say(['tag', '-', '--add=roses'], implode("\n", array_map(static fn ($idea) => Command::line($idea), Find::kind(['post', 'event'])->ideas())))[1]  →  'Tagged: 2 ideas.'
 *     $say(['article', 'Long', '--text=-'], "First\n\nSecond")[0]  →  true
 *     Idea::get(Terminal::$it[0])->text  →  '<p>First</p><p>Second</p>'
 *     $say(['delete', 'it'])  →  [false, 'Delete it? Add --yes if you are sure.']
 *     $say(['as', 'ben', 'delete', 'it'], '', true)  →  [false, 'You are not allowed to do this.']
 */
return function (array $words, $in, $out, bool $isAsked = false, $err = null): bool {
    $say = static function (string $text, $to = null) use ($out) { fwrite($to ?? $out, $text . (str_ends_with($text, "\n") ? '' : "\n")); };
    $before = Person::current();
    $command = new Command;
    try {
        // "it" is what the last command was about
        $words = array_merge(...array_map(static fn ($word) => $word === 'it' && Terminal::$it ? array_map('strval', Terminal::$it) : [(string) $word], array_values($words)) ?: [[]]);
        $command = Command::read($words);
        $person = $command->person !== '' ? Terminal::owner($command->person) : ($before->id ? $before : Terminal::owner());
        Person::current($person);
        // What comes from the command before
        if (in_array('-', $command->about, true)) {
            $found = preg_match_all('/^\s*(\d+)\b/m', (string) stream_get_contents($in), $match) ? $match[1] : [];
            if (! $found) { throw new Problem(t('The command before has not named any idea.')); }
            $command->about = array_merge(...array_map(static fn ($word) => $word === '-' ? $found : [$word], $command->about));
        }
        foreach ($command->values as $name => $value) { if ($value === '-') { $command->values[$name] = trim((string) stream_get_contents($in)); } }
        $action = Command::action($command);
        $ideas = $action ? Idea::many(array_slice($command->ideas, 0, 100)) : [];
        // Whoever may not do it is not asked first
        if ($action && ! $action->inPerson && (! $ideas || array_filter($ideas, static fn ($idea) => Action::fits($action, $idea, $person, $command->values)))) {
            $fields = static fn () => Action::fields($action, array_values($ideas), $command->values);
            // What is needed, one question at a time
            for ($n = 0; $isAsked && $n < 20 && ($missing = Command::missing($action, $ideas, $command->values)); $n++) {
                $field = reset($missing);
                $typed = Terminal::ask($field, $command->values, $in, $out, true);
                if ($typed === null || $typed === '') { break; }
                $command->values[$field->name] = $typed;
            }
            $command->values = Terminal::files($fields(), $command->values, $person);
            if ($action->confirm && ($command->ideas || $action->on === 'nothing') && ! isset($command->values['yes'])) {
                $asks = t($action->confirm === true ? ($action->about ?: $action->title) : (string) $action->confirm);
                if (! $isAsked) { throw new Problem($asks . ' ' . t('Add --yes if you are sure.')); }
                if (! Terminal::ask(new Field('yes', ['type' => 'yes', 'title' => $asks, 'default' => false, 'literal' => true]), [], $in, $out)) { $say(t('Nothing has been done.')); return true; }
            }
        }
        $answer = Command::run($command, $person);
        // What was wrong is asked again
        for ($n = 0; $isAsked && $n < 5 && $answer instanceof Outcome && $answer->problems; $n++) {
            foreach ($answer->problems as $name => $problem) {
                $say($problem);
                if (! isset($fields()[$name])) { break 2; }
                $typed = Terminal::ask($fields()[$name], $command->values, $in, $out, true);
                if ($typed === null) { break 2; }
                $command->values = Terminal::files($fields(), [$name => $typed] + $command->values, $person);
            }
            $answer = Command::run($command, $person);
        }
        // Whoever cannot be asked hears what the question is, and what can be said
        if (! $isAsked && isset($fields) && $answer instanceof Outcome && $answer->problems) { Command::explain($answer, $fields()); }
        $isGood = ! $answer instanceof Outcome || ! $answer->problems && ($answer->done || ! $answer->refused);
        $say($command->form !== '' ? Command::written($answer, $command->form) : Command::told($answer), $isGood || $command->form !== '' ? $out : ($err ?? $out));
        if ($answer instanceof Idea) { Terminal::$it = [$answer->id]; }
        elseif ($answer instanceof Outcome && $isGood && ($it = $answer->made?->id ? [$answer->made->id] : $answer->done)) { Terminal::$it = $it; }
        return $isGood;
    } catch (Problem $problem) {
        if ($command->form === 'json') { $say(json_encode(['ok' => false, 'message' => $problem->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); } else { $say($problem->getMessage(), $err ?? $out); }
        return false;
    } finally {
        Person::current($before);
    }
};
