<?php
namespace Collective;

/**
 * Reads the posts in the file of an account at Bluesky. See the longer example in test/words/Formats/bluesky/read.php
 */
return function (Archive $files): \Generator {
    $word = Formats::get('bluesky');
    $records = $word->records($files->take($files->names()[0]));
    $me = $records['']['did'];
    $profile = $records['app.bsky.actor.profile/self'] ?? [];
    $person = array_filter(['title' => (string) ($profile['displayName'] ?? ''), 'url' => "https://bsky.app/profile/$me", 'isMe' => true]);
    $address = static fn (string $uri): string => preg_replace('~^at://([^/]+)/app\.bsky\.feed\.post/~', 'https://bsky.app/profile/$1/post/', $uri);
    $picture = static fn (mixed $image): string => isset($image['ref']['$link']) ? "https://cdn.bsky.app/img/feed_fullsize/plain/$me/" . $word->address($image['ref']['$link']) . '@jpeg' : '';
    foreach ($records as $name => $one) {
        if (! str_starts_with($name, 'app.bsky.feed.')) { continue; }
        $key = basename($name);
        $time = strtotime((string) ($one['createdAt'] ?? '')) ?: null;
        if (str_starts_with($name, 'app.bsky.feed.repost/')) { yield ['id' => $key, 'kind' => 'repeat', 'published' => $time, 'person' => $person, 'values' => ['web' => $address((string) ($one['subject']['uri'] ?? ''))]]; continue; }
        if (! str_starts_with($name, 'app.bsky.feed.post/')) { continue; }
        $embed = (array) ($one['embed'] ?? []);
        $media = (array) ($embed['media'] ?? $embed);
        $reply = (string) ($one['reply']['parent']['uri'] ?? '');
        $isOwn = str_starts_with($reply, "at://$me/");
        $text = $word->text($one);
        $list = [];
        foreach ((array) ($media['images'] ?? []) as $image) { $list[] = ['source' => $picture($image['image'] ?? null), 'alt' => (string) ($image['alt'] ?? ''), 'type' => 'image/jpeg']; }
        if (! empty($media['external']['uri'])) { $text .= '<p><a href="' . htmlspecialchars((string) $media['external']['uri']) . '">' . htmlspecialchars((string) ($media['external']['title'] ?? '') ?: (string) $media['external']['uri']) . '</a></p>'; }
        $quoted = (string) ($embed['record']['uri'] ?? $embed['record']['record']['uri'] ?? '');
        if ($quoted !== '') { $text .= '<p><a href="' . htmlspecialchars($address($quoted)) . '">' . htmlspecialchars($address($quoted)) . '</a></p>'; }
        $tags = (array) ($one['tags'] ?? []);
        foreach ((array) ($one['facets'] ?? []) as $facet) { foreach ((array) ($facet['features'] ?? []) as $what) { if (isset($what['tag'])) { $tags[] = (string) $what['tag']; } } }
        yield ['id' => $key, 'url' => "https://bsky.app/profile/$me/post/$key", 'kind' => $isOwn ? 'comment' : ($reply !== '' ? 'answer' : 'post'), 'text' => $text, 'published' => $time, 'about' => $isOwn ? basename($reply) : null, 'person' => $person, 'language' => (string) ($one['langs'][0] ?? ''), 'tags' => $tags, 'files' => $list, 'values' => array_filter(['web' => $reply !== '' && ! $isOwn ? $address($reply) : ''])];
    }
};
