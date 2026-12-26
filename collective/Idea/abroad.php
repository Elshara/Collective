<?php
namespace Collective;

/**
 * Returns the whole idea as HTML that stands on its own, for people who read it somewhere else: feeds, mails, search
 * engines, other networks, exports. With complete addresses, and without anything that needs this network's styles.
 * $without leaves something out: "cover", "values" (what is in the other fields) or "contents" (what the kind adds, such as
 * the pictures of an album).
 *
 *     $photo = make('photo', ['title' => 'Roses', 'image' => ['url' => '/files/a/roses.jpg', 'type' => 'image/jpeg', 'alt' => 'Red roses'], 'text' => '<p>For <a href="/@ada">Ada</a></p>']);
 *     $photo->abroad()  →  '<figure><img src="https://network.example/files/a/roses.jpg?width=1200" alt="Red roses"></figure><p>For <a href="https://network.example/@ada">Ada</a></p>'
 *     make('product', ['title' => 'Spade', 'text' => '', 'price' => ['amount' => '5.00', 'currency' => 'EUR'], 'deal' => 'sell'])->abroad()  →  '<ul><li><b>What is it?</b> For sale</li><li><b>Price:</b> €5</li></ul>'
 *     $original = make('post', ['title' => 'Slugs', 'text' => '<p>Beer</p>'], ben());
 *     str_contains(make('post', ['shared' => $original->id, 'text' => '<p>Look</p>'], ada())->abroad(), '<blockquote cite="https://network.example/posts/')  →  true
 *     $event = make('event', ['title' => 'E', 'text' => '<p>x</p>', 'time' => ['from' => 1800000000], 'where' => 'spot', 'spot' => ['address' => 'Rome']], ada());
 *     [str_contains($event->abroad(), 'Rome'), $event->abroad(['values'])]  →  [true, '<p>x</p>']
 */
return function (Idea $idea, array $without = []): string {
    $parts = $lines = [];
    $file = static function (array $file): Html {
        $type = (string) ($file['type'] ?? '');
        $name = (string) ($file['alt'] ?? '') ?: (string) ($file['name'] ?? '');
        $url = (string) $file['url'];
        if (str_starts_with($type, 'image/')) { return Html::figure(Html::img(['src' => File::resized($url, 1200), 'alt' => (string) ($file['alt'] ?? '')])); }
        if (str_starts_with($type, 'video/')) { return Html::video(['src' => $url, 'controls' => true], Html::a($name ?: t('Video'), ['href' => $url])); }
        if (str_starts_with($type, 'audio/')) { return Html::audio(['src' => $url, 'controls' => true], Html::a($name ?: t('Sound'), ['href' => $url])); }
        return Html::p(Html::a($name ?: t('File'), ['href' => $url]));
    };
    foreach (Field::all($idea->kind) as $name => $field) {
        if ($field->auto || $field->show === 'none' || in_array($name, ['title', 'tags', ...$without], true)) { continue; }
        $value = $idea->$name;
        if ($value === null || $value === '' || $value === [] || ! $field->applies($idea->data + $idea->row()) || ! Field::visible($field, $idea)) { continue; }
        $type = $field->type();
        if ($type->is('files')) { $parts[] = Html::join(array_map($file, File::list($value))); }
        elseif ($type->is('rich') && is_string($value)) { $parts[] = Html::raw(preg_replace('@<iframe class="program"[^>]*title="([^"]*)"[^>]*></iframe>@', '<p><a href="' . htmlspecialchars($idea->url()) . '">$1</a></p>', Text::living(Sentence::plain($value)))); }
        elseif (in_array('values', $without, true)) { continue; }
        elseif (($type->is('embed') || $type->is('web')) && is_string($value) && $value[0] !== '<') { $parts[] = Html::p(Html::a($value, ['href' => $value])); }
        elseif (($text = Text::plain($field->show($value, $idea))) !== '') { $title = t((string) $field->title); $lines[] = Html::li(Html::b($title . (preg_match('/\pP$/u', $title) ? '' : ':')), " $text"); }
    }
    if ($lines) { $parts[] = Html::ul($lines); }
    if (! in_array('contents', $without, true) && $idea->word()->can('abroad')) { $parts[] = $idea->word()->abroad($idea); }
    if ($idea->shared && ($shared = Idea::get((int) $idea->shared)) && Person::current()->sees($shared)) {
        $author = $shared->author();
        $parts[] = Html::blockquote(['cite' => $shared->anchor()], Html::p(Html::a($author->title, ['href' => $author->url()]), ': ', Html::a($shared->headline(), ['href' => $shared->url()])), Html::raw($shared->shared ? '' : $shared->abroad()));
    }
    return Text::absolute((string) Html::join($parts));
};
