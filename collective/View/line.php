<?php
namespace Collective;

/**
 * Says in one line how a list is shown: every value in it leads to its question. What has been chosen to see only some of them stands
 * there as well, and can be taken away again.
 *
 *     $line = (string) (new View(['kinds' => ['photo'], 'display' => 'gallery'], [], '/photos'))->line();
 *     [str_contains($line, 'Pictures'), str_contains($line, 'step=display'), str_contains($line, '/do/only?of=%2Fphotos'), str_contains($line, '<form')]  →  [true, true, true, false]
 *     str_contains((new View(['kinds' => ['photo']], ['words' => 'roses'], '/photos'))->line(), 'href="/photos"')  →  true
 *     (string) (new View(['kinds' => ['photo']]))->line()  →  ''
 */
return function (View $view): Html {
    if ($view->path === '' || $view->path[0] !== '/') { return Html::raw(''); }
    $address = $view->address(['page' => null]);
    if (! View::at($address)) { return Html::raw(''); }
    $is = $view->find->view;
    $ask = static fn (string $step, string $what, string $text) => Html::a($text, ['aria-label' => "$what: $text", 'href' => '/do/set_view?' . http_build_query(['of' => $address, 'step' => $step], '', '&', PHP_QUERY_RFC3986), 'data-does' => 'ask', 'rel' => 'nofollow', 'class' => 'word']);
    $displays = $view->displays();
    $sorts = $view->sorts();
    $parts = [];
    if (count($displays) > 1) { $parts[] = Text::html('Shown as {display}.', ['display' => $ask('display', t('Shown as'), isset($displays[$is['display'] ?? 'cards']) ? t((string) $displays[$is['display'] ?? 'cards']->title) : t('Cards'))]); }
    if (count($sorts) > 1) { $parts[] = Text::html('Order: {order}.', ['order' => $ask('sort', t('Order'), (string) ($sorts[$is['sort'] ?? 'newest'] ?? t('Newest')))]); }
    if ($view->fields() || ($view->facts['words'] ?? '') !== false) { $parts[] = Html::a(t('Only some of them'), ['href' => '/do/only?of=' . rawurlencode($address), 'data-does' => 'ask', 'rel' => 'nofollow', 'class' => 'word']); }
    if (! empty($view->facts['bulk']) && $view->person->id) { $parts[] = Html::a(t('Several at once'), ['href' => '/do/several?of=' . rawurlencode($address), 'data-does' => 'ask', 'rel' => 'nofollow', 'class' => 'word']); }
    $parts[] = Html::a(t('More about this list'), ['href' => '/do/set_view?of=' . rawurlencode($address), 'data-does' => 'ask', 'rel' => 'nofollow', 'class' => 'word']);
    return Html::div(['class' => 'list-line'], Html::p(array_map(static fn ($part) => [$part, ' '], $parts)), $view->chips());
};
