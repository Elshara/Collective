<?php
namespace Collective;

/**
 * Writes a thing as a chapter. What a book cannot do, such as players of other websites and forms, becomes a link or is left
 * out. Comments stand at the end of the chapter.
 *
 *     make('article', ['title' => 'Roses & more', 'text' => '<p>Red<br>and <b>white</b></p><iframe src="https://video.example/1" title="Film"></iframe>'], ada());
 *     $archive = new Archive(Export::begin(ada(), ['what' => 'mine', 'kinds' => ['article']], 'book')->work(5)->written(), 'x.epub');
 *     [$archive->names()[0], str_contains($archive->text('chapter-1.xhtml'), '<p>Red<br/>and <b>white</b></p>'), str_contains($archive->text('contents.xhtml'), 'Roses &amp; more')]  →  ['mimetype', true, true]
 */
return function (Export $export, Thing $thing, array $about): bool {
    if (in_array($thing->kind, ['person', 'message'], true) || $thing->parent && empty($about['isAnswer'])) { return false; }
    $safe = static fn (string $text) => htmlspecialchars($text, ENT_XML1 | ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    $strict = static fn (string $html): string => $export->local(Xml::strict(preg_replace('~<iframe\b[^>]*\ssrc="([^"]*)"[^>]*?(?:\stitle="([^"]*)")?[^>]*>.*?</iframe>~is', '<p><a href="$1">$1</a></p>', $html)), '', 1200);
    if (! empty($about['isAnswer'])) { return true; } // they are written together with what they are about
    $number = 1 + count(array_filter(explode("\n", $export->part('.chapters'))));
    $title = $thing->headline(120);
    $body = '<h1>' . $safe($title) . '</h1><p class="when">' . $safe($thing->author()->title . ' · ' . Time::date($thing->published ?: $thing->created, t('j F Y'))) . '</p>' . $strict($thing->abroad());
    if (! empty($about['answers']) && $thing->replies) {
        $body .= '<h2>' . $safe(t('Comments')) . '</h2>';
        foreach (Find::kind('comment', ['answers' => true, 'root' => $thing->id, 'sort' => 'oldest'])->things(500) as $answer) { $body .= '<div class="answer"><p class="when">' . $safe($answer->author()->title . ' · ' . Time::date($answer->published, t('j F Y'))) . '</p>' . $strict(Text::absolute($answer->text)) . '</div>'; }
    }
    $export->put("chapter-$number.xhtml", Formats::get('book')->page($title, $body, $thing->language ?: $about['language']));
    $export->add('.chapters', "$number\t" . str_replace(["\n", "\t"], ' ', $title) . "\n");
    return true;
};
