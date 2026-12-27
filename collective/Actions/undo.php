<?php
namespace Collective;

return ['title' => 'Undo', 'said' => 'Taken back', 'icon' => 'undo', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'renews' => true, 'takes' => ['step'],
    // "step" is the number of an entry in the history, the name of everything that was done at once, or "last", which also counts if nothing is said
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
        $step = (string) ($values['step'] ?? '');
        if ($step === '' || $step === 'last') { $step = (string) (History::last($person) ?? throw new Problem(t('There is nothing to take back.'))); }
        $isAgain = ctype_digit($step) && ($row = History::of(['id' => $step], 1)[0] ?? null) && History::taken($row) !== '';
        if (ctype_digit($step)) { $isDone = History::undo((int) $step, $person, $outcome); } else { History::undoAll($step, $person, $outcome); $isDone = (bool) $outcome->done; }
        if (! $isDone) { throw new Problem(implode(' ', array_unique(array_slice($outcome->refused, 0, 3))) ?: t('This cannot be taken back any more.')); }
        if ($isAgain || ! $outcome->done) { $outcome->message = t($isAgain ? 'Done again.' : 'Taken back.'); } // settings are no ideas
        // Whoever looks at a page that is gone now is led to where it was
        $from = Page::back($_SERVER['HTTP_REFERER'] ?? '', '');
        $here = (string) strtok($from, '?#');
        $on = str_starts_with($here, '/do/') ? Actions::find(substr($here, 4)) : null;
        if ($on?->can('gone')) { parse_str((string) parse_url($from, PHP_URL_QUERY), $given); $outcome->go = $on->gone($given) ?? $outcome->go; }
        foreach (Idea::many($outcome->done) as $idea) { if ($idea->state === 'deleted' && $here === $idea->url()) { $outcome->go = (Idea::get($idea->root) ?? Idea::get($idea->place))?->url() ?? '/' . $idea->word()->address; } }
    }];
