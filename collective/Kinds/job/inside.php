<?php
namespace Collective;

/**
 * Lets people apply: on the website of the employer, or with a message.
 *
 *     $job = make('job', ['title' => 'Gardener', 'company' => 'Green', 'apply' => 'https://green.example/jobs'], ada()); Person::current(ben());
 *     str_contains($job->word()->inside($job), 'href="https://green.example/jobs"')  →  true
 */
return function (Thing $job, bool $isWhole = false): Html {
    $person = Person::current();
    if ($job->ends && $job->ends < time()) { return Html::p(Html::span(t('No longer open'), ['class' => 'badge'])); }
    if ($job->apply) { return Html::p(Html::a(['href' => $job->apply, 'class' => 'button main-button small-button', 'rel' => 'nofollow noopener'], Icon::show('external-link'), t('Apply'))); }
    return $person->id && $job->person !== $person->id && Action::fits(Actions::get('write'), $job->author(), $person) ? Html::p(Html::a(['href' => "/do/write?about=$job->person&text=" . rawurlencode($job->url(true) . ' '), 'class' => 'button main-button small-button', 'data-does' => 'ask', 'rel' => 'nofollow'], Icon::show('mail'), t('Apply'))) : Html::raw('');
};
