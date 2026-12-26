<?php
namespace Collective;

/**
 * Shows a video, a song, a map or a program: at once, or a sign on which one has to click first. Without scripts, the click
 * leads to the page about it.
 *
 *     str_contains(Markup::player('https://x.example/p', 'https://x.example/', ['title' => 'Song', 'width' => '560', 'height' => '166'], 'embed', 'X'), 'style="aspect-ratio:560/166"')  →  true
 */
return function (string $frame, string $page, array $has, string $class, string $provider = '', string $picture = ''): Html {
    [$width, $height] = [max(0, (int) ($has['width'] ?? 0)), max(0, (int) ($has['height'] ?? 0))];
    $title = (string) ($has['title'] ?? '');
    $style = $width && $height ? "aspect-ratio:$width/$height" : ($height ? "block-size:{$height}px" : null);
    $look = ['class' => ['player', $class], 'style' => $style . ($width && $height && $height > $width ? ';max-inline-size:22rem' : '')];
    if ($class === 'embed' && Setting::get('frames') === 'now') {
        return Html::div($look, Html::iframe(['src' => $frame, 'title' => $title, 'loading' => 'lazy', 'allowfullscreen' => true, 'allow' => 'fullscreen; picture-in-picture; encrypted-media; clipboard-write', 'referrerpolicy' => 'strict-origin-when-cross-origin', 'sandbox' => 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation allow-forms']));
    }
    return Html::div($look, Html::a(['href' => $page, 'target' => '_blank', 'rel' => 'nofollow noopener', 'data-does' => 'play', 'data-frame' => $frame, 'data-title' => $title],
        $picture === '' ? null : Html::img(['src' => $picture, 'alt' => '', 'loading' => 'lazy']), Html::span(['class' => 'player-sign'], Icon::show('play')),
        Html::span(['class' => 'player-name'], $class === 'program' ? t('Start the program') : ($provider !== '' && $title !== $provider && $title !== '' ? "$title · $provider" : ($title !== '' ? $title : $provider)))));
};
