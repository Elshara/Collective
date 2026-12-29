<?php
/** Short ways to make people and ideas for the examples. */
namespace Collective;

function person_called(string $name, string|array $role = 'member'): Person {
    $person = Idea::called('person', $name);
    if ($person) { return $person; }
    Db::insertIgnore('account', ['screen_name' => $name, 'email' => "$name@example.com", 'full_name' => ucfirst($name), 'created' => time() - 86400, 'updated' => time()]);
    $person = Person::of($name);
    if (is_array($role)) { foreach ($role as $field => $value) { $person->$field = $value; } $person->save(); }
    elseif ($role === 'owner') { Setting::set('owner', $name); }
    elseif ($role !== 'member') { $person->role = $role; $person->save(); }
    return $person;
}

/** Ada and Ben are members, Cora is an administrator, and the network belongs to Olivia. */
function ada(): Person { return person_called('ada'); }
function ben(): Person { return person_called('ben'); }
function cora(): Person { return person_called('cora', 'administrator'); }
function olivia(): Person { return person_called('olivia', 'owner'); }

/** Lets visitors begin something with a format before they have an account, as somebody who builds one would choose it. */
function welcomes(string $kind, string ...$actions): void {
    $format = Kind::own(Kinds::get($kind), olivia());
    $format->guests = $actions;
    $format->save();
    Words::forget();
}

/** Makes and saves an idea, by Ada unless somebody else is given. */
function make(string $kind, array $values = [], ?Person $person = null): Idea {
    return Idea::make($kind, $values + (isset($values['parent']) || Kinds::find($kind)?->isPiece ? [] : ['title' => ucfirst($kind)]) + ['text' => '<p>Text</p>'], $person ?? ada())->save();
}

/** Returns the path of a small picture, written by hand because PHP may lack the part for pictures, or of an empty file. */
function picture(int $width = 80, int $height = 60): string {
    $part = static fn (string $name, string $data) => pack('N', strlen($data)) . $name . $data . pack('N', crc32($name . $data));
    $rows = str_repeat("\0" . str_repeat("\xC8\x1E\x3C", $width), $height);
    file_put_contents($path = tempnam($GLOBALS['directory'], 'picture'), "\x89PNG\r\n\x1A\n" . $part('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0)) . $part('IDAT', gzcompress($rows)) . $part('IEND', ''));
    return $path;
}
function empty_file(): string { return tempnam($GLOBALS['directory'], 'empty'); }

/** Returns a file with a text, or a ZIP archive with files (name => text), as people send them for an import. */
function file_called(string $text, string $name): Archive { file_put_contents($path = empty_file(), $text); return new Archive($path, $name); }
function archive(array $files, string $name = 'archive.zip'): Archive { return file_called(implode('', iterator_to_array(Archive::pack($files), false)), $name); }

/** Empties everything between the examples of two files. */
function clear(): void {
    foreach (['idea', 'idea_value', 'idea_search', 'link', 'history', 'notice', 'file', 'account', 'account_session', 'mail_queue', 'pass', 'attempt', 'job'] as $table) { Db::exec("DELETE FROM {{$table}}"); }
    foreach (Settings::names() as $name) { if ($name !== 'any' && Setting::isSet($name)) { Setting::set($name, null); } }
    $_GET = $_POST = $_FILES = $_COOKIE = [];
    unset($_SERVER['QUERY_STRING'], $_SERVER['HTTP_AUTHORIZATION'], $_SERVER['HTTP_X_API_KEY'], $_SERVER['HTTP_ACCEPT'], $_SERVER['HTTP_USER_AGENT'], $_SERVER['HTTP_REFERER']);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    Pass::current(false);
    Page::current(false);
    [Wizard::$isAsking, Talk::$draft, Talk::$ask] = [false, null, ''];
    Session::impersonate(null);
    Text::language('');
    Idea::forget();
    // The network of the examples is open to everyone. What is asked where each thing says for itself who can see it is tried by itself.
    Setting::set('privacy', 'everyone');
    olivia(); cora(); ada(); ben();
}
