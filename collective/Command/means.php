<?php
namespace Collective;

/**
 * Returns what the first word of a command stands for: an action, a kind of which something new is to be made, a page, or an
 * idea. An action goes first, then a list, then something new.
 *
 *     Command::means('take-out')->folder  →  'Actions'
 *     [Command::means('photos')->path, Command::means('photo')->folder]  →  ['/photos', 'Kinds']
 *     [Command::means('manage/system')->path, Command::means('/discover?sort=popular')->query]  →  ['/manage/system', ['sort' => 'popular']]
 *     $post = make('post', ['title' => 'How to cut roses'], ada());
 *     [Command::means((string) $post->id)->id === $post->id, Command::means('How to cut roses')->id === $post->id, Command::means('@ada')->id === ada()->id]  →  [true, true, true]
 *     Command::means('nonsense')  →  null
 */
return function (string $word): Word|Page|Idea|null {
    $name = strtolower(strtr($word, '-', '_'));
    if (preg_match('/^[a-z]\w*$/D', $name)) {
        $action = $name === 'any' ? null : Actions::find($name);
        if ($action && ($action->can('do') || $action->relation)) { return $action; }
        foreach (Kinds::all() as $kind) { if ($kind->address === $word && ($page = Page::find("/$word"))) { return $page; } }
        $kind = Kinds::find($name);
        if ($kind && (in_array($kind->group, ['content', 'moment', 'building'], true) || $kind->name === 'space')) { return $kind; }
    }
    $address = Text::own($word);
    if ($address[0] === '/') {
        parse_str((string) parse_url($address, PHP_URL_QUERY), $query);
        $page = Page::find(rawurldecode((string) parse_url($address, PHP_URL_PATH)), $query);
        // The page of an idea is the idea itself, but /@ada is the list of what Ada has posted
        return $page?->idea?->id && ! $page->rest && ! $query && ! in_array($page->idea->kind, ['person', 'space'], true) ? $page->idea : $page;
    }
    if ($idea = Idea::written($word)) { return $idea; }
    return preg_match('~^[a-z][\w/-]*$~D', $word) ? Page::find("/$word") : null;
};
