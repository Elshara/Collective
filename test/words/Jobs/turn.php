<?php /* An owner changes the kind of answer that a question wants: what has been answered is taken over as far as it fits, never taken for something else, and is there again when the change is taken back. */

require_once NF_APP_BASE . '/test/visit.php';
$run = static function (): int { for ($n = 0; $n < 20 && ($row = Db::row('SELECT * FROM {job} WHERE url = \'collective:turn\' ORDER BY id LIMIT 1')); $n++) { Db::exec('DELETE FROM {job} WHERE id = ?', [$row['id']]); Job::work('turn', (array) json_decode((string) $row['body'], true)); } Idea::forget(); return $n; };
$code = '<img src=x onerror=alert(1)> <script>alert(2)</script> a < b';
$kind = Idea::make('kind', ['name' => 'dish', 'title' => 'Dish', 'plural' => 'Dishes', 'fields' => [['name' => 'words', 'title' => 'Words', 'type' => 'line'], ['name' => 'parts', 'title' => 'Parts', 'type' => 'rows', 'fields' => [['name' => 'what', 'title' => 'What', 'type' => 'line'], ['name' => 'amount', 'title' => 'Amount', 'type' => 'line']]]]], olivia())->save();
$soup = Idea::make('dish', ['title' => 'Soup', 'words' => $code, 'parts' => [['what' => $code, 'amount' => '3'], ['what' => 'Salt', 'amount' => 'some']]], ada())->save()->id;
$shows = static fn (int $id) => visit(Idea::get($id)->url(), ben());
[$shows($soup)[0], substr_count($shows($soup)[1], htmlspecialchars('<img src=x onerror=alert(1)>')) >= 2]  →  [200, true]

// The question wants a formatted text now, and so does the one in the list; the amounts are numbers
$change = static function (array $types) { $kind = Idea::called('kind', 'dish'); $rows = $kind->fields; foreach ($rows as $n => $row) { if (isset($types[$row['title']])) { $rows[$n]['type'] = $types[$row['title']]; } foreach ($row['fields'] ?? [] as $m => $inner) { if (isset($types[$inner['title']])) { $rows[$n]['fields'][$m]['type'] = $types[$inner['title']]; } } } return Action::run('edit', $kind, ['fields' => $rows], olivia()); };
$first = $change(['Words' => 'rich', 'What' => 'rich', 'Amount' => 'number']);
$first->isGood()  →  true
[array_column(Idea::called('kind', 'dish')->fields, 'name'), array_column(Idea::called('kind', 'dish')->fields[1]['fields'], 'name')]  →  [['words_2', 'parts'], ['what_2', 'amount_2']]
$page = $shows($soup)[1];
[str_contains($page, '<img src=x'), str_contains($page, '<script>alert(2)')]  →  [false, false]
$run()  →  3
$page = $shows($soup)[1];
[str_contains($page, '<img src=x'), str_contains($page, '<script>alert(2)'), str_contains($page, 'a &lt; b')]  →  [false, false, true]
Idea::get($soup)->words_2  →  '<p>&lt;img src=x onerror=alert(1)&gt; &lt;script&gt;alert(2)&lt;/script&gt; a &lt; b</p>'
array_column(Idea::get($soup)->parts, 'amount_2')  →  [3]

// Taken back: everything is there as it was, also what did not fit
Action::run('undo', null, ['step' => $first->step], olivia())->isGood()  →  true
[array_column(Idea::called('kind', 'dish')->fields, 'name'), array_column(Idea::called('kind', 'dish')->fields[1]['fields'], 'name')]  →  [['words', 'parts'], ['what', 'amount']]
$run();
[Idea::get($soup)->words, array_column(Idea::get($soup)->parts, 'amount')]  →  [$code, ['3', 'some']]

// Changed again: who has answered in the meantime has said it better
$change(['Words' => 'rich'])->isGood()  →  true
$row = Idea::called('kind', 'dish')->fields[0]['name'];
$other = Idea::make('dish', ['title' => 'Tea', $row => '<p>Hot</p>'], ada())->save()->id;
$run();
[Idea::get($other)->$row, str_contains(Idea::get($soup)->$row, '&lt;img')]  →  ['<p>Hot</p>', true]

// A question that is taken away, and another one of the same name: the old answers are not taken for answers to the new one
$kind = Idea::called('kind', 'dish');
$kind->fields = [$kind->fields[1]]; $kind->save();
$kind = Idea::called('kind', 'dish');
$kind->fields = [...$kind->fields, ['title' => 'Words', 'type' => 'code', 'name' => 'words']]; $kind->save();
$name = Idea::called('kind', 'dish')->fields[1]['name'];
[in_array($name, ['words', 'words_2'], true), Idea::get($soup)->$name, str_contains($shows($soup)[1], 'onerror=alert(1)> <script>')]  →  [false, null, false]

// The same question again: the old answers are there again
$kind = Idea::called('kind', 'dish');
$kind->fields = [$kind->fields[0], ['title' => 'Words', 'type' => 'line', 'name' => 'words']]; $kind->save();
[Idea::called('kind', 'dish')->fields[1]['name'], Idea::get($soup)->words === $code]  →  ['words', true]

// Names that mean the same everywhere never get another kind of answer
$sale = Idea::make('kind', ['name' => 'sale', 'title' => 'Sale', 'plural' => 'Sales', 'fields' => [['name' => 'price', 'title' => 'Price', 'type' => 'money']]], olivia())->save();
$sale->fields = [['type' => 'line'] + $sale->fields[0]]; $sale->save();
$sale->fields[0]['name']  →  'price_2'
