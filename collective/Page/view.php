<?php
namespace Collective;

/**
 * Returns the list that a page is about, or null. The page shows it, and so do feeds, other websites and programs. The
 * changes are facts of the view, such as another size.
 *
 *     $photo = make('photo', ['title' => 'Roses']); make('post', ['title' => 'Slugs']);
 *     array_keys(Page::find('/photos')->view()->find->things())  →  [$photo->id]
 *     Page::find('/photos', ['sort' => 'best'])->view(['size' => 5])->size()  →  5
 *     Page::find('/sign-in')->view()  →  null
 */
return function (Page $page, array $changes = []): ?View {
    $view = $page->word->can('view') ? $page->word->view($page) : null;
    return $view && $changes ? new View($changes + $view->facts, $view->chosen, $view->path, $view->person) : $view;
};
