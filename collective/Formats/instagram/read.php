<?php
namespace Collective;

/**
 * Reads what somebody has posted on Instagram and Threads.
 *
 *     $one = ['media' => [['uri' => 'media/a.jpg', 'creation_timestamp' => 1682935200, 'title' => "Gr\u{C3}\u{BC}n #roses"]]];
 *     $two = ['media' => [['uri' => 'media/b.jpg', 'creation_timestamp' => 1682935300, 'title' => ''], ['uri' => 'media/c.mp4', 'creation_timestamp' => 1682935300]], 'title' => 'Two', 'creation_timestamp' => 1682935300];
 *     $files = archive(['content/posts_1.json' => json_encode([$one, $two]), 'content/stories.json' => '{"ig_stories": [{"uri": "media/d.jpg", "creation_timestamp": 1682935400, "title": "Sun"}]}', 'threads/threads_and_replies.json' => '{"text_post_app_text_posts": [{"media": [{"uri": "", "creation_timestamp": 1682935500, "title": "Only words"}]}]}']);
 *     $records = iterator_to_array(Formats::get('instagram')->read($files), false);
 *     array_map(fn ($one) => [$one['kind'], $one['text'], array_column($one['files'], 'source'), $one['tags']], $records)  →  [['post', 'Grün #roses', ['media/a.jpg'], ['roses']], ['post', 'Two', ['media/b.jpg', 'media/c.mp4'], []], ['story', 'Sun', ['media/d.jpg'], []], ['post', 'Only words', [], []]]
 */
return function (Archive $files): \Generator {
    $fixed = Formats::get('facebook')->part('fixed');
    $lists = ['~(^|/)(content|media)/posts_\d+\.json$~' => ['', 'post'], '~(^|/)(content|media)/reels\.json$~' => ['ig_reels_media', 'post'], '~(^|/)(content|media)/igtv_videos\.json$~' => ['ig_igtv_media', 'video'], '~(^|/)(content|media)/stories\.json$~' => ['ig_stories', 'story'], '~(^|/)threads/threads_and_replies\.json$~' => ['text_post_app_text_posts', 'post']];
    foreach ($lists as $pattern => [$key, $kind]) {
        foreach ($files->names($pattern) as $name) {
            foreach (Json::items($files->take($name), $key) as $one) {
                if (! is_array($one)) { continue; }
                $one = $fixed($one);
                $media = isset($one['media']) ? array_values((array) $one['media']) : [$one];
                $text = (string) ($one['title'] ?? '') ?: (string) ($media[0]['title'] ?? '');
                $time = (int) ($one['creation_timestamp'] ?? $media[0]['creation_timestamp'] ?? 0);
                $list = [];
                foreach ($media as $file) { if (! empty($file['uri'])) { $list[] = ['source' => (string) $file['uri'], 'alt' => '']; } }
                if ($text === '' && ! $list) { continue; }
                preg_match_all('/(?<![\w&\/])#([\p{L}\p{N}_]+)/u', $text, $tags);
                yield ['id' => "$kind:$time:" . md5($text . json_encode($list)), 'kind' => $kind, 'title' => $kind === 'video' ? Text::excerpt($text, 100) : '', 'text' => $text, 'format' => 'plain', 'tags' => $tags[1], 'published' => $time ?: null, 'person' => ['isMe' => true], 'files' => $list];
            }
        }
    }
};
