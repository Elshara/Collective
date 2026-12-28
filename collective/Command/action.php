<?php
namespace Collective;

/**
 * Finds the action of a command, and puts what was said into its place: what stands there without a name are the ideas; for
 * something new, first its kind and then its title or text. Returns null if the command only looks at something.
 *
 *     $command = Command::read(['event', 'Picnic', '--where=open']);
 *     Command::action($command)->name  →  'publish'
 *     $command->values  →  ['where' => 'open', 'kind' => 'event', 'title' => 'Picnic']
 *     $command = Command::read(['article', 'Tea', '--state=draft']); Command::action($command);
 *     $command->values  →  ['state' => 'draft', 'kind' => 'article', 'title' => 'Tea']
 *     $command = Command::read(['like', '17', '18']); Command::action($command);
 *     $command->ideas  →  [17, 18]
 *
 * The fact "meant" of an action says what counts here if nobody has said anything else: all settings, not only those of a page.
 *
 *     $command = Command::read(['configure', '--description=Roses']); Command::action($command);
 *     $command->values  →  ['description' => 'Roses', 'page' => 'all']
 *     Command::action(Command::read(['posts']))  →  null
 *     Command::action(Command::read(['work-now', 'at once']))  →  throws
 */
return function (Command $command): ?Word {
    if ($command->action) { return $command->action; }
    // "help 17" offers to do something, "help" and "help publish" explain
    if ($command->word === '' || $command->word === 'help' && ! preg_match('~^[\d@/#]~', $command->about[0] ?? '')) { return null; }
    $action = Command::means($command->word);
    if (! $action instanceof Word) { return null; }
    if ($action->folder === 'Kinds') { $command->values += ['kind' => $action->name]; $action = Actions::get('publish'); }
    [$values, $about] = [$command->values, $command->about];
    if ($action->on === 'kind') {
        $kind = strtolower(strtr($about[0] ?? '', '-', '_'));
        if (! isset($values['kind']) && $about && Kinds::exists($kind)) { $values['kind'] = $kind; array_shift($about); }
        // What is left is what somebody wants to say
        $first = $about ? array_key_first(array_filter(Action::fields($action, [], $values), static fn ($field) => ($field->required || $field->needs || $field->isNeeded) && $field->type()->group_of === 'Text')) : null;
        if ($first !== null && ! isset($values[$first])) { $values[$first] = implode(' ', $about); $about = []; }
    } elseif ($action->on === 'nothing' && $about) {
        // "undo 45": the first thing that the action takes
        $first = array_values(array_diff((array) $action->takes, ['state', 'value']))[0] ?? array_key_first(Action::fields($action, [], $values));
        if ($first !== null && ! isset($values[$first])) { $values[$first] = implode(' ', $about); $about = []; }
    }
    if ($about && in_array($action->on, ['kind', 'nothing'], true)) { throw new Problem(t('This is not understood: {word}', ['word' => implode(' ', $about)])); }
    $command->ideas = Command::ideas($about);
    $command->values = $values + (array) $action->meant;
    $command->about = [];
    return $command->action = $action;
};
