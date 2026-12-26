<?php
namespace Collective;

/**
 * Receives what somebody shares from another program or from the browser: an address becomes a link, everything else a
 * post. The form opens filled in, and nothing is posted without looking at it.
 */
return ['title' => 'Share here', 'who' => ['member'], 'show' => static function (Page $page): mixed {
    $page->isIndexed = false;
    [$title, $text, $url] = [Input::text('title'), Input::text('text'), Input::text('url')];
    // Phones often put the address into the text
    if ($url === '' && preg_match('@\bhttps?://[^\s<>"]+@i', $text, $match)) { $url = $match[0]; $text = trim(str_replace($url, '', $text)); }
    if (! preg_match('@^https?://@i', $url)) { $url = ''; }
    $kind = $url !== '' && isset(Kind::used()['bookmark']) && empty($page->query['files']) ? 'bookmark' : 'post';
    if ($kind === 'post' && $url !== '') { $text = trim("$text\n$url"); }
    $asked = ['kind' => $kind, 'title' => $title, 'text' => $text === '' ? '' : (string) Html::p($text), 'web' => $kind === 'bookmark' ? $url : '', 'taken' => (int) ($page->query['files'] ?? 0) ?: ''];
    return $page->go('/do/publish?' . http_build_query(array_filter($asked, static fn ($value) => $value !== '')));
}];
