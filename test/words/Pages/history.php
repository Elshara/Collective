<?php /* Who can look into the history of what, and what it says there. */

require_once NF_APP_BASE . '/test/visit.php';
$status = static fn (?Person $person, string $address) => visit($address, $person)[0];
$post = make('post', ['title' => 'Old title', 'text' => '<p>My number is 12345</p>'], ada());
Action::run('edit', $post, ['title' => 'Roses', 'text' => '<p>Call me</p>'], ada());

// What was there before is only for those who look after it. Others see what is there now
[$status(ada(), "/history?idea=$post->id"), $status(cora(), "/history?idea=$post->id"), $status(ben(), "/history?idea=$post->id"), $status(null, "/history?idea=$post->id")]  →  [200, 200, 403, 401]
str_contains(visit("/history?idea=$post->id", ada())[1], '12345')  →  true
[str_contains(visit("/menu/local/known?about=$post->id", ada())[1], "/history?idea=$post->id"), str_contains(visit("/menu/local/known?about=$post->id", ben())[1], "/history?idea=$post->id")]  →  [true, false]

// A note belongs to everybody, so everybody can see how it has come about
$note = make('note', ['title' => 'Composting', 'text' => '<p>A</p>'], ada());
Action::run('edit', $note, ['text' => '<p>B</p>'], ben());
[$status(person_called('dina'), "/history?idea=$note->id"), $status(null, "/history?idea=$note->id")]  →  [200, 401]

// Whoever has reported, saved, muted or blocked something is named nowhere, not even to those who manage the network
Action::run('report', $post, ['why' => 'spam'], ben());
Action::run('save', $post, [], ben());
Action::run('mute', ada(), [], ben());
Action::run('block', cora(), [], ben());
$tells = static fn (string $address, Person $person) => preg_match('/Saved|Muted|Blocked|We will look at it/', substr(visit($address, $person)[1], (int) strpos(visit($address, $person)[1], '<main')));
[$tells("/history?idea=$post->id", ada()), $tells('/history?idea=' . ada()->id, ada()), $tells('/history?idea=' . cora()->id, cora()), $tells('/manage/history', cora()), $tells('/manage/overview', olivia()), $tells('/me?tab=history', ben())]  →  [0, 0, 0, 0, 0, 1]
