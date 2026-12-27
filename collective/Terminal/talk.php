<?php
namespace Collective;

/**
 * Talks with somebody in a terminal: one command after the other, until they say "bye". "as ada" goes on as somebody else.
 *
 *     Setting::set('owner', olivia()->name); Person::current(olivia());
 *     $in = fopen('php://memory', 'r+'); fwrite($in, "post Hello\nas ada\nlike it\nnonsense\nbye\nposts\n"); rewind($in); $out = fopen('php://memory', 'r+');
 *     Terminal::talk($in, $out)  →  0
 *     rewind($out); $said = stream_get_contents($out);
 *     [str_contains($said, 'Published.'), str_contains($said, 'You are Ada'), str_contains($said, 'Liked.'), str_contains($said, 'Nothing here is called “nonsense”'), str_contains($said, 'Posts:')]  →  [true, true, true, true, false]
 */
return function ($in, $out): int {
    $before = [Person::current(), Terminal::$before];
    Terminal::$before = '';
    $greet = static fn () => t('You are {name}.', ['name' => Person::current()->title]);
    fwrite($out, Setting::get('name') . "\n" . $greet() . ' ' . t('What do you want to do? “help” shows what there is, “bye” ends the conversation.') . "\n");
    try {
        while (true) {
            fwrite($out, "\n> ");
            $line = fgets($in);
            if ($line === false) { fwrite($out, "\n"); break; }
            $words = Terminal::split(preg_replace('/^\s*(?:php\s+)?collective\.php\s+/', '', trim($line)));
            if (! $words) { continue; }
            if (count($words) === 1 && in_array(strtolower($words[0]), ['bye', 'exit', 'quit'], true)) { break; }
            if (count($words) === 2 && $words[0] === 'as') {
                try { Person::current(Terminal::owner($words[1])); fwrite($out, $greet() . "\n"); } catch (Problem $problem) { fwrite($out, $problem->getMessage() . "\n"); }
                continue;
            }
            Terminal::answer($words, $in, $out, true);
            \Collective_Jobs::afterCommand();
        }
        return 0;
    } finally {
        Person::current($before[0]);
        Terminal::$before = $before[1];
    }
};
