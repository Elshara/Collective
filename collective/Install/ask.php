<?php
namespace Collective;

/**
 * Asks one question in a terminal until the answer can be used. What is typed for a password does not appear.
 *
 *     $in = fopen('php://memory', 'r+'); fwrite($in, "ada\nada@example.com\n\n2\n"); rewind($in); $out = fopen('php://memory', 'r+');
 *     Install::ask(new Field('email', ['type' => 'email', 'title' => 'E-mail', 'required' => true]), [], $in, $out)  →  'ada@example.com'
 *     Install::ask(new Field('size', ['type' => 'choice', 'title' => 'Size', 'options' => ['s' => 'Small', 'l' => 'Large'], 'default' => 's']), [], $in, $out)  →  's'
 *     Install::ask(new Field('size', ['type' => 'choice', 'title' => 'Size', 'options' => ['s' => 'Small', 'l' => 'Large']]), [], $in, $out)  →  'l'
 *     rewind($out);
 *     str_contains(stream_get_contents($out), 'Please enter an e-mail address')  →  true
 */
return function (Field $field, array $values, $in, $out): mixed {
    $isYes = $field->type()->is('yes');
    // Long lists, such as those of languages and time zones, would fill the screen
    $all = $isYes || ! $field->type()->can('options') ? [] : $field->options();
    $options = count($all) > 20 ? [] : $all;
    $default = $field->default;
    fwrite($out, "\n" . t((string) $field->title) . "\n" . ($field->help ? t((string) $field->help) . "\n" : ''));
    foreach (array_values($options) as $n => $title) { fwrite($out, '  ' . ($n + 1) . '. ' . $title . "\n"); }
    if ($isYes) { fwrite($out, t('Yes or no? Enter means {answer}.', ['answer' => $default ? t('yes') : t('no')]) . "\n"); }
    elseif ($default !== null && $default !== '') { fwrite($out, t('Enter means: {answer}', ['answer' => $all[$default] ?? $default]) . "\n"); }
    while (true) {
        fwrite($out, '> ');
        $isSecret = $field->type()->is('password') && stream_isatty($in) && function_exists('shell_exec') && DIRECTORY_SEPARATOR === '/';
        if ($isSecret) { fwrite($out, t('(What you type is not shown.)') . ' '); shell_exec('stty -echo 2>/dev/null'); }
        $line = fgets($in);
        if ($isSecret) { shell_exec('stty echo 2>/dev/null'); fwrite($out, "\n"); }
        if ($line === false) { return $default; }
        $typed = rtrim($line, "\r\n");
        if ($typed === '' && ($default !== null || ! $field->required)) { return $default; }
        if ($isYes) { return in_array(mb_strtolower($typed), ['y', 'yes', '1', mb_strtolower(t('yes'))], true); }
        if ($options && ctype_digit($typed) && isset(array_keys($options)[(int) $typed - 1])) { $typed = (string) array_keys($options)[(int) $typed - 1]; }
        try {
            $value = $field->read($typed);
            if ($field->required && ($value === null || $value === '')) { throw new Problem(t('This is needed.')); }
            if ($field->name === 'password') { Account::check((string) $value, (string) ($values['email'] ?? '')); }
            return $value;
        } catch (Problem $problem) { fwrite($out, $problem->getMessage() . "\n"); }
    }
};
