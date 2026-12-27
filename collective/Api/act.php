<?php
namespace Collective;

/**
 * Does an action for a program, and says what has become of it: the same message as on the page, what is wrong by question, what
 * was made, and how to take it back.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Person::current(ada()); $page = Page::find('/api');
 *     $pass = Pass::opened(Pass::make(ada(), 'Phone', ['can' => 'all'])); Pass::current($pass);
 *     $answer = Api::act($page, 'edit', ['about' => $post->id, 'title' => 'Tulips']);
 *     [$answer['ok'], $answer['message'], $answer['undo']['address'], History::of(['idea' => $post->id])[0]['via'] === $pass->way()]  →  [true, 'Changed.', 'https://network.example/api/do/undo', true]
 *     Api::act($page, 'undo', ['step' => $answer['undo']['step']])['ok']  →  true
 *     (array) Api::act($page, 'publish', ['kind' => 'event', 'title' => 'Picnic'])['problems']  →  ['time' => 'This is needed.']
 *     $page->status  →  422
 *     Api::act($page, 'change-password', ['old' => 'x'])  →  throws
 *     Api::act($page, 'edit', ['about' => $post->id, 'colour' => 'red'])  →  throws
 *     Api::act($page, 'edit', ['title' => 'Tulips'])  →  throws
 */
return function (Page $page, string $name, array $sent): array {
    $pass = Pass::current() ?? throw new Problem(t('Doing something needs a key.'), '', 401);
    $action = Api::action($name);
    $command = new Command;
    $command->word = $action->name;
    $command->action = $action;
    $command->via = $pass->way();
    if (! in_array($action->on, ['kind', 'nothing'], true)) {
        $about = $sent['about'] ?? [];
        $command->ideas = Command::ideas(array_map('strval', array_filter((array) $about, 'is_scalar')));
        unset($sent['about']);
    }
    $command->values = $sent + (array) $action->meant;
    $refusal = $action->inPerson ? '' : $pass->refusal($action, $command->values + ['step' => '']);
    if ($refusal !== '') { throw new Problem($refusal, '', 403); }
    $outcome = Command::act($command, Person::current());
    if (! $outcome->isGood() && ! $outcome->done) { $page->status = $outcome->problems ? 422 : 403; }
    return $outcome->toArray() + ['undo' => $outcome->step === null ? null : ['address' => Request::origin() . '/api/do/undo', 'step' => $outcome->step]];
};
