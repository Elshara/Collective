<?php
namespace Collective;

/**
 * Returns the address to which a notice leads.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); $reply = Action::run('reply', $post, ['text' => 'x'], ben())->made;
 *     Notice::url(Notice::of(ada())[0]) === "/posts/$post->id-roses#idea-$reply->id"  →  true
 */
return function (array $row): string {
    $notice = Notices::get($row['type']);
    $opens = (string) $notice->opens;
    if ($opens !== '' && $opens[0] === '/') { return $opens; }
    $idea = Idea::get((int) ($row['data']['at'] ?? 0)) ?? ($row['idea'] ? Idea::get($row['idea']) : null);
    if (isset($row['data']['address'])) { return (string) $row['data']['address']; }
    if ($row['type'] === 'follow' && $row['actor'] && $row['idea'] === $row['person']) { $idea = Idea::get($row['actor']); }
    return $idea ? $idea->url() . ($opens !== '' ? "/$opens" : '') : '/notices';
};
