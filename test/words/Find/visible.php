<?php
// What a list shows must be exactly what $person->sees() allows: every combination of person, audience, state and place.
Link::add(ben()->id, 'follows', ada()->id);
$dora = person_called('dora'); Link::add($dora->id, 'follows', ada()->id); Link::add(ada()->id, 'follows', $dora->id);
$emil = person_called('emil'); Link::add(ada()->id, 'blocks', $emil->id);
$finn = Thing::make('person', ['name' => 'finn@other.example', 'title' => 'Finn', 'origin' => 'https://other.example/@finn'])->save();
$open = make('space', ['title' => 'Open'], ada()); $closed = make('space', ['title' => 'Closed', 'contents' => 'insiders'], ada()); $secret = make('space', ['title' => 'Secret', 'audience' => 'place', 'contents' => 'insiders'], cora());
$closed->admit(ben()); $closed->admit($dora, 'guide'); $secret->admit(ben(), 'host');
$album = make('album', ['title' => 'Album', 'place' => $closed->id], ben());
$things = [$open, $closed, $secret, $album];
foreach (['everyone', 'members', 'followers', 'friends', 'place', 'people', 'buyers', 'me'] as $audience) {
    foreach (['public', 'draft', 'waiting', 'scheduled', 'hidden', 'deleted'] as $state) {
        foreach ([0, $open->id, $closed->id, $secret->id, $album->id] as $place) {
            $thing = make('post', ['title' => "$audience $state $place", 'audience' => $audience, 'state' => $state, 'place' => $place, 'published' => $state === 'scheduled' ? time() + 999 : time() - 5], ada());
            $things[] = $thing;
            if ($audience === 'people') { Link::add($thing->id, 'invites', ben()->id); }
            if ($audience === 'buyers' && $state === 'public') { Link::add($dora->id, 'bought', $thing->id); $things[] = make('comment', ['parent' => $thing->id], ada()); }
        }
    }
}
$things[] = make('post', ['title' => 'later', 'published' => time() + 500], ada());
$differences = function () use ($things, $dora, $emil, $finn) {
    $wrong = [];
    foreach ([Person::guest(), ada(), ben(), cora(), olivia(), $dora, $emil, $finn] as $person) {
        foreach ([['public'], ['public', 'draft', 'waiting', 'scheduled', 'hidden', 'deleted']] as $states) {
            $found = array_flip(Find::kind(['post', 'space', 'album', 'comment'], ['states' => $states, 'answers' => true], $person)->ids());
            foreach ($things as $thing) { if (in_array($thing->state, $states, true) && isset($found[$thing->id]) !== $person->sees($thing)) { $wrong[] = ($person->name ?: 'guest') . (isset($found[$thing->id]) ? ' finds but may not see: ' : ' may see but does not find: ') . $thing->kind . ' ' . $thing->title; } }
        }
    }
    return array_slice($wrong, 0, 8);
};
$differences()  →  []
Rule::set('member', 'see', 'post', 'never'); Person::forgetRoles();
$differences()  →  []
Rule::set('member', 'see', 'post', '');
$post = make('post', [], ada());
$count = fn ($person) => Find::kind('post', ['person' => ada()->id, 'where' => [['title', 'is', 'Post']]], $person)->count();
$count(ben())  →  1
Link::add(ben()->id, 'mutes', ada()->id);
[$count(ben()), ben()->sees($post)]  →  [0, true]
