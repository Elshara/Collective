<?php
namespace Collective;

/**
 * The page of a copy: how far it is, then the button for downloading it, and what can be done with it.
 *
 *     make('post', ['title' => 'Roses'], ada()); Person::current(ada());
 *     $export = Export::begin(ada(), ['what' => 'mine'], 'markdown')->work(5);
 *     $html = (string) $export->shown(Page::find($export->url()));
 *     [str_contains($html, 'href="' . $export->url() . '/' . $export->called . '"'), str_contains($html, 'What to do with it')]  →  [true, false]
 */
return function (Export $export, Page $page): Html {
    $person = Person::current();
    $page->title = $export->title;
    $page->trail = ['/export' => t('Take along')];
    $page->isIndexed = false;
    Notice::seen($person, $export);
    $format = Formats::find((string) $export->format);
    $address = $export->url() . '/' . rawurlencode((string) $export->called);
    $isThere = $export->stage === 'finished' && is_dir(Config::volatilePath("work/$export->id"));
    if ($export->stage !== 'finished') { $page->about = $export->total ? Text::count((int) $export->total, 'One entry', '{n} entries') : ''; }
    else { $page->about = Time::date((int) $export->finished); }
    // The download begins by itself, the first time
    if ($isThere && ! empty($page->query['ready'])) { $page->headers['Refresh'] = "1; url=$address"; }
    $until = (int) $export->finished + 7 * 86400;
    return Html::join([Html::section(['class' => 'card'], $export->inside(true),
        $isThere ? Html::div(['class' => 'buttons'], Html::a(['href' => $address, 'class' => 'button main-button', 'download' => (string) $export->called], Icon::show('download'), t('Download'), ' ', Html::small('(' . File::size((int) $export->size) . ')')), Html::a(['href' => '/export', 'class' => 'button'], Icon::show('plus'), t('Another one')), Action::button('delete', $export, ['class' => 'plain'])) : null,
        $isThere ? Html::p(['class' => 'muted'], $export->every ? [Icon::show('repeat'), ' ', t('It is made anew: {when}', ['when' => Time::date((int) $export->next)])] : t('It stays here until {date}, and only you can download it.', ['date' => Time::date($until, t('j F Y'))])) : null,
        $export->every ? Action::button('pause', $export, ['inside' => [Icon::show('pause'), Html::span(t('Do not make it anew any more'))]]) : null,
        $export->stage === 'finished' && ! $isThere ? Html::p(t('The file is not there any more.')) : null, $export->troubles()),
        $isThere && $format?->then ? Html::section(['class' => 'card'], Html::h2(t('What to do with it')), Html::ol(['class' => 'steps-list'], array_map(static fn ($step) => Html::li(t((string) $step)), (array) $format->then))) : null]);
};
