<?php
namespace Collective;
return ['title' => 'From another website', 'icon' => 'globe', 'group' => 'media', 'order' => 6, 'bar' => 2, 'about' => 'A video, a song, a map, a post: paste its address or the code that the website offers', 'words' => 'embed iframe youtube spotify soundcloud vimeo mastodon map code', 'is' => 'iframe.embed',
    'fields' => ['address' => ['title' => 'Address or code', 'type' => 'plain', 'required' => true, 'most' => 10000], 'title' => ['title' => 'What is it?', 'most' => 200, 'help' => 'For people who cannot see it']],
    'make' => static function (array $values): Html {
        $given = trim($values['address']);
        $embed = str_contains($given, '<') ? Embed::fromCode($given) : Embed::fromUrl($given);
        if ($embed) { return Html::raw($embed->html($values['title'] ?: $embed->provider)); }
        if (str_contains($given, '<')) {
            $html = Markup::clean($given);
            if (Markup::find(Markup::tree($html), 'iframe', 'video', 'audio', 'blockquote', 'img')) { return Html::raw($html); }
            throw new Problem(t('This code cannot be shown here.'), 'address');
        }
        $address = Tool::address($given);
        if ($media = Tool::media($address, $values['title'])) { return $media; }
        // Moderators may show any website; from others, a link is what remains
        if (Person::current()->may('embed_anything') && str_starts_with($address, 'https://')) { return Html::iframe(['class' => 'embed', 'src' => $address, 'title' => $values['title'] ?: (string) parse_url($address, PHP_URL_HOST), 'width' => 800, 'height' => 500, 'loading' => 'lazy']); }
        return Html::p(Html::a(['class' => 'card', 'href' => $address], $values['title'] ?: preg_replace('@^https?://(www\.)?|/$@', '', $address)));
    },
    'read' => static fn (object $node): array => ['address' => Embed::fromUrl($node->has['src'] ?? '')->page ?? $node->has['src'] ?? '', 'title' => $node->has['title'] ?? '']];
