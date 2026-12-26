<?php
namespace Collective;

/**
 * Reads stories from Medium. A text without a headline is a response to somebody else.
 *
 *     $page = '<!DOCTYPE html><html><head><title>Roses</title></head><body><article class="h-entry"><header><h1 class="p-name">Roses</h1></header><section data-field="subtitle" class="p-summary">Red ones</section><section data-field="body" class="e-content"><section class="section"><div class="section-inner"><h3 class="graf">Roses</h3><p class="graf">Text</p><figure><img src="https://cdn-images-1.medium.com/a.jpg"></figure></div></section></section><footer><p>By <a href="https://medium.com/@ada" class="p-author h-card">Ada</a> on <a href="https://medium.com/p/abcdef123456"><time class="dt-published" datetime="2019-05-01T10:00:00.000Z">May 1, 2019</time></a>.</p><p><a href="https://medium.com/@ada/roses-abcdef123456" class="p-canonical">Canonical link</a></p></footer></article></body></html>';
 *     [$one, $two] = iterator_to_array(Formats::get('medium')->read(archive(['posts/2019-05-01_Roses-abcdef123456.html' => $page, 'posts/draft_Later-abcdef123457.html' => $page])), false);
 *     [$one['title'], $one['summary'], $one['published'], $one['url'], $one['person']['title'], $two['state']]  →  ['Roses', 'Red ones', 1556704800, 'https://medium.com/@ada/roses-abcdef123456', 'Ada', 'draft']
 *     str_contains($one['text'], '<h3')  →  false
 */
return function (Archive $files): \Generator {
    foreach ($files->names('~(^|/)posts/[^/]+\.html$~') as $name) {
        $one = Xml::entry(Xml::page($files->text($name)));
        // The headline stands in the text once more
        $one['text'] = preg_replace('~<h[34]\b[^>]*>\s*' . preg_quote(htmlspecialchars($one['title'], ENT_NOQUOTES), '~') . '\s*</h[34]>~u', '', $one['text'], 1) ?? $one['text'];
        $isDraft = str_starts_with(basename($name), 'draft_');
        yield ['id' => preg_match('/-([0-9a-f]{10,12})\.html$/', $name, $match) ? $match[1] : $name, 'kind' => 'article', 'state' => $isDraft ? 'draft' : 'public', 'person' => ['isMe' => true] + $one['person']] + $one;
    }
};
