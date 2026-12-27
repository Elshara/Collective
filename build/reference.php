<?php
/**
 * Returns the reference: every function of the program with one sentence that says what it does, and every word with its name.
 * Both stand in the files themselves, so this list can never say anything else than the program. See docs.php.
 */
namespace Collective;

return static function (): string {
    $root = NF_APP_BASE . '/collective';
    $sentence = static function (string $code): string {
        if (! preg_match('~/\*\*(.*?)\*/~s', $code, $match)) { return ''; }
        $text = trim(preg_replace('/\s+/', ' ', preg_replace('/^\s*\* ?/m', '', preg_split('/\n\s*\*\s*\n/', $match[1])[0])));
        return preg_match('/^.*?[.?!:](?= [A-Z"$]|$)/', $text, $first) ? rtrim($first[0], ':') : $text;
    };
    // PHP names the parts of a type in another order from version to version
    $type = static function (?\ReflectionType $type): string {
        $parts = explode('|', preg_replace('/\bCollective\\\\/', '', (string) $type));
        usort($parts, static fn ($a, $b) => [$a === 'null', $a] <=> [$b === 'null', $b]);
        return implode('|', $parts);
    };
    $shown = static function (\ReflectionParameter $one) use ($type): string {
        $is = $one->getType() ? $type($one->getType()) . ' ' : '';
        $value = ! $one->isDefaultValueAvailable() ? '' : ' = ' . ($one->isDefaultValueConstant() ? preg_replace('/^(self|Collective)(::|\\\\)|^Collective\\\\/', '', (string) $one->getDefaultValueConstantName()) : str_replace(['array (', "\n", ')', 'NULL', 'false', 'true'], ['[', '', ']', 'null', 'false', 'true'], var_export($one->getDefaultValue(), true)));
        return $is . ($one->isPassedByReference() ? '&' : '') . ($one->isVariadic() ? '...' : '') . '$' . $one->getName() . $value;
    };
    $functions = $words = [];
    foreach (glob("$root/*", GLOB_ONLYDIR) as $path) {
        $folder = basename($path);
        if (in_array($folder, ['Look', 'Scripts', 'Languages'], true)) { continue; }
        $class = is_file("$path.php") ? $sentence(file_get_contents("$path.php")) : '';
        $lines = [];
        if (is_subclass_of("Collective\\$folder", Words::class)) {
            foreach (("Collective\\$folder")::all() as $word) { $lines[] = "`$word->name`" . ($word->title ? ' ' . str_replace('|', '/', (string) $word->title) : ''); }
            $words[] = "### $folder\n\n" . ($class ? "$class\n\n" : '') . wordwrap(implode(' · ', $lines), 118) . "\n";
            continue;
        }
        foreach (glob("$path/*.php") as $file) {
            $function = (static fn () => require func_get_arg(0))($file);
            if (! $function instanceof \Closure) { continue; }
            $about = new \ReflectionFunction($function);
            $gives = $about->getReturnType() ? ': ' . $type($about->getReturnType()) : '';
            $lines[] = '* `' . basename($file, '.php') . '(' . implode(', ', array_map($shown, $about->getParameters())) . ")$gives` " . $sentence(file_get_contents($file));
        }
        if ($lines) { $functions[] = "### $folder\n\n" . ($class ? "$class\n\n" : '') . implode("\n", $lines) . "\n"; }
    }
    return "## Functions\n\n" . implode("\n", $functions) . "\n## Words\n\n" . implode("\n", $words);
};
