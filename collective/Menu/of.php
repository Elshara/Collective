<?php
namespace Collective;

/**
 * Returns the address on which somebody has opened the menu. The menu says it with "?of=" when it asks for one of its parts.
 *
 *     Menu::of(new Page(Pages::get('view'), '/view', [], ['of' => '/photos?sort=best']))  →  '/photos?sort=best'
 *     Menu::of(new Page(Pages::get('view'), '/view', [], ['of' => 'https://elsewhere.example/']))  →  ''
 */
return function (Page $page): string {
    return Page::back(is_string($page->query['of'] ?? null) ? $page->query['of'] : '', '');
};
