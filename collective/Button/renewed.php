<?php
namespace Collective;

/**
 * Returns the buttons that look different after something has been done, by where they stand on the page that is open: the one that was
 * pressed, and those that do the same with the same idea.
 *
 *     $page = make('page', [], olivia()); $post = make('post', [], ada()); Person::current(ben());
 *     $read = make('action', ['title' => 'I have read it', 'does' => 'keep', 'place' => $page->id], olivia());
 *     $save = make('action', ['title' => 'For later', 'does' => 'act', 'deed' => 'save', 'with' => $post->id, 'place' => $page->id], olivia());
 *     array_keys(Button::renewed(Action::run("n$read->id", $page, [], ben()))) === ["#idea-$read->id"]  →  true
 *     $parts = Button::renewed(Action::run('save', $post, [], ben()));
 *     [array_keys($parts) === ["#idea-$save->id"], str_contains($parts["#idea-$save->id"], 'aria-pressed="true"')]  →  [true, true]
 */
return function (Outcome $outcome): array {
    $action = $outcome->action;
    $parts = [];
    foreach (Idea::words('action') as $own) {
        if (empty($own['place']) || ! ($own['idea'] === $action->idea || ($own['does'] ?? '') === 'act' && ($own['deed'] ?? '') === $action->name)) { continue; }
        $button = Idea::get($own['idea']);
        $about = $button ? Button::target($button, Idea::get($button->place)) : null;
        if ($about && in_array($about->id, $outcome->done, true) && Person::current()->sees($button)) { $parts["#idea-$button->id"] = (string) Idea::asPart($button); }
    }
    return $parts;
};
