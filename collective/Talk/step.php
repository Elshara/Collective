<?php
namespace Collective;

/**
 * Says what comes next for a draft: the question that is asked now, or, if nothing is missing any more, what it consists of and how it can
 * be finished. Whoever writes something else adds it as the next part.
 *
 *     Person::current(ada()); $event = Talk::begin(Kinds::get('event'), 'Picnic');
 *     $html = (string) Talk::step($event);
 *     [str_contains($html, 'data-ask="time"'), str_contains($html, 'When does it take place?'), str_contains($html, '/do/release')]  →  [true, true, false]
 *     $event->time = ['from' => 1893456000]; $event->save();
 *     $html = (string) Talk::step($event);
 *     [str_contains($html, 'data-ask=""'), str_contains($html, '/do/release'), str_contains($html, 'step=spot')]  →  [true, true, true]
 *     str_contains(Talk::step($event, 'spot'), 'data-ask="spot"')  →  true
 */
return function (Idea $draft, string $ask = ''): Html {
    $wizard = Wizard::of(Actions::get('edit'), [$draft], $ask === '' ? [] : ['step' => $ask], ['back' => '/']);
    $shown = $wizard->show();
    return Talk::said($shown, false, ['data-draft' => $draft->id, 'data-ask' => $wizard->at]);
};
