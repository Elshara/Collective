<?php
namespace Collective;

/**
 * The page of an import: what was found and what is to become of it, then how the work goes on, and in the end everything
 * that has come, with all the actions for many things.
 *
 *     Person::current(ada());
 *     $import = make('import')->bring([[archive(['a.md' => '# A'])->path, 'x.zip']])->look();
 *     $page = Page::find($import->url());
 *     [str_contains((string) $import->shown($page), 'name="as_article"'), $page->title]  →  [true, 'Texts · x.zip']
 *     $import->start(['kinds' => ['article' => 'article']])->work(5);
 *     str_contains((string) $import->shown($page), Thing::written('A')->url())  →  true
 */
return function (Import $import, Page $page): Html {
    $person = Person::current();
    $isMine = $import->person === $person->id;
    $page->title = $import->title;
    $page->trail = ['/import' => t('Import')];
    $page->isIndexed = false;
    Notice::seen($person, $import);
    $format = Formats::find((string) $import->format);
    $parts = [];
    $facts = array_filter([$import->total ? Text::count((int) $import->total, 'One entry', '{n} entries') : null, $import->from ? implode(' – ', array_unique([Time::date((int) $import->from, t('j F Y')), Time::date((int) $import->to, t('j F Y'))])) : null, $import->web ? (string) $import->web : null]);
    if ($facts) { $page->about = implode(' · ', $facts); }
    $isAsked = $isMine && ($import->stage === 'ready' || isset($page->query['anew'])) && $import->stage !== 'running';
    if ($import->stage !== 'ready') { $parts[] = Html::section(['class' => 'card'], $import->inside(true), $import->troubles ? Html::details(['class' => 'more'], Html::summary(Text::count((int) $import->troubles, 'One thing did not work', '{n} things did not work')), Html::ul(['class' => 'import-remarks'], array_map(static fn ($one) => Html::li(Html::b($one['what']), ' ', $one['why']), (array) $import->remarks))) : null,
        $import->stage === 'finished' && $import->next ? Html::p(['class' => 'muted'], Icon::show('repeat'), ' ', t('The address is looked at again: {when}', ['when' => Time::date((int) $import->next)]), $import->error ? [' ', Html::span($import->error, ['class' => 'problem'])] : null) : null,
        in_array($import->stage, ['finished', 'paused', 'failed', 'undone'], true) ? Html::div(['class' => 'buttons'], $isMine && ! $isAsked && ($import->web || is_file($import->folder() . '/source')) ? Html::a(['href' => $import->url() . '?anew=1', 'class' => 'button'], Icon::show('settings-2'), t('Once more, with other choices')) : null,
            $import->stage !== 'undone' && ($import->counts['made'] ?? $import->whole) ? Action::button('undo_import', $import) : null, $import->every ? Action::button('stop_import', $import, ['inside' => [Icon::show('pause'), Html::span(t('Do not look any more'))]]) : null) : null); }
    if ($isAsked) {
        try {
            $chosen = array_filter(['kind' => $page->query['kind'] ?? null, 'sheet' => $page->query['sheet'] ?? null], 'is_string');
            if ($import->format === 'table') {
                $kinds = array_diff_key(Import::kinds($person), ['comment' => 0]);
                $kind = Import::rowKind($import, $chosen);
                $sheets = Sheet::names($import->open());
                $parts[] = Html::form(['method' => 'get', 'action' => $import->url(), 'class' => 'card row import-rows'], isset($page->query['anew']) ? Html::input(['type' => 'hidden', 'name' => 'anew', 'value' => 1]) : null,
                    Html::label(['class' => 'grow'], t('What is in each line?'), Html::select(['name' => 'kind'], array_map(static fn ($name, $title) => Html::option($title, ['value' => $name, 'selected' => $name === $kind]), array_keys($kinds), $kinds))),
                    count($sheets) > 1 ? Html::label(['class' => 'grow'], t('Which table?'), Html::select(['name' => 'sheet'], array_map(static fn ($n, $title) => Html::option($title, ['value' => (string) $n, 'selected' => (string) $n === (string) ($chosen['sheet'] ?? $import->options['sheet'] ?? 0)]), array_keys($sheets), $sheets))) : null,
                    Html::button(t('Show the columns')));
                $chosen['kind'] = $kind;
            }
            $parts[] = Action::form(Actions::get('begin_import'), [$import], $chosen, [], ['more' => Action::button('delete', $import, ['class' => 'plain', 'inside' => t('Do not take it over')])]);
        } catch (Problem $problem) { $parts[] = Html::p($problem->getMessage(), ['class' => 'card problem']); }
        if ($format && $format->takes) { $parts[] = Html::p(['class' => 'muted'], Icon::show($format->icon), ' ', t((string) $format->title), ': ', t((string) $format->takes)); }
    }
    $kinds = Db::column('SELECT DISTINCT t.kind FROM {thing_value} v JOIN {thing} t ON t.id = v.thing WHERE v.field = \'came\' AND v.number = ? AND t.state <> \'deleted\'', [$import->id]);
    if ($kinds && ! $isAsked && $import->stage !== 'running') {
        $parts[] = Html::h2(t('What has come'));
        $parts[] = (new View(['kinds' => $kinds, 'where' => [['came', 'is', $import->id]], 'answers' => in_array('comment', $kinds, true), 'states' => ['public', 'draft', 'waiting', 'scheduled', 'hidden'], 'display' => 'table', 'bulk' => true, 'columns' => ['title', 'kind', 'state', 'published', 'menu'], 'size' => 50, 'title' => t('What has come')], array_diff_key($page->query, ['anew' => 0]), $import->url()))->show();
    }
    return Html::join($parts);
};
