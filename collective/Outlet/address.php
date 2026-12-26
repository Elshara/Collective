<?php
namespace Collective;

/**
 * Returns the address with which another network opens a new post about an idea, or '' if it lacks something.
 *
 *     $article = make('article', ['title' => 'Roses & thorns', 'text' => '']);
 *     Outlet::address(Outlets::get('bluesky'), $article) === 'https://bsky.app/intent/compose?text=' . rawurlencode("Roses & thorns\n" . $article->url(true))  →  true
 *     Outlet::address(Outlets::get('mastodon'), $article)  →  ''
 *     str_starts_with(Outlet::address(Outlets::get('mastodon'), $article, 'garden.social'), 'https://garden.social/share?text=Roses')  →  true
 *     Outlet::address(Outlets::get('pinterest'), $article)  →  ''
 */
return function (Word $outlet, Idea $idea, string $server = ''): string {
    if ($outlet->asks && $server === '') { return ''; }
    $origin = Request::origin();
    $url = $idea->url(true);
    $title = $idea->headline(200);
    // A name says more than the first words of a text
    $text = $idea->title !== '' ? $title : Text::excerpt($idea->text, 200);
    $picture = $idea->picture === '' ? '' : (str_starts_with($idea->picture, '/') ? $origin . $idea->picture : $idea->picture);
    if ($outlet->needs === 'picture' && $picture === '') { return ''; }
    $values = ['url' => $url, 'title' => $title, 'text' => $text, 'words' => trim("$text\n$url"), 'picture' => $picture];
    $address = (string) preg_replace_callback('/\{(url|title|text|words|picture)\}/', static fn ($match) => rawurlencode($values[$match[1]]), str_replace('{server}', $server, (string) $outlet->pattern));
    return preg_match('@^(?:https?://[^/]|mailto:|sms:|tg:|web\+)@i', $address) ? $address : '';
};
