<?php
namespace Collective;

/** Everything one can do to pass something on: show it to one's followers, send it to another network, copy its address, embed it, take it along. */
return ['title' => 'Share', 'icon' => 'share-2', 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $isPart = ! empty($page->query['part']);
    if ($isPart) { $page->frame = 'bare'; }
    $person = Person::current();
    $thing = Thing::get((int) (is_scalar($page->query['about'] ?? null) ? $page->query['about'] : 0));
    if (! $thing || ! $person->sees($thing)) { throw new Problem(t('It does not exist any more.'), '', 404); }
    $page->trail = [$thing->url() => $thing->headline(60)];
    $part = static fn (string $title, mixed ...$inside) => Html::section(['class' => $isPart ? 'share-part' : 'card'], $title === '' ? null : Html::h3($title), $inside);
    $address = $thing->url(true);
    $here = Action::fits(Actions::get('share'), $thing, $person) ? $part($isPart ? '' : t('Here'), Action::form(Actions::get('share'), [$thing], [], [], ['class' => '', 'go' => $isPart ? null : $thing->url()])) : null;
    $copy = Html::div(['class' => 'share-address'], Html::input(['type' => 'text', 'readonly' => true, 'value' => $address, 'aria-label' => t('Address'), 'data-does' => 'select']), Html::button(['type' => 'button', 'data-does' => 'copy', 'data-text' => $address, 'data-only' => 'with-script', 'hidden' => true], Icon::show('copy'), t('Copy')),
        Html::button(['type' => 'button', 'data-does' => 'send', 'data-only-with' => 'share', 'data-address' => $address, 'data-title' => $thing->headline(), 'hidden' => true], Icon::show('send'), t('Send')));
    if (! $thing->isOpen()) { return Html::join([$isPart ? Html::h2(t('Share')) : null, $here, $part(t('Address'), $copy, Html::p(Html::span(t('Only people who may see it here can open this address.')), ['class' => 'small muted']))]); }
    $servers = (array) $person->servers;
    $links = [];
    foreach (Outlet::offered($thing) as $name => $outlet) {
        $to = Outlet::address($outlet, $thing, (string) ($servers[$name] ?? ''));
        $inside = [Icon::show((string) $outlet->icon), Html::span((string) $outlet->title)];
        $links[] = Html::li($to !== '' ? Html::raw('<a href="' . htmlspecialchars($to) . '" target="_blank" rel="noopener noreferrer nofollow">' . implode('', $inside) . '</a>') : Html::a(['href' => "/do/share_to?about=$thing->id&outlet=$name", 'data-does' => 'ask', 'rel' => 'nofollow'], $inside));
    }
    $formats = array_filter(Formats::all(), static fn ($format) => in_array('thing', (array) $format->for, true) && (! $format->kinds || in_array($thing->kind, (array) $format->kinds, true)));
    uasort($formats, static fn ($a, $b) => $a->order <=> $b->order);
    $code = (string) Page::embedding($address, $thing->headline());
    return Html::join([$isPart ? Html::h2(t('Share')) : null, $here,
        $part(t('Elsewhere'), Html::ul(['class' => 'outlets'], array_slice($links, 0, 8)), count($links) > 8 ? Html::details(['class' => 'more'], Html::summary(t('More networks')), Html::ul(['class' => 'outlets'], array_slice($links, 8))) : null, $copy),
        $part('', Html::details(['class' => 'more'], Html::summary(t('Code for phones, embedding, copies')),
            Html::div(['class' => 'share-more'], Html::figure(['class' => 'code-picture'], Html::raw(Picture::code($address)), Html::figcaption(t('A phone opens the address with its camera.'))),
                Html::div(Html::h4(t('Show it on another website')), Html::pre(Html::code($code)), Html::p(Html::button(['type' => 'button', 'class' => 'small-button', 'data-does' => 'copy', 'data-text' => $code, 'data-only' => 'with-script', 'hidden' => true], Icon::show('copy'), t('Copy'))),
                    Html::h4(t('Take a copy')), Html::p(['class' => 'row wraps'], array_map(static fn ($format) => Html::a(t((string) $format->title), ['href' => strtok($thing->url(), '#') . ".$format->ending", 'class' => 'button small-button', 'download' => $format->isFile ? true : null]), array_values($formats)))))))]);
}];
