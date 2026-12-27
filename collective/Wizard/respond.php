<?php
namespace Collective;

/**
 * Answers with what comes next: a script gets it as a part of the page that is open, everybody else a page of its own.
 *
 *     $page = Page::find('/do/report');
 *     $wizard = Wizard::of(Actions::get('report'), [$post = make('post')], ['why' => 'spam'])->keep();
 *     $wizard->respond($page) && $page->goes === "/do/report?walk=$wizard->code"  →  true
 */
return function (Wizard $wizard, Page $page, string $message = '', array $ways = []): mixed {
    if ($wizard->problems) { $page->status = 422; }
    if ($page->wantsData()) {
        $shown = (string) $wizard->show();
        return ['action' => $wizard->action->name, 'ok' => ! $wizard->problems, 'problems' => (object) $wizard->problems, 'message' => $message, 'ways' => $ways, 'next' => $shown, 'address' => $wizard->address($wizard->at)];
    }
    // What is wrong, and what is never kept, can only be shown here and now
    if ($wizard->problems || $wizard->secret) { return Action::ask($page, $wizard->action, array_map(static fn ($idea) => $idea->id, $wizard->ideas), $wizard->given, $wizard->problems, $wizard); }
    if ($message !== '') { Page::say($message, true, $ways); }
    return $page->go($wizard->address($wizard->at ?: ($wizard->isOver ? '' : $wizard->next()))) ?? true;
};
