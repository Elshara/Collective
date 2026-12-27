<?php
namespace Collective;

/**
 * Says how the same is done by a program, and in a terminal: one quiet line that opens. Nobody has to write it for a new
 * action or list. Only people who have made a key for a program see it, so that it is in nobody's way. The terminal is only
 * named to those who manage the network, because it needs access to the server.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Person::current(ada());
 *     Api::same(Api::request('/photos'), 'photos')->isEmpty()  →  true
 *     Pass::make(ada(), 'Script'); Pass::make(cora(), 'Script');
 *     $html = (string) Api::same(Api::request('/do/like', ['about' => $post->id]), Command::spoken('like', [$post->id]));
 *     [str_contains($html, '/api/do/like'), str_contains($html, 'collective.php')]  →  [true, false]
 *     Person::current(cora());
 *     str_contains(Api::same(Api::request('/photos'), 'photos'), 'php collective.php photos')  →  true
 *     Person::current(Person::guest());
 *     Api::same(Api::request('/photos'), 'photos')->isEmpty()  →  true
 */
return function (string $request, string $command): Html {
    $person = Person::current();
    if (! $person->id || ! $person->may('make_key') || ! array_filter(Pass::of($person), static fn ($pass) => $pass->works())) { return Html::raw(''); }
    return Html::details(['class' => 'more same'], Html::summary(t('The same in a terminal or a program')),
        Html::p(t('A program sends this, with a key of yours:'), ' ', Html::a(t('My keys'), ['href' => '/settings/keys'])), Api::copied($request, t('The request'), t('Copy the request')),
        in_array('administrator', $person->rank(), true) ? [Html::p(t('In a terminal on the server:')), Api::copied("php collective.php $command", t('The command'), t('Copy the command'))] : null);
};
