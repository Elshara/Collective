<?php
namespace Collective;

/**
 * Reads the posts in a backup from Tumblr. The texts are often in an archive inside of the archive.
 *
 *     $page = '<!DOCTYPE HTML><html><head><meta charset="utf-8"><link rel="stylesheet" href="../style.css"></head><body><h1>Roses</h1><img src="../../media/165436345_0.jpg" alt="A rose"><div class="caption"><p>Red</p></div><div id="footer"><span id="timestamp"> May 1st, 2019 10:00am </span><span class="tag">garden</span></div></body></html>';
 *     $files = archive(['posts/html/165436345.html' => $page, 'media/165436345_0.jpg' => 'x']);
 *     $one = iterator_to_array(Formats::get('tumblr')->read($files), false)[0];
 *     [$one['kind'], $one['title'], $one['tags'], $one['published'], $one['text'], $one['base']]  →  ['post', 'Roses', ['garden'], 1556704800, '<img src="../../media/165436345_0.jpg" alt="A rose"><div class="caption"><p>Red</p></div>', 'posts/html']
 *     $files = archive(['posts/posts.zip' => implode('', iterator_to_array(Archive::pack(['html/5.html' => $page]), false)), 'media/x.jpg' => 'x']);
 *     iterator_to_array(Formats::get('tumblr')->read($files), false)[0]['id']  →  '5'
 */
return function (Archive $files): \Generator {
    $inner = $files->names('~(^|/)posts\.zip$~')[0] ?? '';
    $from = $inner === '' ? $files : new Archive($files->take($inner), 'posts.zip');
    foreach ($from->names('~(^|/)\d+\.html$~') as $name) {
        $page = Xml::page($from->text($name));
        $time = trim((string) $page->evaluate("string(//*[@id='timestamp'])"));
        $tags = [];
        foreach ($page->query("//*[@id='footer']//*[@class='tag']") as $tag) { $tags[] = trim($tag->textContent, " \n\t#"); }
        $head = $page->query('//body/h1')->item(0);
        $title = trim((string) $head?->textContent);
        foreach ([$head, $page->query("//*[@id='footer']")->item(0)] as $node) { $node?->parentNode->removeChild($node); }
        $text = Xml::inner($page->query('//body')->item(0));
        yield ['id' => basename($name, '.html'), 'kind' => $title !== '' && mb_strlen(strip_tags($text)) > 1500 ? 'article' : 'post', 'title' => $title, 'text' => $text, 'tags' => $tags, 'published' => strtotime(preg_replace('/(\d)(st|nd|rd|th)\b/', '$1', $time) . ' UTC') ?: null, 'person' => ['isMe' => true], 'base' => 'posts/html'];
    }
};
