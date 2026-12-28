<?php
namespace Collective;

/**
 * Says the answer to a command in plain words, for people who read it or hear it.
 *
 *     $say = static fn (string ...$words) => Command::told(Command::run(Command::read($words), ada()));
 *     $said = $say('post', 'The roses are out');
 *     [str_starts_with($said, "Published. Everyone can see it.\n"), str_contains($said, 'https://network.example/posts/')]  →  [true, true]
 *     $say('event', '--title=Picnic')  →  "Please check what is marked.\n  --time  This is needed."
 *     str_starts_with($say('posts'), 'Posts: 1')  →  true
 *     str_contains($say('nothing at all') ?? '', 'x')  →  throws
 */
return function (Outcome|View|Idea|string $answer): string {
    if (is_string($answer)) { return $answer; }
    if ($answer instanceof Outcome) {
        $lines = [$answer->message];
        foreach ($answer->problems as $name => $problem) { $lines[] = $name === '' ? $problem : '  --' . strtr((string) $name, '_', '-') . "  $problem"; }
        if (count($answer->refused) + count($answer->done) > 1) { foreach ($answer->refused as $id => $why) { $lines[] = "  $id  $why"; } }
        if ($answer->made?->id) { $lines[] = $answer->made->id . '  ' . $answer->made->url(true); }
        elseif ($answer->go && str_contains((string) $answer->go, '://')) { $lines[] = $answer->go; }
        if (is_scalar($answer->result) && (string) $answer->result !== '') { $lines[] = (string) $answer->result; }
        return implode("\n", array_unique(array_filter($lines, static fn ($line) => $line !== '')));
    }
    if ($answer instanceof View) {
        $count = $answer->count();
        $size = $answer->size();
        $ideas = Idea::warm($answer->find->ideas($size, ($answer->page - 1) * $size));
        $lines = [t('{title}: {n}', ['title' => (string) ($answer->facts['title'] ?? t('Everything')), 'n' => Text::number($count)]), ...array_values(array_map(static fn ($idea) => Command::line($idea), $ideas))];
        if ($count > $answer->page * $size) { $lines[] = t('Page {page} of {pages}. The next one: {choice}', ['page' => $answer->page, 'pages' => (int) ceil($count / $size), 'choice' => '--page=' . ($answer->page + 1)]); }
        return implode("\n", $lines);
    }
    $lines = [Command::line($answer), $answer->url(true)];
    foreach ($answer->facts() as $fact) { $lines[] = html_entity_decode(strip_tags((string) $fact), ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
    $text = Markup::written($answer->text, 'markdown');
    if ($text !== '') { array_push($lines, '', $text); }
    $inside = $answer->word()->holds ? $answer->held() : [];
    if ($inside) { $lines[] = ''; foreach (array_filter(Idea::many(array_slice($inside, 0, 50)), static fn ($one) => Person::current()->sees($one)) as $one) { $lines[] = Command::line($one); } }
    return implode("\n", $lines);
};
