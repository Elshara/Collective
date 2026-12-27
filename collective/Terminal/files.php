<?php
namespace Collective;

/**
 * Takes over the files of this computer that are named in the answers: "--file=/home/ada/rose.jpg". Only for the terminal:
 * whoever uses it can read them anyway. The files themselves stay where they are.
 *
 *     Person::current(ada()); $path = picture(); $fields = Field::list(['picture' => ['type' => 'picture'], 'title' => []]);
 *     $values = Terminal::files($fields, ['picture' => $path, 'title' => $path], ada());
 *     [File::own($values['picture'][0]['id'], ada())['type'], $values['title'] === $path, is_file($path)]  →  ['image/png', true, true]
 *     Terminal::files($fields, ['picture' => $path . '.gone'], ada())  →  throws
 */
return function (array $fields, array $values, Person $person): array {
    foreach ($fields as $name => $field) {
        if (! isset($values[$name]) || ! $field->type()->is('files')) { continue; }
        $files = [];
        foreach (is_array($values[$name]) ? $values[$name] : [$values[$name]] as $one) {
            if (is_array($one) || ctype_digit((string) $one) || (string) $one === '') { $files[] = is_array($one) ? $one : ['id' => $one]; continue; }
            $path = str_starts_with($one, '~/') ? getenv('HOME') . substr($one, 1) : $one;
            // Whoever gives the command may read it, even if the network runs as somebody else
            $here = Terminal::asMyself(static function () use ($path) {
                if (! is_file($path) || ! is_readable($path)) { return ''; }
                $copy = tempnam(Files::temporaryDirectory(), 'mine');
                copy($path, $copy); chmod($copy, 0644);
                return $copy;
            });
            if ($here === '') { throw new Problem(t('There is no file “{name}”.', ['name' => $one]), $name); }
            try { $files[] = ['id' => File::add($here, basename($path), $person)['id']]; } finally { @unlink($here); }
        }
        $values[$name] = $files;
    }
    return $values;
};
