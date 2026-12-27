<?php
namespace Collective;

/**
 * Shows an address of the network to a program: a list with its ideas, one idea, or a page as a text. Everything that can be
 * chosen on the page of a list can be chosen here, and every field is a filter as well: ?tags=roses&sort=popular. "as" gives it
 * in another form.
 *
 *     $post = make('post', ['title' => 'Red roses', 'tags' => ['roses']], ada()); make('post', ['title' => 'Slugs'], ben());
 *     $page = Page::find('/api'); $look = fn (string $path, array $query = []) => Api::look($page, $path, $query);
 *     array_column($look('/posts', ['tags' => 'roses'])['ideas'], 'title')  →  ['Red roses']
 *     array_column($look('/posts', ['where' => [['tags', 'is', 'roses']], 'sort' => 'best'])['ideas'], 'title')  →  ['Red roses']
 *     $list = $look('/posts', ['size' => '5']);
 *     [$list['count'], $list['pages'], isset($list['next']), $list['address']]  →  [2, 1, false, 'https://network.example/posts?size=5']
 *     [$look("/$post->id")['idea']['title'], $look($post->url())['list']['address'] === 'https://network.example/api' . $post->url() . '?page=1']  →  ['Red roses', true]
 *     [$look('/@ada')['idea']['name'], $look('/@ada')['count']]  →  ['ada', 1]
 *     [str_contains($look('/posts', ['as' => 'csv']), 'Red roses'), $page->type]  →  [true, 'text/csv; charset=utf-8']
 *     str_contains($look('/posts/feed.rss'), '<rss')  →  true
 *     $look('/posts', ['colour' => 'red'])  →  throws
 *     $look('/manage/system')  →  throws
 *     $look('/settings/account')  →  throws
 */
return function (Page $page, string $path, array $query): array|string {
    $form = is_string($query['as'] ?? null) ? strtolower($query['as']) : '';
    unset($query['as']);
    $person = Person::current();
    $found = ctype_digit(substr($path, 1)) ? Idea::get((int) substr($path, 1)) : null;
    $shown = $found ? null : Page::find($path, $query);
    // The address of a feed or a file means the list or the idea itself, in that form
    if ($shown?->of && in_array($shown->word->name, ['feed', 'written'], true)) {
        $form = $form ?: (string) ($shown->rest[0] ?? 'atom');
        $shown = Page::find($shown->of->path, $query);
    }
    if ($shown?->idea?->id && ! $shown->rest && ! $query && $shown->word->inner && ! $shown->idea instanceof Space && ! $shown->idea instanceof Person) { $found = $shown->idea; }
    if (! $found && (! $shown || $shown->word->name === 'any')) { throw new Problem(t('This page does not exist.'), '', 404); }
    $command = new Command;
    $command->form = $form === '' ? Api::form() : $form;
    if ($found) {
        $command->word = (string) $found->id;
        $answer = Command::run($command, $person);
    } else {
        if ($shown->word->isData && ! $shown->word->can('view') || $shown->of || $shown->word->name === 'do') { throw new Problem(t('This address is only for the pages of the network.'), '', 404); }
        if ($shown->word->inPerson) { throw new Problem(t('Only the person can do this, on the page itself: {address}', ['address' => Request::origin() . $shown->path]), '', 403); }
        // Fields of the ideas are filters; everything else belongs to the page
        $view = $shown->word->can('view');
        $own = ['words', 'where', 'sort', 'turn', 'group', 'display', 'size', 'page', 'kinds', 'states', 'tab'];
        if ($view) { $command->values = array_diff_key($query, array_flip($own)); $shown = Page::find($shown->path, array_intersect_key($query, array_flip($own))); }
        $pass = Pass::current();
        if (! $view && $pass && ($pass->kinds || $pass->places)) { throw new Problem(t('This key is only for certain kinds or spaces: it can see lists and ideas, but no other pages.'), '', 403); }
        $answer = Command::look($command, $shown, $person);
    }
    if ($command->form !== '' && $command->form !== 'json') {
        $page->type = $command->form === 'numbers' ? 'text/plain; charset=utf-8' : (string) (Formats::find($command->form)?->type ?? '');
        return is_string($answer) && $command->form === 'text' ? $answer : Command::written($answer, $command->form);
    }
    $origin = Request::origin();
    if (is_string($answer)) { return ['title' => $shown->title, 'address' => $origin . $shown->address(), 'text' => $answer]; }
    if ($answer instanceof Idea) {
        $list = Page::find($answer->url())?->view();
        return ['idea' => $answer->record()] + ($list ? ['list' => ['title' => (string) ($list->facts['title'] ?? ''), 'count' => $list->count(), 'address' => "$origin/api" . strtok($answer->url(), '#') . '?page=1']] : []);
    }
    $size = $answer->size();
    $count = $answer->count();
    $pages = max(1, (int) ceil($count / $size));
    $turn = static fn (int $to) => "$origin/api$path?" . http_build_query(['page' => $to] + $query);
    return array_filter(['title' => (string) ($answer->facts['title'] ?? $shown->title), 'address' => $origin . $answer->address(['page' => $answer->page > 1 ? $answer->page : null]), 'count' => $count, 'page' => $answer->page, 'pages' => $pages,
        'before' => $answer->page > 1 ? $turn($answer->page - 1) : null, 'next' => $answer->page < $pages ? $turn($answer->page + 1) : null, 'idea' => $shown->idea?->id ? $shown->idea->record() : null,
        'ideas' => array_values(array_map(static fn ($idea) => $idea->record(), Idea::warm($answer->find->ideas($size, ($answer->page - 1) * $size))))], static fn ($value) => $value !== null);
};
