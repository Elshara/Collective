<?php
namespace Collective;

/**
 * Taking ideas along: /export for everything of one's own, /export?of=/photos for the list at an address, /export?all=… for a list, /export?about=1,2 for some ideas,
 * /export/<number>-… for a copy, and behind that the name of the file.
 */
return ['title' => 'Export', 'about' => 'Everything that you have made belongs to you. Take it with you as a file: to keep it, to read it elsewhere, or to move.', 'icon' => 'download', 'door' => 13, 'who' => ['member'], 'show' => static function (Page $page): mixed {
    $page->isIndexed = false;
    $person = Person::current();
    if (! $person->may('export')) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    if ($page->idea) {
        $export = $page->idea;
        if ($export->person !== $person->id) { throw new Problem(t('This page does not exist.'), '', 404); }
        if (! $page->rest) { return $export->shown($page); }
        if ($page->rest !== [$export->called] || $export->stage !== 'finished' || ! is_dir(Config::privatePath("work/$export->id"))) { throw new Problem(t('The file is not there any more.'), '', 404); }
        $export->send();
        return null;
    }
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    $sent = array_intersect_key($page->query, array_flip(['all', 'about', 'title', 'what', 'format']));
    if (is_string($page->query['of'] ?? null) && $view = View::at($page->query['of'])) { $sent['all'] = $view->sealed(); }
    if (! empty($sent['all'])) { unset($sent['about']); }
    if (is_array($sent['about'] ?? null)) { $sent['about'] = implode(',', array_filter($sent['about'], 'is_scalar')); }
    $choice = Export::choice($sent);
    $isGiven = isset($choice['ids']) || isset($choice['view']);
    if ($isGiven) { $kinds = Export::kinds($person, $choice); $page->title = t('Export: {what}', ['what' => Export::title($person, $choice)]); $page->about = implode(' · ', array_map(static fn ($kind, $count) => (Kinds::find($kind)?->called('Many') ?? $kind) . ' (' . Text::number($count) . ')', array_keys($kinds), $kinds)); }
    $page->way = is_scalar($sent['about'] ?? null) && ($idea = Idea::get((int) $sent['about'])) ? Menu::from($idea)->path('at:/export?about={idea}') : (isset($sent['of']) ? Menu::from()->path('at:/export?of={list}') : []);
    $form = Action::form(Actions::get('export'), [], $sent);
    if (! empty($page->query['part'])) { $page->frame = 'bare'; return Html::join([Page::top($page), $form]); }
    $page->buttons[] = Html::a(['href' => '/import', 'class' => 'button plain'], Icon::show('upload'), t('Import'));
    $earlier = Find::kind('export', ['person' => $person->id, 'sort' => 'newest'])->ideas(20);
    return Html::join([$form, $earlier ? Html::section(['class' => 'card'], Html::h2(t('Your copies')), Html::ul(['class' => 'import-list'], array_map(static fn ($export) => Html::li(Html::a(['href' => $export->url()], Icon::show(Formats::find((string) $export->format)?->icon ?? 'download'), Html::span(['class' => 'grow'], Html::b($export->title), ' ', Html::small($export->stage === 'finished' ? File::size((int) $export->size) : View::nameOf('stage', (string) $export->stage, ['export'])))), Html::time(['datetime' => Time::iso($export->created)], Time::ago($export->created))), $earlier))) : null]);
}];
