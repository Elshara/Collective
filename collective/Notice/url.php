<?php
namespace Collective;

/**
 * Returns the address to which a notice leads.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); $reply = Action::run('reply', $post, ['text' => 'x'], ben())->made;
 *     Notice::url(Notice::of(ada())[0]) === "/posts/$post->id-roses#thing-$reply->id"  →  true
 */
return function (array $row): string {
    $notice = Notices::get($row['type']);
    $opens = (string) $notice->opens;
    if ($opens !== '' && $opens[0] === '/') { return $opens; }
    $thing = Thing::get((int) ($row['data']['at'] ?? 0)) ?? ($row['thing'] ? Thing::get($row['thing']) : null);
    if (isset($row['data']['address'])) { return (string) $row['data']['address']; }
    if ($row['type'] === 'follow' && $row['actor'] && $row['thing'] === $row['person']) { $thing = Thing::get($row['actor']); }
    return $thing ? $thing->url() . ($opens !== '' ? "/$opens" : '') : '/notices';
};
