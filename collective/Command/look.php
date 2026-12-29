<?php
namespace Collective;

/**
 * Opens the page of a command: as a list with what has been chosen, or, if it is no list, as a text to read.
 *
 *     $post = make('post', ['title' => 'Red roses', 'tags' => ['roses']], ada()); make('post', ['title' => 'Slugs'], ben());
 *     $look = static fn (string ...$words) => Command::look($command = Command::read($words), Command::means($command->word), olivia());
 *     $view = $look('posts', '--tags=roses', '--sort=popular');
 *     [$view->count(), $view->find->view['sort']]  →  [1, 'popular']
 *     $look('posts', '--words', 'slugs')->count()  →  1
 *     str_contains($look('/manage/system'), 'Work in the background')  →  true
 *     Command::look(Command::read(['/manage/system']), Page::find('/manage/system'), ada())  →  throws
 */
return function (Command $command, Page $page, Person $person): View|string {
    if ($command->about) { throw new Problem(t('This is not understood: {word}', ['word' => implode(' ', $command->about)])); }
    $before = [Person::current(), Page::current()];
    Person::current($person);
    try {
        $known = array_flip(['words', 'sort', 'turn', 'group', 'display', 'size', 'page', 'kinds', 'states', 'tab']);
        $page = Page::find($page->path, ($page->word->can('view') ? array_intersect_key($command->values, $known) : $command->values) + $page->query);
        Page::current($page);
        $page->allow();
        if ($view = $page->view()) {
            $where = Command::where($view, array_diff_key($command->values, $known));
            return $where ? new View($view->facts, ['where' => [...(array) ($view->chosen['where'] ?? []), ...$where]] + $view->chosen, $view->path, $person) : $view;
        }
        $shown = $page->word->show($page);
        if ($page->goes !== '') { return Request::origin() . $page->goes; }
        if (is_string($shown)) { return $shown; }
        return trim(($page->title ?: t((string) $page->word->title)) . "\n\n" . ($shown instanceof Html ? Markup::written((string) $shown, 'plain') : json_encode($shown, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
    } finally {
        Person::current($before[0]);
        Page::current($before[1] ?? false);
    }
};
