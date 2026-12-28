<?php /* Everything that has a button can be said as well, and everything that can be said explains itself: in a network with contents of every sort. */

require_once NF_APP_BASE . '/test/world.php';
extract(world());
Setting::set('owner', olivia()->name);
Person::current(olivia());

// Every action and every kind explains its questions, and no name means two things
$bad = [];
foreach (Actions::all() as $action) { if ($action->name !== 'any' && ($action->can('do') || $action->relation)) { try { $text = Command::help([strtr($action->name, '_', '-')]); if (! str_contains($text, 'php collective.php ')) { $bad[] = $action->name; } } catch (\Throwable $error) { $bad[$action->name] = $error->getMessage(); } } }
$bad  →  []
foreach (Kinds::all() as $kind) { if (in_array($kind->group, ['content', 'moment'], true)) { try { Command::help([$kind->name]); } catch (\Throwable $error) { $bad[$kind->name] = $error->getMessage(); } } }
$bad  →  []

// Every list can be had in every form, and every idea
$forms = ['numbers', ...array_keys(array_filter(Formats::all(), static fn ($format) => array_intersect((array) $format->for, ['export', 'feed']) && ! in_array($format->name, ['archive', 'folders', 'book', 'workbook'], true)))];
foreach (Kind::used() as $kind) { foreach ($forms as $form) { try { Command::written(Command::run(Command::read([$kind->address])), $form); } catch (\Throwable $error) { $bad["$kind->address as $form"] = $error->getMessage(); } } }
$bad  →  []
foreach (Find::kind(array_keys(Kind::used()), ['states' => Idea::STATES, 'answers' => true], olivia())->ideas(200) as $idea) { try { Command::told($idea); Command::written($idea, 'json'); } catch (\Throwable $error) { $bad["$idea->kind $idea->id"] = $error->getMessage(); } }
$bad  →  []

// Every page can be read as a text; nobody sees more than on the page itself
foreach (Pages::all() as $page) { if ($page->inner || $page->isData || $page->name === 'any' || ! $page->title) { continue; } try { $answer = Command::run(Command::read(['/' . strtr($page->name, '_', '/')])); if (is_string($answer) && trim($answer) === '') { $bad[$page->name] = 'empty'; } } catch (Problem $problem) { } catch (\Throwable $error) { $bad[$page->name] = $error->getMessage(); } }
$bad  →  []
$said = static function (string $words, Person $person) { try { return Command::told(Command::run(Command::read(Terminal::split($words)), $person)); } catch (Problem $problem) { return $problem->getMessage(); } };
[$said('/manage/system', ada()), $said('/manage/people', ben())]  →  ['You are not allowed to see this page.', 'You are not allowed to see this page.']
$ideas = Find::kind(array_keys(Kind::used()), ['states' => Idea::STATES, 'answers' => true], olivia())->ideas(200);
foreach ([ada(), ben(), cora(), Person::guest()] as $one) { foreach ($ideas as $idea) { if (str_starts_with($said((string) $idea->id, $one), 'Nothing here is called') === $one->sees($idea)) { $bad[] = "$one->name $idea->kind $idea->id"; } } }
$bad  →  []
str_contains($said('posts --size=100', Person::guest()), "$secret->id  ")  →  false
