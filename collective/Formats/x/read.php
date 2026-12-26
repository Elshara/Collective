<?php
namespace Collective;

/**
 * Reads the posts in an archive from X. See the longer example in test/words/Formats/x/read.php
 */
return function (Archive $files): \Generator {
    $word = Formats::get('x');
    $account = [];
    foreach ($files->names('~(^|/)account\.js$~') as $name) { foreach (Json::items($files->take($name)) as $one) { $account = (array) ($one['account'] ?? []); break; } }
    $me = (string) ($account['accountId'] ?? '');
    $user = (string) ($account['username'] ?? 'i/web');
    $person = array_filter(['name' => (string) ($account['username'] ?? ''), 'title' => (string) ($account['accountDisplayName'] ?? ''), 'url' => $user === 'i/web' ? '' : "https://x.com/$user", 'isMe' => true]);
    // The files of a post begin with its number
    $media = [];
    foreach ($files->names('~(^|/)tweets?_media/\d+-~') as $name) { $media[strtok(basename($name), '-')][] = $name; }
    foreach ([...$files->names('~(^|/)(tweets?|tweets?-part\d+)\.js$~'), ...$files->names('~(^|/)data/js/tweets/\d{4}_\d{2}\.js$~')] as $name) {
        foreach (Json::items($files->take($name)) as $one) {
            $post = (array) ($one['tweet'] ?? $one);
            $id = (string) ($post['id_str'] ?? $post['id'] ?? '');
            if ($id === '') { continue; }
            $text = (string) ($post['full_text'] ?? $post['text'] ?? '');
            $reply = (string) ($post['in_reply_to_status_id_str'] ?? $post['in_reply_to_status_id'] ?? '');
            $isOwn = $reply !== '' && $me !== '' && (string) ($post['in_reply_to_user_id_str'] ?? $post['in_reply_to_user_id'] ?? '') === $me;
            $isRepeat = str_starts_with($text, 'RT @') || isset($post['retweeted_status']);
            $list = [];
            $about = (array) ($post['extended_entities']['media'] ?? $post['entities']['media'] ?? []);
            foreach ($media[$id] ?? [] as $n => $path) { $list[] = ['source' => $path, 'alt' => (string) ($about[$n]['ext_alt_text'] ?? '')]; }
            if (! $list) { foreach ($about as $one) { $list[] = ['source' => (string) ($one['media_url_https'] ?? $one['media_url'] ?? ''), 'alt' => '']; } }
            $source = $isRepeat ? $post['entities']['urls'][0]['expanded_url'] ?? "https://x.com/$user/status/$id" : '';
            yield ['id' => $id, 'url' => "https://x.com/$user/status/$id", 'kind' => $isRepeat ? 'repeat' : ($isOwn ? 'comment' : ($reply !== '' ? 'answer' : 'post')), 'text' => $word->text($post), 'published' => strtotime((string) ($post['created_at'] ?? '')) ?: null, 'about' => $isOwn ? $reply : null, 'person' => $person,
                'language' => in_array($post['lang'] ?? '', ['und', 'zxx', 'qme', 'qst', 'qht', 'art', ''], true) ? '' : (string) $post['lang'], 'tags' => array_map(static fn ($tag) => (string) ($tag['text'] ?? ''), (array) ($post['entities']['hashtags'] ?? [])), 'files' => $isRepeat ? [] : $list,
                'values' => array_filter(['web' => $isRepeat ? $source : ($reply !== '' && ! $isOwn ? 'https://x.com/' . ($post['in_reply_to_screen_name'] ?? 'i/web') . "/status/$reply" : '')])];
        }
    }
};
