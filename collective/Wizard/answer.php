<?php
namespace Collective;

/**
 * Takes the answer to one question. It is kept, and the next question comes; without an answer it does not go on. The last button does
 * what has been said, with all answers together.
 *
 *     $page = Page::find('/do/report');
 *     $_SERVER['HTTP_ACCEPT'] = 'application/json';
 *     Person::current(ada());
 *     $post = make('post', [], ben());
 *     Wizard::answer($page, Actions::get('report'), [$post->id], ['_step' => 'why', 'why' => ''])['ok']  →  false
 *     str_contains(Wizard::answer($page, Actions::get('report'), [$post->id], ['_step' => 'why', 'why' => 'spam'])['next'], 'walk=')  →  true
 *     parse_str(parse_url(Wizard::answer($page, Actions::get('report'), [$post->id], ['_step' => 'why', 'why' => 'spam', '_done' => '1', '_then' => 'text'])['address'], PHP_URL_QUERY), $query);
 *     [$query['step'], Wizard::kept($query['walk'])['sent']]  →  ['text', ['why' => 'spam']]
 */
return function (Page $page, Word $action, array $ids, array $sent): mixed {
    $given = array_diff_key($sent, ['_form' => 0, '_step' => 0, '_done' => 0, '_empty' => 0, '_then' => 0, '_sealed' => 0, '_shows' => 0, '_suggested' => 0]);
    $kept = is_string($sent['walk'] ?? null) ? Wizard::kept($sent['walk']) : null;
    if (! $ids && $kept) { $ids = $kept['ideas']; }
    $ideas = Action::allow($action, $ids, $given + ($kept['given'] ?? []));
    $name = is_string($sent['_step'] ?? null) ? $sent['_step'] : '';
    $wizard = Wizard::of($action, $ideas, array_diff_key($given, [$name => 0, $name . '_format' => 0]));
    $sealed = is_string($sent['_sealed'] ?? null) ? json_decode((string) Secret::open($sent['_sealed']), true) : null;
    if (is_array($sealed) && $sealed['action'] === $action->name && $sealed['time'] > time() - 1800) { $wizard->secret = (array) $sealed['values']; }
    $isDone = ! empty($sent['_done']);
    $isAll = ! empty($sent['_suggested']) && $wizard->example;
    $then = is_string($sent['_then'] ?? null) ? $sent['_then'] : '';
    if ($name !== '') {
        [$fields, $values] = $wizard->read();
        $field = $fields[$name] ?? null;
        if (! $field) { return $wizard->respond($page); } // it is not asked any more after what has been answered since
        $own = array_intersect_key($sent, [$name => 0, $name . '_format' => 0]);
        // Whoever takes everything that is suggested takes what stands in this question as well
        if ($isAll && in_array($own[$name] ?? null, [null, '', []], true)) { $own = [$name => $wizard->example['with'][$name] ?? null]; }
        if (! empty($sent['_empty']) && ! $field->required) { $own = [$name => '']; }
        else {
            // That it applies is known already: what it depends on is not sent again
            [$read, $problems] = Form::read([$name => new Field($name, ['when' => null] + $field->facts)], ['_form' => '1'] + $own, $values);
            $isOpen = in_array($read[$name], [null, '', []], true);
            // Whoever wants to say something else first comes back to this question afterwards
            if ($isOpen && $then !== '' && isset($fields[$then])) { $wizard->keep()->at = $then; return $wizard->respond($page); }
            if (! $problems && $isOpen && ! (count($fields) === 1 && ! $field->required)) { [$problems[$name], $own] = [t('Please give an answer first. Then it goes on.'), [$name => '']]; }
            // A file has been sent once; from now on it is meant by its number
            if (! $problems && ! $isOpen && $field->type()->is('files')) { $files = array_map(static fn ($file) => array_intersect_key($file, ['id' => 0, 'alt' => 0]), File::list($read[$name])); $own = [$name => $files]; File::sent($name, true); }
            if ($problems) { if (! $field->type()->is('password')) { $wizard->sent = $own + $wizard->sent; } $wizard->at = $name; $wizard->problems = $problems; return $wizard->respond($page); }
        }
        if ($wizard->keeps && $action->leads) { return Action::answer($page, $action, array_map(static fn ($idea) => $idea->id, $ideas), array_diff_key($wizard->given, $fields) + $own); }
        if ($wizard->keeps) {
            $wasOpen = $wizard->next() !== '';
            $outcome = Action::run($action->name, array_values($ideas), array_diff_key($wizard->given, $fields) + $own);
            if ($outcome->isGood() && $isAll) { foreach ($ideas as $idea) { $idea->_open = null; $idea->save(); } }
            if (! $outcome->isGood()) { $wizard->at = $name; $wizard->problems = $outcome->problems ?: ['' => $outcome->message ?: implode(' ', $outcome->refused)]; return $wizard->respond($page); }
            Idea::forget();
            // Left out on purpose: then it is not asked again
            if (($own[$name] ?? null) === '' && $action->can('leave')) { $action->leave(Idea::many(array_map(static fn ($idea) => $idea->id, $ideas)), $name); }
            // One value, changed from the menu: it is done, and whoever has changed it stays where they are
            if ($wizard->isAlone) { return Action::respond($page, $action, $outcome, $wizard->given + ['_alone' => 1]); }
            // An action says where it goes on: what it is about may have another name in the program now
            parse_str(str_starts_with((string) $outcome->go, "/do/$action->name?") ? (string) parse_url($outcome->go, PHP_URL_QUERY) : '', $goes);
            $again = Wizard::of($action, Idea::many(array_map(static fn ($idea) => $idea->id, $ideas)), $goes + $wizard->given, $wizard->look);
            $again->was = $name;
            // The last thing that was open: then it goes on with what builds on it
            if ($wasOpen && $again->next() === '' && $action->can('then') && ($then = $action->then())) { $then->look = $wizard->look; return $then->respond($page, $outcome->message, Action::ways($outcome)); }
            $answer = $again->respond($page, $outcome->message, Action::ways($outcome));
            return is_array($answer) ? $answer + ['renews' => (bool) $action->renews] : $answer;
        }
        // The first answer makes a draft of something new: from now on, everything goes into that
        if ($isAll) { $wizard->sent += $wizard->example['with']; }
        if ($action->can('starts') && ($begun = $action->starts($wizard, $own))) { return $begun->respond($page); }
        if ($field->type()->is('password')) { $wizard->secret = $own + $wizard->secret; } else { $wizard->sent = $own + $wizard->sent; }
    }
    if ($then !== '') { $wizard->keep()->at = $then; return $wizard->respond($page); }
    if (! $isDone || $wizard->next() !== '') { return $wizard->keep()->respond($page); }
    return Action::answer($page, $action, array_map(static fn ($idea) => $idea->id, $ideas), $wizard->secret + $wizard->sent + $wizard->given, $wizard);
};
