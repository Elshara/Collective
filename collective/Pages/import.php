<?php
namespace Collective;

/** Takes over what somebody has made elsewhere. The page of each import shows how far it is; see Import/shown.php. */
return ['title' => 'Import', 'about' => 'Bring along what you have made elsewhere. You see first what was found, and choose what becomes of it.', 'icon' => 'upload', 'door' => 12, 'who' => ['member'], 'show' => static function (Page $page): mixed {
    $page->isIndexed = false;
    $person = Person::current();
    if (! $person->may('import')) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    if ($page->idea) { return $page->rest ? throw new Problem(t('This page does not exist.'), '', 404) : $page->idea->shown($page); }
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    $page->buttons[] = Html::a(['href' => '/export', 'class' => 'button plain'], Icon::show('download'), t('Export'));
    $web = is_string($page->query['web'] ?? null) ? $page->query['web'] : null;
    $earlier = Find::kind('import', ['person' => $person->id, 'sort' => 'newest'])->ideas(20);
    return Html::join([Action::form(Actions::get('import'), [], ['web' => $web]),
        $earlier ? Html::section(['class' => 'card'], Html::h2(t('Your imports')), Html::ul(['class' => 'import-list'], array_map(static fn ($import) => Html::li(Html::a(['href' => $import->url()], Icon::show(Formats::find((string) $import->format)?->icon ?? 'upload'), Html::span(['class' => 'grow'], Html::b($import->title), ' ', Html::small(View::nameOf('stage', (string) $import->stage, ['import']))), Time::show($import->created))), array_values($earlier)))) : null,
        Html::section(['aria-labelledby' => 'ways'], Html::h2(t('What can be imported, and how you get it'), ['id' => 'ways']), Import::offer($person))]);
}];
