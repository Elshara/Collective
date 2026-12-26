<?php
namespace Collective;
return ['title' => 'Sound', 'icon' => 'music', 'group' => 'media', 'order' => 4, 'about' => 'A song, a recording, or the address of one', 'words' => 'audio music podcast mp3', 'is' => 'figure:has(> audio), audio',
    'fields' => ['file' => ['title' => 'File', 'type' => 'sound'], 'address' => ['title' => 'Or its address', 'keys' => 'url', 'most' => 2000, 'example' => 'https://', 'when' => [['file', 'empty']]], 'caption' => ['title' => 'Title', 'most' => 1000], 'loop' => ['title' => 'Begin again at the end', 'type' => 'yes', 'group' => 'More']],
    'make' => static function (array $values): Html {
        $address = $values['file']['url'] ?? Tool::address((string) $values['address']);
        if ($address === '') { throw new Problem(t('Please choose a recording or enter its address.'), 'file'); }
        if (! $values['file'] && $embed = Embed::fromUrl($address)) { return Html::raw($embed->html($values['caption'] ?: $embed->provider)); }
        return Tool::caption(Html::audio(['src' => $address, 'controls' => true, 'preload' => 'metadata', 'loop' => (bool) $values['loop']]), $values['caption']);
    },
    'read' => static function (object $node): array { $sound = Markup::find([$node], 'audio'); return ['address' => $sound->has['src'] ?? '', 'caption' => Markup::says(Markup::find([$node], 'figcaption')), 'loop' => isset($sound->has['loop'])]; }];
