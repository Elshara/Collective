<?php
namespace Collective;

/**
 * Tells a visitor who is looking for something how many people here care about it, and how to meet them. What they are
 * interested in comes along into their profile.
 *
 *     $ben = ben(); $ben->tags = ['roses']; $ben->save();
 *     $html = (string) Home::meet('Roses');
 *     [str_contains($html, 'One person here is interested in “Roses”.'), str_contains($html, 'go=%2Fwelcome%3Ftags%3DRoses')]  →  [true, true]
 *     Person::current(ben());
 *     (string) Home::meet('Roses')  →  ''
 */
return function (string $words): Html {
    if (Person::current()->id || trim($words) === '' || ! in_array(Setting::get('joining'), ['everyone', 'ask'], true)) { return Html::raw(''); }
    $tag = mb_strtolower(ltrim(trim($words), '#'));
    $people = Find::kind('person', ['where' => [['tags', 'is', $tag]]])->count();
    $said = Sentence::crossing($tag, 1)[0][2] ?? 0;
    $count = max($people, $said);
    return Html::p(['class' => 'message'], Html::span($count ? Text::count($count, 'One person here is interested in “{words}”.', '{n} people here are interested in “{words}”.', ['words' => $words]) : t('Be the first here who is interested in “{words}”.', ['words' => $words]), ['class' => 'grow']),
        Html::a($count ? t('Join and meet them') : t('Join and be the first'), ['href' => '/sign-up?go=' . rawurlencode('/welcome?tags=' . rawurlencode($words)), 'class' => 'button main-button small-button']));
};
