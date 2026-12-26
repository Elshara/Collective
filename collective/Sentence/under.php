<?php
namespace Collective;

/**
 * Makes what stands below a text with blanks: the button for filling them in, how many have done so, and the most
 * frequent answers. Below an answer it asks whoever reads it for theirs.
 *
 *     $sentence = make('sentence', ['text' => '<p>I like {{flower}}</p>'], ada());
 *     $answer = Action::run('fill_in', $sentence, ['said' => ['flower' => 'Roses']], ben())->made;
 *     Person::current(cora());
 *     $html = (string) Sentence::under($sentence);
 *     [str_contains($html, "id=\"fill-$sentence->id\""), str_contains($html, 'One person has filled it in'), str_contains($html, '>roses<')]  →  [true, true, true]
 *     str_contains(Sentence::under($answer), "/do/fill_in?about=$sentence->id")  →  true
 *     (string) Sentence::under(make('post', ['text' => '<p>No blanks</p>']))  →  ''
 */
return function (Idea $idea): Html {
    $hasBlanks = (bool) Sentence::blanks($idea->text);
    $person = Person::current();
    $fill = Actions::get('fill_in');
    if (! $hasBlanks) {
        $source = $idea->fills ? Idea::get((int) ((array) $idea->fills)[0]) : null;
        if (! $source || ! $person->sees($source)) { return Html::raw(''); }
        // On the page of the answer the others follow right below
        $others = Page::current()?->idea?->id === $idea->id ? 0 : Sentence::people($source) - 1;
        return Html::div(['class' => 'fill row'], Action::fits($fill, $source) || Action::begins($fill, $source) ? Html::a(['href' => "/do/fill_in?about=$source->id", 'class' => 'button small-button', 'data-does' => 'ask', 'rel' => 'nofollow', 'aria-label' => $source->label($own = $idea->person === $person->id ? t('Once more') : t('And you?'))], Icon::show('text-cursor-input'), $own) : null,
            Html::a($all = $others > 0 ? Text::count($others, 'What somebody else says', 'What {n} others say') : t('The sentence with its blanks'), ['href' => $source->url() . '#answers', 'class' => 'muted small', 'aria-label' => $source->label($all)]));
    }
    // On its own page, what people have said follows right below
    $people = Page::current()?->idea?->id === $idea->id ? 0 : Sentence::people($idea);
    $mayFill = Action::fits($fill, $idea) || Action::begins($fill, $idea);
    $chips = [];
    // Numbers, times and reasons say little without the rest of the sentence
    $isShort = static fn ($name) => ! in_array(Sentence::blanks($idea->text)[$name]['asks'] ?? '', ['how_much', 'when', 'why'], true);
    foreach ($people ? array_slice(array_filter(Sentence::results($idea, 4), $isShort, ARRAY_FILTER_USE_KEY), 0, 3, true) : [] as $name => $of) { foreach ($of['values'] as $value) { $chips[] = Html::li(Html::a(['href' => $idea->url() . '?said=' . rawurlencode("$name=$value[text]") . '#answers', 'aria-label' => Text::count($value['people'], 'One person says “{word}”', '{n} people say “{word}”', ['word' => $value['text']])], $value['text'], $value['people'] > 1 ? Html::small(' ', Text::number($value['people'])) : null)); } }
    return Html::join([Html::div(['class' => 'fill row'],
        $mayFill ? Html::form(['method' => 'post', 'action' => '/do/fill_in', 'id' => "fill-$idea->id", 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'about', 'value' => $idea->id]), Html::input(['type' => 'hidden', 'name' => '_form', 'value' => '1']), Html::button(['class' => 'main-button small-button', 'aria-label' => $idea->label(t('Fill in'))], Icon::show('text-cursor-input'), t('Fill in')))
            : ($person->id ? null : Html::a(t('Sign in to fill it in'), ['href' => '/sign-in?go=' . rawurlencode($idea->url()), 'class' => 'button small-button', 'rel' => 'nofollow'])),
        $people ? Html::a($all = Text::count($people, 'One person has filled it in', '{n} people have filled it in'), ['href' => $idea->url() . '#answers', 'class' => 'muted small', 'aria-label' => $idea->label($all)]) : null), $chips ? Html::ul(['class' => 'tags'], $chips) : null]);
};
