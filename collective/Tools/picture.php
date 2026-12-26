<?php
namespace Collective;
return ['title' => 'Picture', 'icon' => 'image', 'group' => 'media', 'order' => 1, 'bar' => 1, 'keys' => 'Ctrl+Alt+P', 'about' => 'Choose it, drop it into the text or paste it', 'words' => 'image photo gif graphic', 'is' => 'figure:has(> img, > a > img, > picture), img',
    'fields' => [
        'file' => ['title' => 'Picture', 'type' => 'picture', 'describes' => false],
        'address' => ['title' => 'Or its address', 'keys' => 'url', 'most' => 2000, 'example' => 'https://', 'when' => [['file', 'empty']]],
        'alt' => ['title' => 'What does it show?', 'type' => 'plain', 'size' => 'small', 'most' => 1500, 'help' => 'For people who cannot see it, and for search engines. Leave it empty if it is only there to look nice.'],
        'caption' => ['title' => 'Caption', 'most' => 1000],
        'place' => ['title' => 'Place', 'type' => 'choice', 'options' => ['left' => 'On the left, with text beside it', 'right' => 'On the right, with text beside it', 'center' => 'In the middle', 'wide' => 'As wide as possible', 'inline' => 'Inside the line']],
        'width' => ['title' => 'Width', 'type' => 'choice', 'grows' => true, 'options' => ['25%' => '25%', '33%' => '33%', '50%' => '50%', '75%' => '75%', '100%' => '100%'], 'help' => 'As a part of the text (50%) or in pixels (300px)', 'group' => 'More'],
        'look' => ['title' => 'Look', 'type' => 'choice', 'options' => ['round' => 'Round corners', 'framed' => 'With a frame', 'shadow' => 'With a shadow'], 'group' => 'More'],
        'link' => ['title' => 'Leads to', 'control' => 'page', 'most' => 2000, 'group' => 'More'],
    ],
    'make' => static function (array $values): Html {
        $file = $values['file'];
        $address = $file['url'] ?? Tool::address((string) $values['address']);
        if ($address === '') { throw new Problem(t('Please choose a picture.'), 'file'); }
        $width = preg_match('/^\d+(\.\d+)?(%|px|em|rem)$/', $given = str_replace(' ', '', (string) $values['width'])) ? $given : (ctype_digit($given) && $given !== '' ? "{$given}px" : null);
        $alt = trim((string) ($values['alt'] ?: ($file['alt'] ?? '')));
        $picture = Html::img(['src' => $address, 'alt' => $alt, 'width' => $file['width'] ?? null, 'height' => $file['height'] ?? null, 'class' => $values['look'], 'style' => $width && $values['place'] === 'inline' ? "width:$width" : null]);
        if ($values['link']) { $picture = Html::a(['href' => Tool::address($values['link'], 'link')], $picture); }
        return $values['place'] === 'inline' ? $picture : Tool::caption($picture, $values['caption'], $values['place'], $width);
    },
    'read' => static function (object $node): array {
        $picture = Markup::find([$node], 'img');
        $class = $node->has['class'] ?? '';
        $source = $picture->has['src'] ?? '';
        return ['address' => $source, 'alt' => $picture->has['alt'] ?? '', 'caption' => Markup::says(Markup::find([$node], 'figcaption')), 'link' => Markup::find([$node], 'a')->has['href'] ?? null,
            'place' => $node->name === 'img' ? 'inline' : (preg_match('/align-(left|right|center|wide)/', $class, $match) ? $match[1] : null), 'width' => preg_match('/(?<![-\w])width:\s*([^;]+)/', ($node->has['style'] ?? '') . ';' . ($picture->has['style'] ?? ''), $match) ? $match[1] : null,
            'look' => array_values(array_intersect(['round', 'framed', 'shadow'], explode(' ', $picture->has['class'] ?? '')))[0] ?? null];
    }];
