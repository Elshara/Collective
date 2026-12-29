<?php
namespace Collective;

/** Everything one can do to pass something on: show it to one's followers, send it to another network, copy its address, embed it, take it along. */
return ['title' => 'Share', 'icon' => 'share-2', 'opens' => 'about', 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $isPart = ! empty($page->query['part']);
    if ($isPart) { $page->frame = 'bare'; }
    $person = Person::current();
    $idea = Idea::get((int) (is_scalar($page->query['about'] ?? null) ? $page->query['about'] : 0));
    if (! $idea || ! $person->sees($idea)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    [$page->trail, $page->way] = [[$idea->url() => $idea->headline(60)], Menu::from($idea)->path(['at:/share?about={idea}', 'deed:share'])];
    $part = static fn (string $title, mixed ...$inside) => Html::section(['class' => $isPart ? 'share-part' : 'card'], $title === '' ? null : Html::h3($title), $inside);
    $address = $idea->url(true);
    $here = Action::fits(Actions::get('share'), $idea, $person) ? $part($isPart ? '' : t('Here'), Action::form(Actions::get('share'), [$idea], [], [], ['class' => '', 'go' => $isPart ? null : $idea->url()])) : null;
    $copy = Html::div(['class' => 'share-address'], Html::input(['type' => 'text', 'readonly' => true, 'value' => $address, 'aria-label' => t('Address'), 'data-does' => 'select']), Html::button(['type' => 'button', 'data-does' => 'copy', 'data-text' => $address, 'data-only' => 'with-script', 'hidden' => true], Icon::show('copy'), t('Copy')),
        Html::button(['type' => 'button', 'data-does' => 'send', 'data-only-with' => 'share', 'data-address' => $address, 'data-title' => $idea->headline(), 'hidden' => true], Icon::show('send'), t('Send')));
    if (! $idea->isOpen()) { return Html::join([Page::top($page), $here, $part(t('Address'), $copy, Html::p(Html::span(t('Only people who may see it here can open this address.')), ['class' => 'small muted']))]); }
    $servers = (array) $person->servers;
    $links = [];
    foreach (Outlet::offered($idea) as $name => $outlet) {
        $to = Outlet::address($outlet, $idea, (string) ($servers[$name] ?? ''));
        $inside = [Icon::show((string) $outlet->icon), Html::span((string) $outlet->title)];
        $label = t('Share on {name}', ['name' => (string) $outlet->title]);
        $links[] = Html::li($to !== '' ? Html::raw('<a href="' . htmlspecialchars($to) . '" target="_blank" rel="noopener noreferrer nofollow" aria-label="' . htmlspecialchars($label) . '">' . implode('', $inside) . '</a>') : Html::a(['href' => "/do/share_to?about=$idea->id&outlet=$name", 'data-does' => 'ask', 'rel' => 'nofollow', 'aria-label' => $label], $inside));
    }
    $formats = array_filter(Formats::all(), static fn ($format) => in_array('idea', (array) $format->for, true) && (! $format->kinds || in_array($idea->kind, (array) $format->kinds, true)));
    uasort($formats, static fn ($a, $b) => $a->order <=> $b->order);
    $code = (string) Page::embedding($address, $idea->headline());
    return Html::join([Page::top($page), $here,
        $part(t('Elsewhere'), Html::ul(['class' => 'outlets'], array_slice($links, 0, 8)), count($links) > 8 ? Html::details(['class' => 'more'], Html::summary(t('More networks')), Html::ul(['class' => 'outlets'], array_slice($links, 8))) : null, $copy),
        $part('', Html::details(['class' => 'more'], Html::summary(t('Code for phones, embedding, copies')),
            Html::div(['class' => 'share-more'], Html::figure(['class' => 'code-picture'], Html::raw(Picture::code($address)), Html::figcaption(t('A phone opens the address with its camera.'))),
                Html::div(Html::h4(t('Show it on another website')), Html::pre(Html::code($code)), Html::p(Html::button(['type' => 'button', 'class' => 'small-button', 'data-does' => 'copy', 'data-text' => $code, 'data-only' => 'with-script', 'hidden' => true], Icon::show('copy'), t('Copy'))),
                    Html::h4(t('Take a copy')), Html::p(['class' => 'row wraps'], array_map(static fn ($format) => Html::a(t((string) $format->title), ['href' => strtok($idea->url(), '#') . ".$format->ending", 'class' => 'button small-button', 'download' => $format->isFile ? true : null]), array_values($formats)))))))]);
}];
