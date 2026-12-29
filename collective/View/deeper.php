<?php
namespace Collective;

/**
 * Moves the headings of a list one level down, for a list that has a heading of its own: so whatever is in it stands below its name in the outline of the page. How
 * they look does not depend on that.
 *
 *     (string) View::deeper(Html::raw('<h2 class="group-title">Easy</h2><h3><a href="/a">Soup</a></h3>'))  →  '<h3 class="group-title">Easy</h3><h4><a href="/a">Soup</a></h4>'
 *     (string) View::deeper(Html::raw('<h3>Soup</h3><h6>Salt</h6>'))  →  '<h3>Soup</h3><h6>Salt</h6>'
 */
return static fn (Html $contents): Html => str_contains((string) $contents, '<h2') ? Html::raw(preg_replace_callback('~<(/?)h([2-5])(?=[\s>])~', static fn ($found) => "<$found[1]h" . ($found[2] + 1), (string) $contents)) : $contents;
