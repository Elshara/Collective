<?php
namespace Collective;

/**
 * Puts something into a frame with a caption and a place on the page.
 *
 *     Tool::caption(Html::img(['src' => '/a.png', 'alt' => '']), 'My <b>rose', 'right')  →  '<figure class="align-right"><img src="/a.png" alt=""><figcaption>My &lt;b&gt;rose</figcaption></figure>'
 */
return fn (mixed $what, ?string $caption = '', ?string $place = '', ?string $width = null): Html => Html::figure(['class' => $place ? "align-$place" : null, 'style' => $width ? "width:$width" : null], $what, (string) $caption === '' ? null : Html::figcaption((string) $caption));
