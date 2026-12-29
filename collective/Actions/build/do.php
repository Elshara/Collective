<?php
namespace Collective;

/**
 * Takes the next step in the conversation: begins something of the kind that was chosen, keeps the answer to a question, adds
 * what was written as the next part, does a command, or leads on to an answer.
 *
 *     Person::current(ada()); $say = static fn (array $values) => Action::run('build', null, $values, ada());
 *     $outcome = $say(['kind' => 'event', 'words' => 'Picnic']); $event = Idea::get((int) substr(strstr($outcome->go, 'draft='), 6));
 *     [$event->title, $event->state]  →  ['Picnic', 'draft']
 *     $say(['draft' => $event->id, 'ask' => 'time', 'words' => '2030-05-01 14:00']);
 *     Time::date(Idea::get($event->id)->time['from'], 'Y-m-d H:i')  →  '2030-05-01 14:00'
 *     $say(['draft' => $event->id, 'words' => 'Bring cake'])->message  →  'Added.'
 *     $say(['draft' => $event->id, 'words' => 'And tea']);
 *     Idea::get($event->id)->text  →  '<p>Bring cake</p><p>And tea</p>'
 *     [$say(['draft' => $event->id, 'words' => 'publish'])->isGood(), Idea::get($event->id)->state]  →  [true, 'public']
 *     $say(['words' => 'The roses are out'])->go  →  '/say?words=The%20roses%20are%20out'
 *     str_starts_with($say(['words' => 'make an album called Summer'])->go, '/say?draft=')  →  true
 *     $say(['words' => 'undo'])->message  →  'Taken back.'
 *     Idea::written('Summer')  →  null
 *     $say(['words' => 'show me photos'])->go  →  '/photos'
 *
 * What has been written in the menu goes on there, with the next question that is open.
 *
 *     Person::current(olivia()); $add = static fn (string $kind, string $words) => Action::run('build', null, ['kind' => $kind, 'words' => $words, 'add' => '1'], olivia())->go;
 *     [preg_replace('/\d+/', '5', $add('event', 'Picnic')), $add('event', '')]  →  ['/do/edit?about=5&step=time', '/do/publish?kind=event']
 *     $add('view', 'Newest photos')  →  '/do/publish?kind=view&title=Newest%20photos&step=view'
 *     Person::current(ada());
 *
 * On the page of something, a word is about that.
 *
 *     $post = make('post', ['title' => 'Roses'], ben());
 *     [$say(['words' => 'Like', 'here' => $post->id])->message, Link::exists(ada()->id, 'likes', $post->id), $say(['words' => 'share', 'here' => $post->id])->go]  →  ['Liked.', true, "/do/share?about=$post->id"]
 *
 * What is being built can be kept as a template, and begins something new when somebody writes its name.
 *
 *     $tea = Talk::begin(Kinds::get('event'), "Weekly tea tomorrow 15:00\nBring a cup");
 *     str_starts_with($say(['draft' => $tea->id, 'words' => 'keep this as Tea time'])->message, 'Kept as “Tea time”.')  →  true
 *     $new = Idea::get((int) substr(strstr($say(['words' => 'tea time'])->go, 'draft='), 6));
 *     [$new->id !== $tea->id, $new->title, $new->text, $new->state]  →  [true, 'Weekly tea', '<p>Bring a cup</p>', 'draft']
 *     $say(['draft' => $tea->id, 'words' => 'tea time'])->message  →  '“Tea time” has been put in.'
 *     $say(['draft' => Talk::begin(Kinds::get('event'), 'Tea')->id, 'ask' => 'time', 'words' => 'some day'])->problems  →  ['words' => 'Please enter a date and a time.']
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $text = static fn (string $name) => trim(is_scalar($values[$name] ?? null) ? (string) $values[$name] : '');
    [$words, $ask] = [$text('words'), $text('ask')];
    $draft = Idea::get((int) $text('draft'));
    if ($draft && (! $person->may('edit', $draft) || $draft->state === 'deleted')) { $draft = null; }
    // From the menu, the questions of the format go on in the menu; in the conversation, they go on there. It has begun already, so the next question comes at once
    $isAdding = $text('add') !== '';
    $asks = static fn (string $action, array $ideas, array $given): string => "/do/$action?" . http_build_query(array_filter($given + ['step' => Wizard::of(Actions::get($action), $ideas, $given)->next()], static fn ($one) => ! in_array($one, [null, ''], true)), '', '&', PHP_QUERY_RFC3986);
    $go = static fn (?Idea $draft) => ! $draft ? '/say' : ($isAdding && $draft->state === 'draft' ? $asks('edit', [$draft], ['about' => $draft->id]) : "/say?draft=$draft->id");
    $done = static function (Outcome $done) use ($outcome): Outcome { if (! $done->isGood()) { throw new Problem($done->message ?: implode(' ', $done->refused), 'words'); } $outcome->step = $done->step; return $done; };
    $files = array_values(array_map(static fn ($file) => (int) $file['id'], array_filter(File::list($values['files'] ?? null), static fn ($file) => isset($file['id']))));
    // Something that is to stand on the page that is open
    if ($text('onto') !== '') { Actions::get('build')->onto($text('onto'), $text('page') === 'first' ? Home::canvas($person) : Idea::get((int) $text('page')), $words, $files, $person, $outcome); return; }
    // A format that does not exist yet: four questions first
    if ($text('own') !== '') { $outcome->go = '/do/shape?' . http_build_query(array_filter(['words' => $words, 'sent' => implode(',', $files)]), '', '&', PHP_QUERY_RFC3986); return; }
    // On a page about something, a word such as "like" or "delete" means that
    $here = Idea::get((int) $text('here'));
    if ($here && ! $draft && $person->sees($here)) {
        foreach (Action::offers($here, $person) as $name => $action) {
            if (! in_array(mb_strtolower($words), array_unique([mb_strtolower($action->called('Do', [], $here)), mb_strtolower($action->called('Do')), strtr($name, '_', ' ')]), true)) { continue; }
            if ($action->confirm || Action::fields($action, [$here])) { $outcome->go = "/do/$name?about=$here->id"; return; }
            $outcome->message = $done(Action::run($name, $here, [], $person))->message;
            $outcome->go = strtok($here->url(), '#');
            return;
        }
    }
    // Something new: chosen, or asked for by its name
    $meant = $text('kind') === '' && ! $draft ? Talk::meant($words) : null;
    if ($meant) { $words = $meant['words']; }
    if ($kind = $meant['kind'] ?? Kinds::find($text('kind'))) {
        $place = Idea::get((int) $text('place'));
        if ($place && ! ($place->takes($kind->name) && $person->may('fill', $place))) { $place = null; }
        // Without a word there is nothing to begin with; and what is built, such as a page, is there when all has been said about it
        if ($isAdding && ($kind->group === 'building' || $words === '' && ! $files)) {
            [$first, $rest] = explode("\n", $words, 2) + ['', ''];
            $given = array_filter(['kind' => $kind->name, 'place' => $place?->id, 'kinds' => $kind->name === 'action' && ($on = Kinds::find($text('on'))) ? $on->name : '', 'title' => mb_strlen($first) < 100 ? $first : '', 'text' => mb_strlen($first) < 100 ? trim($rest) : $words]);
            $outcome->go = $words === '' ? '/do/publish?' . http_build_query($given, '', '&', PHP_QUERY_RFC3986) : $asks('publish', [], $given);
            return;
        }
        if (! $place) { Kind::take($kind, $person); } // from the shelf, if it is there
        if (! isset((Kind::offered($place) + ['step' => 1])[$kind->name]) || ! $person->may('publish', $kind->name)) { throw new Problem(t('This is not possible here.'), 'words'); }
        $made = Talk::begin($kind, $words, $place, null, $files);
        $outcome->step = History::add($person, 'publish', $made, ['_made' => [$made->id, ...array_diff($made->held(), [$made->id])]]);
        $outcome->message = t('Your {kind} has begun.', ['kind' => $kind->called('one')]);
        $outcome->go = $go($made);
        return;
    }
    // A template: chosen, or its name alone. It goes into what is being built, or begins something
    $isBuilding = $draft && $draft->state === 'draft';
    $kept = $text('template') !== '' ? [Template::all($person)[$text('template')] ?? null, $words] : Template::meant($words);
    if ($kept && $kept[0] && ($text('template') !== '' || $kept[1] === '')) {
        if ($isBuilding) {
            $left = [];
            $step = Step::take(static function () use ($kept, $draft, &$left) { $left = Template::put($kept[0], $draft); }, [$draft]);
            [$old, $new] = Idea::diff($step->ideas[$draft->id], Idea::copyOf($draft));
            $outcome->step = History::add($person, 'edit', $draft, $old ?: null, $new ?: null);
            $outcome->message = t('“{name}” has been put in.', ['name' => $kept[0]['title']]) . ($left ? ' ' . t('There is no room here for: {list}', ['list' => implode(', ', $left)]) : '');
            $outcome->go = $go($draft);
            return;
        }
        Kind::take($kept[0]['kind'], $person);
        if (! Kind::isOn($kept[0]['kind']) || ! $person->may('publish', $kept[0]['kind']->name)) { throw new Problem(t('This is not possible here.'), 'words'); }
        $made = Talk::begin($kept[0]['kind'], $kept[1], null, $kept[0], $files);
        $outcome->step = History::add($person, 'publish', $made, ['_made' => [$made->id, ...array_diff($made->held(), [$made->id])]]);
        $outcome->message = t('Your {kind} has begun with “{name}”.', ['kind' => $kept[0]['kind']->called('one'), 'name' => $kept[0]['title']]);
        $outcome->go = $go($made);
        return;
    }
    $isSlash = str_starts_with($words, '/') && preg_match('~^/[a-z][\w-]*(\s|$)~i', $words) && ! Talk::looks($words);
    if ($isSlash) {
        // "/undo", "/like 17": what a command says is done at once
        $command = Command::read(Terminal::split(substr($words, 1)));
        $command->via = 'page';
        $answer = Command::run($command, $person);
        if ($answer instanceof Outcome) { $done($answer); }
        $outcome->message = $answer instanceof Outcome ? $answer->message : '';
        $outcome->go = $answer instanceof Outcome ? $go($answer->made ?? $draft) : '/say?words=' . rawurlencode(substr($words, 1));
        return;
    }
    $says = trim(mb_strtolower($words), " .!");
    // Whoever looks after the network does not have to wait for a new version
    if ($person->may('update') && in_array($says, array_map('trim', explode(',', mb_strtolower(t('update,update the network,get the newest version')))), true)) { $answer = $done(Action::run('update', null, [], $person)); $outcome->message = $answer->message; $outcome->go = $answer->go; return; }
    if (in_array($says, array_map('trim', explode(',', mb_strtolower(t('undo,take it back,undo that')))), true)) { $done(Action::run('undo', null, ['step' => 'last'], $person)); $outcome->message = t('Taken back.'); $outcome->go = $go($draft && $draft->refresh()->state !== 'deleted' ? $draft : null); return; }
    $is = static fn (string $list) => in_array($says, array_map('trim', explode(',', mb_strtolower(t($list)))), true);
    if ($draft && $draft->state === 'draft') {
        if ($is('publish,publish it,post it,post,send it,done,finished')) { $done(Action::run('release', $draft, [], $person)); $outcome->message = t('Published.'); $outcome->go = $go($draft); return; }
        $verbs = implode('|', array_map(static fn ($one) => preg_quote(trim($one), '/'), explode(',', t('keep,save'))));
        if (preg_match("/^(?:$verbs)\s+(?:this|it|that)?\s*as\s+(?:an?\s+)?(?:template\b\s*)?(?:called\s+|named\s+)?[\"“]?(.*?)[\"”]?$/iu", $words, $match)) { $kept = $done(Action::run('keep_template', $draft, ['title' => $match[1] !== '' ? $match[1] : $draft->headline(80)], $person)); $outcome->message = $kept->message; $outcome->go = $go($draft); return; }
        if ($is('later,not now,leave it,save it,keep it')) { $outcome->message = $ask === '' ? t('It is kept for another day.') : ''; $outcome->go = $ask === '' ? '/say' : $go($draft); return; }
        if ($is('throw it away,delete it,delete,cancel')) { $done(Action::run('delete', $draft, [], $person)); $outcome->message = t('It is gone.'); $outcome->go = '/say'; return; }
        $field = $ask === '' ? null : Field::of($draft)[$ask] ?? null;
        if ($field) {
            $value = $values[$field->name] ?? null;
            if ($words !== '') { try { $value = $field->read($words, $draft->{$field->name}); } catch (Problem $problem) { throw new Problem($problem->getMessage(), 'words'); } }
            $done(Action::run('edit', $draft, [$field->name => $value], $person, 'page', true));
            $outcome->message = in_array($value, [null, '', []], true) ? t('Left open.') : t('Saved.');
            $outcome->go = $go($draft);
            return;
        }
        // Whatever is written now is the next part of it, unless it asks for something else
        if ($words !== '' && isset(Field::askedIn($draft->kind)['text']) && ! Talk::looks($words)) {
            $done(Action::run('edit', $draft, ['text' => $draft->text . Markup::html($words, Markup::guess($words))], $person, 'page', true));
            $outcome->message = t('Added.');
            $outcome->go = $go($draft);
            return;
        }
    }
    // Whoever asks for a page gets it; everything else is answered
    $outcome->go = Talk::looks($words) ?? '/say?words=' . rawurlencode($words);
};
