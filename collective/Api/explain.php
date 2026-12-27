<?php
namespace Collective;

/**
 * Explains one action to a program: GET /api/do/publish?kind=event. Its questions are those of the form, as JSON Schema.
 *
 *     Person::current(ada());
 *     $says = Api::explain('publish', ['kind' => 'event']);
 *     [$says['action'], $says['title'], isset($says['asks']['properties']['time']), $says['asks']['properties']['kind']]  →  ['publish', 'Publish', true, ['const' => 'event']]
 *     $says = Api::explain('like');
 *     [array_keys($says['asks']['properties']), $says['asks']['required']]  →  [['about', 'state'], ['about']]
 *     Api::explain('sign-in')  →  throws
 *     Api::explain('nonsense')  →  throws
 */
return function (string $name, ?array $chosen = null): array {
    $chosen ??= $_GET;
    if ($name === '') { return Api::describe(new Page(Pages::get('api'), '/api')); }
    $action = Api::action($name);
    if ($action->inPerson) { throw new Problem(t('Only the person can do this, on the page itself: {address}', ['address' => Request::origin() . "/do/$action->name"]), '', 403); }
    $isAlone = in_array($action->on, ['kind', 'nothing'], true);
    $ideas = $isAlone ? [] : array_filter(Idea::many(Command::ideas(array_map('strval', array_filter((array) ($chosen['about'] ?? []), 'is_scalar')))), static fn ($idea) => Person::current()->sees($idea));
    $fields = Action::fields($action, array_values($ideas), $chosen);
    $asks = ['type' => 'object'] + Form::schema($fields);
    if ($action->on === 'kind') { $asks['properties'] = ['kind' => isset($chosen['kind']) ? ['const' => (string) $chosen['kind']] : ['type' => 'string', 'enum' => array_keys(Kind::used())]] + $asks['properties']; }
    // Whatever the action takes besides its questions
    foreach (array_diff((array) $action->takes, ['kind', 'state', 'value'], array_keys($asks['properties'])) as $one) { $asks['properties'][$one] = (object) []; }
    if ($action->relation || $action->switch) { $asks['properties']['state'] = ['type' => 'string', 'enum' => ['on', 'off'], 'description' => t('Without it, it changes to the other one')]; }
    if (! $isAlone) {
        $asks['properties'] = ['about' => ['type' => ['integer', 'string', 'array'], 'description' => t('Number, address or title of an idea, or a list of them')]] + $asks['properties'];
        $asks['required'] = ['about', ...($asks['required'] ?? [])];
    }
    if ($action->confirm) { $about = trim(($action->about ? t((string) $action->about) . ' ' : '') . t('The page asks whether one is sure; a program is not asked.')); }
    return ['action' => $action->name, 'title' => $action->called('Do'), 'about' => $about ?? t((string) $action->about), 'address' => Request::origin() . "/api/do/$action->name", 'asks' => $asks];
};
