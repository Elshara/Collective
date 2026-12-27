<?php
namespace Collective;

/**
 * Writes the answer to a command in another form, for programs: json, csv, markdown, or only the numbers of the ideas, which
 * another command can take.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     $say = static fn (string ...$words) => Command::written(Command::run($command = Command::read($words), ada()), $command->form);
 *     $say('posts', 'as', 'numbers') === (string) $post->id  →  true
 *     json_decode($say('like', (string) $post->id, 'as', 'json'), true)['ok']  →  true
 *     str_contains($say('posts', 'as', 'csv'), 'Roses')  →  true
 *     str_starts_with($say((string) $post->id, 'as', 'markdown'), '---')  →  true
 *     $say('posts', 'as', 'nonsense')  →  throws
 */
return function (Outcome|View|Idea|string $answer, string $form): string {
    $json = static fn (mixed $value) => json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($answer instanceof Outcome || is_string($answer)) {
        if ($form === 'numbers' && $answer instanceof Outcome) { return implode("\n", $answer->made?->id ? [$answer->made->id] : $answer->done); }
        if ($form !== 'json') { throw new Problem(t('This answer can only be had as: {list}.', ['list' => $answer instanceof Outcome ? 'json, numbers' : 'json'])); }
        return $json($answer instanceof Outcome ? $answer->toArray() : ['text' => $answer]);
    }
    if ($form === 'numbers') { return implode("\n", $answer instanceof Idea ? [$answer->id] : array_keys($answer->find->ideas($answer->size(), ($answer->page - 1) * $answer->size()))); }
    $for = $answer instanceof Idea ? ['idea', 'export'] : ['export', 'feed'];
    foreach ($for as $one) { if ($format = Format::of($form, $one)) { break; } }
    if (! $format) {
        $names = array_keys(array_filter(Formats::all(), static fn ($word) => array_intersect((array) $word->for, $for)));
        throw new Problem(t('This answer can only be had as: {list}.', ['list' => implode(', ', ['numbers', ...$names])]));
    }
    if ($answer instanceof Idea) { return Format::write($format, [$answer], ['single' => true, 'kinds' => [$answer->kind], 'title' => $answer->headline(), 'language' => $answer->language ?: Text::language(), 'network' => (string) Setting::get('name'), 'address' => $answer->url(true)]); }
    $ideas = Idea::warm($answer->find->ideas($answer->size(), ($answer->page - 1) * $answer->size()));
    $page = Page::find((string) parse_url($answer->path, PHP_URL_PATH) ?: '/') ?? Page::find('/');
    return Format::write($format, $ideas, ['kinds' => array_values(array_unique(array_map(static fn ($idea) => $idea->kind, $ideas)))] + Format::about($page, $answer, $ideas, $answer->count() > $answer->page * $answer->size()));
};
