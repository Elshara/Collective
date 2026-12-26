<?php
/** Short ways to make people and things for the examples. */
namespace Collective;

function person_called(string $name, string|array $role = 'member'): Person {
    $person = Thing::called('person', $name);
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

/** Makes and saves a thing, by Ada unless somebody else is given. */
function make(string $kind, array $values = [], ?Person $person = null): Thing {
    return Thing::make($kind, $values + (isset($values['parent']) ? [] : ['title' => ucfirst($kind)]) + ['text' => '<p>Text</p>'], $person ?? ada())->save();
}

/** Returns the path of a small picture, or of an empty file. */
function picture(int $width = 80, int $height = 60): string {
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 200, 30, 60));
    imagepng($image, $path = tempnam($GLOBALS['directory'], 'picture'));
    return $path;
}
function empty_file(): string { return tempnam($GLOBALS['directory'], 'empty'); }

/** Returns a file with a text, or a ZIP archive with files (name => text), as people send them for an import. */
function file_called(string $text, string $name): Archive { file_put_contents($path = empty_file(), $text); return new Archive($path, $name); }
function archive(array $files, string $name = 'archive.zip'): Archive { return file_called(implode('', iterator_to_array(Archive::pack($files), false)), $name); }

/** Empties everything between the examples of two files. */
function clear(): void {
    foreach (['thing', 'thing_value', 'thing_search', 'link', 'history', 'notice', 'file', 'account', 'account_session', 'mail_queue'] as $table) { Db::exec("DELETE FROM {{$table}}"); }
    foreach (Settings::names() as $name) { if ($name !== 'any' && Setting::isSet($name)) { Setting::set($name, null); } }
    $_GET = $_POST = $_FILES = $_COOKIE = [];
    unset($_SERVER['HTTP_ACCEPT'], $_SERVER['HTTP_USER_AGENT'], $_SERVER['HTTP_REFERER']);
    $_SERVER['REQUEST_METHOD'] = 'GET';
    Session::impersonate(null);
    Text::language('');
    Thing::forget();
    olivia(); cora(); ada(); ben();
}
