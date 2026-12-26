<?php
namespace Collective;

/**
 * Markdown with the facts at the top (YAML), as writing programs, wikis, website builders and AI assistants like it. What the
 * network adds by itself (the pictures of an album, the comments) stands after a mark, so that it is left out when somebody
 * brings the file back.
 */
return ['title' => 'Markdown', 'about' => 'For writing programs, wikis and AI assistants', 'icon' => 'file-text', 'ending' => 'md', 'type' => 'text/markdown; charset=utf-8', 'for' => ['thing', 'export'], 'rank' => 9, 'order' => 21,
    'item' => static function (Thing $thing, array $about): string {
        $line = static fn (string $name, mixed $value) => $value === null || $value === '' || $value === [] ? '' : "$name: " . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
        // Links keep only their address: classes would make them HTML
        $plain = static fn (string $html) => preg_replace('~(<a\b[^>]*?)\s(?:class|rel|target)="[^"]*"~', '$1', preg_replace('~(<a\b[^>]*?)\s(?:class|rel|target)="[^"]*"~', '$1', $html));
        $time = $thing->published ?: $thing->created;
        $place = $thing->place ? Thing::get($thing->place) : null;
        $cover = ($field = Field::asked($thing->kind)['cover'] ?? null) && $field->type()->is('files') ? File::list($thing->cover)[0]['url'] ?? '' : '';
        $text = ($about['n'] ?? 0 ? "\n\n" : '') . "---\n" . $line('title', $thing->title) . $line('kind', $thing->kind) . $line('url', $thing->url(true)) . ($thing->kind === 'person' ? $line('name', $thing->name) : $line('author', $thing->author()->title)) . ($place?->kind === 'space' ? $line('space', $place->title) : '') . $line('about', $thing->parent ? Thing::get($thing->parent)?->url(true) : null)
            . $line('date', Time::iso($time)) . ($thing->changed > $time + 60 ? $line('changed', Time::iso($thing->changed)) : '') . $line('summary', $thing->summary) . $line('cover', $cover === '' || preg_match('~^https?://~', $cover) ? $cover : Request::origin() . $cover) . $line('tags', $thing->tags()) . $line('language', $thing->language)
            . $line('draft', $thing->state === 'draft' ?: null) . $line('state', in_array($thing->state, ['draft', 'public'], true) ? '' : $thing->state) . $line('audience', $thing->audience === 'everyone' ? '' : $thing->audience);
        foreach (Format::values($thing) as $name => $value) { $text .= $line($name, $value); }
        $text .= $line('holds', array_values(array_filter(array_map(static fn ($one) => Person::current()->sees($one) ? $one->url(true) : null, Thing::many($thing->held())))));
        $text .= "---\n\n" . ($thing->title === '' ? '' : '# ' . trim(preg_replace('/\s+/', ' ', $thing->title)) . "\n\n") . Markup::written($plain($thing->abroad(['cover', 'values', 'contents', 'summary'])), 'markdown') . "\n";
        $contents = $thing->word()->can('abroad') ? trim(Markup::written($plain(Text::absolute((string) $thing->word()->abroad($thing))), 'markdown')) : '';
        if ($contents !== '') { $text .= "\n<!-- contents -->\n\n$contents\n"; }
        // A question is worth little without its answers
        if (! empty($about['single']) && $thing->replies) {
            $answers = Find::kind('comment', ['answers' => true, 'root' => $thing->id, 'sort' => 'oldest'])->things(200);
            if ($answers) { $text .= "\n<!-- comments -->\n\n## " . t('Comments') . "\n"; }
            foreach (Thing::warm($answers) as $answer) { $text .= "\n**" . $answer->author()->title . '** (' . Time::iso($answer->published) . ($answer->accepted ? ', ' . t('Solution') : '') . "):\n\n" . preg_replace('/^(?=.)/m', $answer->parent === $thing->id ? '' : '> ', Markup::written($plain(Text::absolute($answer->text)), 'markdown')) . "\n"; }
        }
        return $text;
    }];
