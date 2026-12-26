<?php
namespace Collective;

/**
 * Markdown with the facts at the top (YAML), as writing programs, wikis, website builders and AI assistants like it. What the
 * network adds by itself (the pictures of an album, the comments) stands after a mark, so that it is left out when somebody
 * brings the file back.
 */
return ['title' => 'Markdown', 'about' => 'For writing programs, wikis and AI assistants', 'icon' => 'file-text', 'ending' => 'md', 'type' => 'text/markdown; charset=utf-8', 'for' => ['idea', 'export'], 'rank' => 9, 'order' => 21,
    'item' => static function (Idea $idea, array $about): string {
        $line = static fn (string $name, mixed $value) => $value === null || $value === '' || $value === [] ? '' : "$name: " . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
        // Links keep only their address: classes would make them HTML
        $plain = static fn (string $html) => preg_replace('~(<a\b[^>]*?)\s(?:class|rel|target)="[^"]*"~', '$1', preg_replace('~(<a\b[^>]*?)\s(?:class|rel|target)="[^"]*"~', '$1', $html));
        $time = $idea->published ?: $idea->created;
        $place = $idea->place ? Idea::get($idea->place) : null;
        $cover = ($field = Field::asked($idea->kind)['cover'] ?? null) && $field->type()->is('files') ? File::list($idea->cover)[0]['url'] ?? '' : '';
        $text = ($about['n'] ?? 0 ? "\n\n" : '') . "---\n" . $line('title', $idea->title) . $line('kind', $idea->kind) . $line('url', $idea->url(true)) . ($idea->kind === 'person' ? $line('name', $idea->name) : $line('author', $idea->author()->title)) . ($place?->kind === 'space' ? $line('space', $place->title) : '') . $line('about', $idea->parent ? Idea::get($idea->parent)?->url(true) : null)
            . $line('date', Time::iso($time)) . ($idea->changed > $time + 60 ? $line('changed', Time::iso($idea->changed)) : '') . $line('summary', $idea->summary) . $line('cover', $cover === '' || preg_match('~^https?://~', $cover) ? $cover : Request::origin() . $cover) . $line('tags', $idea->tags()) . $line('language', $idea->language)
            . $line('draft', $idea->state === 'draft' ?: null) . $line('state', in_array($idea->state, ['draft', 'public'], true) ? '' : $idea->state) . $line('audience', $idea->audience === 'everyone' ? '' : $idea->audience);
        foreach (Format::values($idea) as $name => $value) { $text .= $line($name, $value); }
        $text .= $line('holds', array_values(array_filter(array_map(static fn ($one) => Person::current()->sees($one) ? $one->url(true) : null, Idea::many($idea->held())))));
        $text .= "---\n\n" . ($idea->title === '' ? '' : '# ' . trim(preg_replace('/\s+/', ' ', $idea->title)) . "\n\n") . Markup::written($plain($idea->abroad(['cover', 'values', 'contents', 'summary'])), 'markdown') . "\n";
        $contents = $idea->word()->can('abroad') ? trim(Markup::written($plain(Text::absolute((string) $idea->word()->abroad($idea))), 'markdown')) : '';
        if ($contents !== '') { $text .= "\n<!-- contents -->\n\n$contents\n"; }
        // A question is worth little without its answers
        if (! empty($about['single']) && $idea->replies) {
            $answers = Find::kind('comment', ['answers' => true, 'root' => $idea->id, 'sort' => 'oldest'])->ideas(200);
            if ($answers) { $text .= "\n<!-- comments -->\n\n## " . t('Comments') . "\n"; }
            foreach (Idea::warm($answers) as $answer) { $text .= "\n**" . $answer->author()->title . '** (' . Time::iso($answer->published) . ($answer->accepted ? ', ' . t('Solution') : '') . "):\n\n" . preg_replace('/^(?=.)/m', $answer->parent === $idea->id ? '' : '> ', Markup::written($plain(Text::absolute($answer->text)), 'markdown')) . "\n"; }
        }
        return $text;
    }];
