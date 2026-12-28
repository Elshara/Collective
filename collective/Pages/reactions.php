<?php
namespace Collective;

return ['title' => 'Reactions', 'opens' => 'of', 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    if (! empty($page->query['part'])) { $page->frame = 'bare'; }
    $idea = Idea::get((int) (is_scalar($page->query['of'] ?? null) ? $page->query['of'] : 0));
    $person = Person::current();
    if (! $idea || ! $person->sees($idea)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    $page->trail = [$idea->url() => $idea->headline(60)];
    $counts = Link::count($idea->id, 'likes');
    $mine = Link::value($person->id, 'likes', $idea->id);
    $choices = $person->id && $person->may('like', $idea) ? Html::div(['class' => 'emoji-choice'], array_map(static fn ($emoji) => Html::form(['method' => 'post', 'action' => '/do/like', 'data-does' => 'act', 'data-closes' => true], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $idea->id]), Html::input(['type' => 'hidden', 'name' => 'value', 'value' => $emoji]), Html::button($emoji, ['class' => 'plain', 'aria-pressed' => $emoji === $mine ? 'true' : 'false'])), Reaction::offered())) : null;
    $people = array_filter(Idea::many(Link::sources($idea->id, 'likes', 100)));
    return Html::section(['class' => $page->frame === 'bare' ? '' : 'card'], $page->frame === 'bare' ? Html::h2(t('Reactions')) : null, $choices, $counts ? Html::p(['class' => 'row'], array_map(static fn ($emoji, $n) => Html::span($emoji, ' ', Text::number($n), ['class' => 'badge']), array_map('strval', array_keys($counts)), $counts)) : Html::p(t('Nobody has reacted yet.'), ['class' => 'muted']),
        Html::ul(['class' => 'lines'], array_map(static fn ($one) => Html::li(['class' => 'line'], $one->avatar(), Html::a($one->title, ['href' => $one->leads(), 'class' => 'title grow']), Html::span(Link::value($one->id, 'likes', $idea->id), ['class' => 'emoji'])), $people)));
}];
