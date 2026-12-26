<?php
namespace Collective;

/**
 * Returns what a list is about as a text that can be sent through a form, and cannot be changed on the way. With it, an
 * action works on all ideas that were found, not only on those of one page.
 *
 *     $view = new View(['kinds' => ['photo']], ['words' => 'roses'], '/');
 *     View::opened($view->sealed())  →  ['kinds' => ['photo'], 'words' => 'roses']
 *     View::opened('{"kinds":["person"]}.wrong')  →  null
 */
return function (View $view): string {
    $facts = array_intersect_key($view->find->view, array_flip(['kinds', 'words', 'where', 'place', 'deep', 'in', 'person', 'parent', 'root', 'answers', 'states', 'ids']));
    $text = Crypto::encode(json_encode($facts, JSON_UNESCAPED_UNICODE));
    return $text . '.' . Crypto::sign($text, 'view ' . $view->person->id);
};
