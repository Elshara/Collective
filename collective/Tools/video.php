<?php
namespace Collective;
return ['title' => 'Video', 'icon' => 'video', 'group' => 'media', 'order' => 3, 'bar' => 2, 'about' => 'A file, or the address of a video at YouTube, Vimeo, PeerTube and others', 'words' => 'film movie youtube vimeo clip', 'is' => 'figure:has(> video), video',
    'fields' => ['file' => ['title' => 'File', 'type' => 'video', 'describes' => false], 'address' => ['title' => 'Or the address of the video', 'keys' => 'url', 'most' => 2000, 'example' => 'https://', 'when' => [['file', 'empty']]], 'caption' => ['title' => 'Caption', 'most' => 1000],
        'poster' => ['title' => 'Picture that is shown before it starts', 'type' => 'picture', 'describes' => false, 'group' => 'More'], 'subtitles' => ['title' => 'Subtitles', 'type' => 'file', 'accept' => '.vtt,text/vtt', 'help' => 'A file that ends with .vtt', 'group' => 'More'],
        'loop' => ['title' => 'Begin again at the end', 'type' => 'yes', 'group' => 'More'], 'silent' => ['title' => 'Start by itself, without sound', 'type' => 'yes', 'group' => 'More']],
    'make' => static function (array $values): Html {
        $address = $values['file']['url'] ?? Tool::address((string) $values['address']);
        if ($address === '') { throw new Problem(t('Please choose a video or enter its address.'), 'file'); }
        if (! $values['file'] && $embed = Embed::fromUrl($address)) { $frame = Html::raw($embed->html($values['caption'] ?: $embed->provider)); return $values['caption'] ? Tool::caption($frame, $values['caption']) : $frame; }
        $video = Html::video(['src' => $address, 'controls' => ! $values['silent'], 'preload' => 'metadata', 'poster' => $values['poster']['url'] ?? ($values['file']['poster'] ?? null), 'width' => $values['file']['width'] ?? null, 'height' => $values['file']['height'] ?? null, 'loop' => (bool) $values['loop'], 'autoplay' => (bool) $values['silent'], 'muted' => (bool) $values['silent'], 'playsinline' => (bool) $values['silent']],
            $values['subtitles'] ? Html::track(['src' => $values['subtitles']['url'], 'kind' => 'captions', 'srclang' => Text::language(), 'label' => t('Subtitles'), 'default' => true]) : null);
        return Tool::caption($video, $values['caption']);
    },
    'read' => static function (object $node): array {
        $video = Markup::find([$node], 'video');
        return ['address' => $video->has['src'] ?? '', 'caption' => Markup::says(Markup::find([$node], 'figcaption')), 'loop' => isset($video->has['loop']), 'silent' => isset($video->has['autoplay'])];
    }];
