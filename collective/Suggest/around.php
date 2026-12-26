<?php
namespace Collective;

/**
 * Returns the boxes beside the list of a kind: its most used tags, and who has made most of it.
 *
 *     make('photo', ['tags' => ['roses']], ada());
 *     str_contains((string) Html::join(Suggest::around(Kinds::get('photo'))), 'roses')  →  true
 */
return function (Word $kind): array {
    $boxes = [];
    $tags = isset(Field::all($kind->name)['tags']) ? Find::kind($kind->name)->groups('tags', 20) : [];
    if ($tags) { $boxes[] = Html::section(['class' => 'card'], Html::h2(t('Tags')), Html::ul(['class' => 'tags'], array_map(static fn ($tag) => Html::li(Html::a("#$tag", ['href' => "/$kind->address?" . http_build_query(['where' => [['tags', 'is', $tag]]]), 'aria-label' => t('{ideas} about {tag}', ['ideas' => $kind->called('Section'), 'tag' => "#$tag"])])), array_map('strval', array_keys($tags))))); }
    $people = in_array($kind->group, ['content', 'moment'], true) ? array_filter(Idea::many(array_keys(Find::kind($kind->name)->groups('person', 5)))) : [];
    if (count($people) > 1) { $boxes[] = Html::section(['class' => 'card'], Html::h2(t('Made most often by')), Html::ul(['class' => 'lines'], array_map(static fn ($one) => Idea::line($one), $people))); }
    return $boxes;
};
