<?php
namespace Collective;

/**
 * Explains the API in plain words: whose key it is, how to read, how to do something, and what there is.
 *
 *     $said = Api::told(null, ['photos' => Kinds::get('photo')], []);
 *     [str_contains($said, 'https://network.example/api/photos'), str_contains($said, 'Without a key')]  →  [true, true]
 */
return function (?Pass $pass, array $lists, array $actions): string {
    $api = Request::origin() . '/api';
    $format = Kind::example();
    $first = array_key_first($lists) ?? $format->address;
    $row = static fn (string $name, string $says) => "- $name: $says";
    $parts = [t('{network}, for programs.', ['network' => (string) Setting::get('name')]) . ' ' . ($pass ? t('This key is called “{title}” and belongs to {name}.', ['title' => $pass->title, 'name' => Person::current()->title]) . ' ' . $pass->told() : t('Without a key, a program can read what everybody can read. Members make keys here: {address}', ['address' => Request::origin() . '/settings/keys'])),
        t('The key is sent with each request as “Authorization: Bearer …”, or as “X-API-Key: …” if the server keeps the first one to itself.'),
        t('Reading') . "\n" . implode("\n", [
            $row("GET $api/$first", t('a list; every address of the network can be read below /api')),
            $row("GET $api/$first?words=red&sort=newest", t('searched and sorted; every field is a filter as well, such as tags=roses or published=after 2026-01-01')),
            $row("GET $api/$first?as=csv", t('in another form')), $row("GET $api/17", t('one idea, by its number'))]),
        t('Lists') . "\n" . implode("\n", array_map(static fn ($address, $kind) => $row("/$address", $kind->called('Section')), array_keys($lists), $lists))];
    if ($actions) {
        $parts[] = t('Doing') . "\n" . implode("\n", [
            $row("POST $api/do/like {\"about\": 17}", t('with one idea, or with several: “about” is a number, an address, a title, or a list of them')),
            $row("POST $api/do/publish {\"kind\": \"$format->name\", \"title\": \"Hello\"}", t('something new')),
            $row("GET $api/do/publish?kind=$format->name", t('says what an action asks')),
            $row("POST $api/files", t('sends a file; actions take its number')),
            $row("POST $api/do/undo {\"step\": 45}", t('takes something back: the answer to each action names its step'))]);
        $parts[] = t('Actions') . "\n" . implode("\n", array_map(static fn ($name, $action) => $row($name, $action->called('Do') . ($action->about ? '. ' . t((string) $action->about) : '')), array_keys($actions), $actions));
    }
    return implode("\n\n", $parts) . "\n";
};
