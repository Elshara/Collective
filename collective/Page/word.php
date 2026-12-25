<?php
namespace Collective;

/**
 * Returns another word for making pages, so that one page can let another do the work.
 *
 *     Page::find('/')->word('kind')->name  →  'kind'
 */
return function (Page $page, string $name): Word {
    return Pages::get($name);
};
