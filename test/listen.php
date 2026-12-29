<?php
/**
 * Goes through the whole network as somebody who listens to it. A visitor, a member, an administrator and an owner follow
 * every link, and each page is read the way a screen reader reads it: as lists of headings, regions, links, buttons and form
 * fields. Search engines read the same lists. Every entry needs a name that says what it is, and two entries that do
 * different things must not have the same name. Pages that fail are found as well. The visitor and the owner see an empty network
 * first, as it is on its first day.
 *
 *     php test/listen.php                          all pages
 *     php test/listen.php --as=ada                 all pages of one person: guest, ada, cora or olivia
 *     php test/listen.php --as=ada /photos         reads one page aloud, as lists
 *
 * Where PHP has only the parts that a network cannot do without, the pages are opened but not read. This shows that a missing
 * part switches off only what needs it:
 *
 *     php -n -d extension=mbstring -d extension=pdo -d extension=pdo_sqlite -d extension=ctype test/listen.php
 */
namespace Collective;

require __DIR__ . '/network.php';
require dirname(__DIR__) . '/collective/start.php';
require __DIR__ . '/makers.php';
require __DIR__ . '/world.php';
require __DIR__ . '/visit.php';

/** What somebody hears of a page who goes through its lists. */
final class Heard {
    public array $headings = [], $regions = [], $links = [], $buttons = [], $fields = [], $problems = [];
    private array $ids = [], $needed = [], $labels = [];
    private \DOMXPath $page;
    private string $address;

    /** Some parts are only there on wide or on narrow screens. */
    const ONLY = [['bottom', 'only-narrow'], ['side', 'top-search', 'in-bottom', 'only-wide']];
    /** Names that say nothing without the text around them. */
    const EMPTY_NAMES = ['here', 'click here', 'click', 'more', 'read more', 'link', 'button', 'details', 'open', 'show', 'go', 'ok', 'image', 'photo', 'picture', 'icon', '…', '×', 'x', '>', '<', '+', '-'];

    public function __construct(string $html, string $address, private bool $isNarrow = false) {
        $this->address = $address;
        $this->page = Xml::page($html);
        foreach ($this->page->query('//*[@id]') as $element) {
            $id = $element->getAttribute('id');
            if (isset($this->ids[$id])) { $this->problem("The ID “{$id}” is there twice"); }
            $this->ids[$id] = $element;
        }
        foreach ($this->page->query('//label[@for]') as $label) { $this->labels[$label->getAttribute('for')][] = $label; }
        $root = $this->page->query('/html')->item(0);
        if (! $root || $root->getAttribute('lang') === '') { $this->problem('The page does not say its language'); }
        $title = trim((string) $this->page->evaluate('string(//title)'));
        if ($title === '') { $this->problem('The page has no title'); }
        $body = $this->page->query('//body')->item(0);
        if ($body) { $this->walk($body, ['region' => '', 'part' => '', 'isInside' => false, 'isClosed' => false]); }
        $this->check($title);
        $this->asks();
    }

    private function problem(string $text): void { $this->problems[$text] = true; }

    /** Goes through everything in its order. */
    private function walk(\DOMElement $element, array $state): void {
        foreach (iterator_to_array($element->childNodes) as $child) { if ($child instanceof \DOMElement) { $this->hear($child, $state); } }
    }

    private function hear(\DOMElement $element, array $state): void {
        $tag = $element->tagName;
        $classes = preg_split('/\s+/', $element->getAttribute('class'), -1, PREG_SPLIT_NO_EMPTY);
        $role = $element->getAttribute('role');
        if (in_array($tag, ['script', 'style', 'template', 'svg', 'link', 'meta'], true) || $element->hasAttribute('hidden') || $element->getAttribute('data-only') === 'without-script') { return; }
        if (array_intersect($classes, self::ONLY[$this->isNarrow ? 1 : 0])) { return; }
        if ($element->getAttribute('aria-hidden') === 'true') {
            $inside = $this->page->query('descendant-or-self::*[self::a[@href] or self::button or self::select or self::textarea or self::input[not(@type="hidden")] or @tabindex][not(@tabindex="-1")]', $element);
            if ($inside->length) { $this->problem('Hidden from listeners, but the keyboard gets there: ' . $this->short($element)); }
            return;
        }
        foreach (['aria-labelledby', 'aria-describedby', 'aria-controls', 'aria-owns', 'list', 'form', 'popovertarget'] as $name) {
            foreach (preg_split('/\s+/', $element->getAttribute($name), -1, PREG_SPLIT_NO_EMPTY) as $id) { if (! isset($this->ids[$id])) { $this->problem("“{$name}” leads to an ID that does not exist: $id in " . $this->short($element)); } }
        }
        if ((int) $element->getAttribute('tabindex') > 0) { $this->problem('Changes the order of the keyboard: ' . $this->short($element)); }

        // Regions. A header or footer counts only for the whole page
        $isInside = $state['isInside'] || in_array($tag, ['article', 'section', 'main', 'aside', 'nav'], true);
        $region = $role === 'search' || $role === 'region' || $role === 'navigation' ? $role : (['nav' => 'navigation', 'main' => 'main', 'aside' => 'complementary'][$tag] ?? (! $state['isInside'] ? ['header' => 'banner', 'footer' => 'contentinfo'][$tag] ?? '' : ''));
        if (in_array($tag, ['section', 'form'], true) && $region === '' && ($element->hasAttribute('aria-label') || $element->hasAttribute('aria-labelledby'))) { $region = $tag === 'form' ? 'form' : 'region'; }
        if ($region !== '') { $this->regions[] = [$region, $this->nameOf($element, false), $state['isClosed']]; }
        $state['isInside'] = $isInside;
        if (in_array($tag, ['article', 'li', 'tr', 'dialog'], true)) { $state['part'] = $element->getNodePath(); }
        // How often somebody links to the same place in a text is up to them
        if (in_array('prose', $classes, true)) { $state['part'] = $element->getNodePath() . ' (text)'; }

        if (preg_match('/^h([1-6])$/', $tag, $level)) {
            $name = $this->nameOf($element);
            $this->headings[] = [(int) $level[1], $name, $state['isClosed']];
            if ($name === '') { $this->problem('A heading without words: ' . $this->short($element)); }
        }
        if ($tag === 'a' && $element->hasAttribute('href')) {
            $name = $this->nameOf($element);
            $href = $element->getAttribute('href');
            // The titles of the menus at the top are heard as such, and not as links: “File, menu”
            if (! $element->hasAttribute('data-menu')) { $this->links[] = [$name, $href, $state['part'], $state['isClosed'], $element->getAttribute('title')]; }
            if ($name === '') { $this->problem('A link without a name: ' . $this->short($element)); }
            if ($href !== '' && $href[0] === '#' && strlen($href) > 1 && ! isset($this->ids[rawurldecode(substr($href, 1))])) { $this->problem("A link leads to a place that is not on this page: $href"); }
        }
        $type = strtolower($element->getAttribute('type'));
        $isButton = $tag === 'button' || $tag === 'summary' || $role === 'button' || $tag === 'input' && in_array($type, ['submit', 'button', 'reset', 'image'], true);
        if ($isButton) {
            $name = $this->nameOf($element);
            // A menu is heard as a whole: in "File", nobody wonders what "Open" is. So its parts may have names like in every program
            $this->buttons[] = [$name, $this->does($element), $state['part'], $state['isClosed'], $tag === 'summary', in_array('way', $classes, true)];
            if ($name === '') { $this->problem('A button without a name: ' . $this->short($element)); }
        } elseif ($tag === 'select' || $tag === 'textarea' || $tag === 'input' && $type !== 'hidden') {
            $name = $this->nameOf($element);
            $this->fields[] = [$name, $type ?: $tag, $this->formOf($element) . ' ' . ($type === 'radio' || $type === 'checkbox' ? $element->getAttribute('name') . '=' . $element->getAttribute('value') : $element->getAttribute('name')), $this->group($element), $state['isClosed']];
            if ($name === '') { $this->problem('A form field without a label: ' . $this->short($element)); }
        }
        // An icon that is not in the file of icons leaves a hole: python3 build/icons.py
        if ($tag === 'use' && preg_match('~icons\.svg.*#(.+)$~', $element->getAttribute('href'), $icon) && ! in_array($icon[1], Icon::names(), true)) { $this->problem("The icon “{$icon[1]}” does not exist"); }
        if ($tag === 'img' && ! $element->hasAttribute('alt')) { $this->problem('A picture that says nothing about itself: ' . $this->short($element)); }
        if ($tag === 'img' && preg_match('/\.(jpe?g|png|gif|webp|avif|svg)$/i', $element->getAttribute('alt'))) { $this->problem('A picture that says only the name of its file: ' . $element->getAttribute('alt')); }
        if (in_array($tag, ['iframe', 'video', 'audio'], true) && $this->nameOf($element, false) === '') { $this->problem("No name: " . $this->short($element)); }
        if ($tag === 'fieldset' && $this->nameOf($element, false) === '') { $this->problem('A group of fields without a name: ' . $this->short($element)); }
        if ($tag === 'table' && ! $this->page->query('.//th', $element)->length) { $this->problem('A table without headings: ' . $this->short($element)); }
        if (in_array($tag, ['ul', 'ol'], true) && $role === '') {
            foreach ($element->childNodes as $child) { if ($child instanceof \DOMElement && ! in_array($child->tagName, ['li', 'script', 'template'], true)) { $this->problem('A list with something else than entries: ' . $this->short($child)); break; } }
        }
        // What is in a closed part is heard after opening it
        if ($tag === 'details' && ! $element->hasAttribute('open')) {
            foreach (iterator_to_array($element->childNodes) as $child) { if ($child instanceof \DOMElement) { $this->hear($child, ['isClosed' => $child->tagName !== 'summary' || $state['isClosed']] + $state); } }
            return;
        }
        if ($tag === 'dialog' && ! $element->hasAttribute('open') || $element->hasAttribute('popover') && ! in_array('side', $classes, true)) { $state['isClosed'] = true; }
        $this->walk($element, $state);
    }

    /** What a screen reader says to an element, by the rules for accessible names. */
    public function nameOf(\DOMElement $element, bool $takesText = true): string {
        if ($by = preg_split('/\s+/', $element->getAttribute('aria-labelledby'), -1, PREG_SPLIT_NO_EMPTY)) {
            return $this->clean(implode(' ', array_map(fn ($id) => isset($this->ids[$id]) ? $this->textOf($this->ids[$id]) : '', $by)));
        }
        if (trim($element->getAttribute('aria-label')) !== '') { return $this->clean($element->getAttribute('aria-label')); }
        $tag = $element->tagName;
        $child = static function (string $name) use ($element): ?\DOMElement { foreach ($element->childNodes as $one) { if ($one instanceof \DOMElement && $one->tagName === $name) { return $one; } } return null; };
        if ($tag === 'input' && in_array($element->getAttribute('type'), ['submit', 'button', 'reset'], true)) { return $this->clean($element->getAttribute('value')); }
        if ($tag === 'img' || $tag === 'input' && $element->getAttribute('type') === 'image') { return $this->clean($element->getAttribute('alt')); }
        if (in_array($tag, ['input', 'select', 'textarea'], true)) {
            $labels = $this->labels[$element->getAttribute('id')] ?? [];
            for ($above = $element->parentNode; $above instanceof \DOMElement; $above = $above->parentNode) { if ($above->tagName === 'label') { $labels[] = $above; } }
            return $this->clean(implode(' ', array_map(fn ($label) => $this->textOf($label, $element), $labels)) ?: $element->getAttribute('title'));
        }
        if ($of = ['fieldset' => 'legend', 'table' => 'caption', 'figure' => 'figcaption'][$tag] ?? null) { return ($inside = $child($of)) ? $this->clean($this->textOf($inside)) : ''; }
        return $this->clean($takesText ? ($this->textOf($element) ?: $element->getAttribute('title')) : $element->getAttribute('title'));
    }

    private function textOf(\DOMNode $node, ?\DOMElement $without = null): string {
        if ($node instanceof \DOMText) { return $node->data; }
        if (! $node instanceof \DOMElement || $without && $node->isSameNode($without)) { return ''; }
        if ($node->getAttribute('aria-hidden') === 'true' || $node->hasAttribute('hidden') || in_array($node->tagName, ['script', 'style', 'template', 'input', 'select', 'textarea'], true)) { return ''; }
        if ($node->getAttribute('aria-label') !== '') { return ' ' . $node->getAttribute('aria-label') . ' '; }
        if ($node->tagName === 'img') { return ' ' . $node->getAttribute('alt') . ' '; }
        $text = '';
        foreach ($node->childNodes as $child) { $text .= $this->textOf($child, $without); }
        return in_array($node->tagName, ['div', 'p', 'li', 'br', 'td', 'th', 'dt', 'dd', 'small', 'title', 'h1', 'h2', 'h3', 'h4'], true) ? " $text " : $text;
    }

    private function clean(string $text): string { return trim(preg_replace('/\s+/u', ' ', $text) ?? $text); }
    private function short(\DOMElement $element): string { return mb_strimwidth($this->clean($element->ownerDocument->saveHTML($element)), 0, 200, '…'); }

    /** What a button does: where its form goes, and what it sends. */
    private function does(\DOMElement $button): string {
        $form = $this->formElement($button);
        if ($button->tagName === 'summary') { return $button->getNodePath(); }
        if ($button->getAttribute('type') === 'button' || ! $form) { return implode(' ', array_map(static fn ($one) => "$one->name=$one->value", array_filter(iterator_to_array($button->attributes), static fn ($one) => ! in_array($one->name, ['class', 'aria-label'], true)))) . ($form ? ' in ' . $form->getNodePath() : ''); }
        $sends = [];
        foreach ($this->page->query('.//input[@type="hidden"]', $form) as $one) { if (! in_array($one->getAttribute('name'), ['go', '_form'], true)) { $sends[] = $one->getAttribute('name') . '=' . $one->getAttribute('value'); } }
        return ($button->getAttribute('formaction') ?: $form->getAttribute('action')) . ' ' . implode(' ', $sends) . ' ' . $button->getAttribute('name') . '=' . $button->getAttribute('value');
    }

    private function formElement(\DOMElement $element): ?\DOMElement {
        if ($id = $element->getAttribute('form')) { return $this->ids[$id] ?? null; }
        for ($above = $element->parentNode; $above instanceof \DOMElement; $above = $above->parentNode) { if ($above->tagName === 'form') { return $above; } }
        return null;
    }
    private function formOf(\DOMElement $element): string { return (string) $this->formElement($element)?->getNodePath(); }

    /** The names of the groups around a field, which are heard before its own. */
    private function group(\DOMElement $element): string {
        $names = [];
        for ($above = $element->parentNode; $above instanceof \DOMElement; $above = $above->parentNode) {
            if ($above->tagName === 'fieldset' || in_array($above->getAttribute('role'), ['group', 'radiogroup'], true)) { array_unshift($names, $this->nameOf($above, false)); }
            if (in_array($above->tagName, ['tr'], true)) { $names[] = $this->clean($this->textOf($above->getElementsByTagName('th')->item(0) ?? $above)); }
        }
        return implode(' › ', array_filter($names));
    }

    /** Looks at the lists as a whole. */
    private function check(string $title): void {
        $open = static fn (array $list, int $at) => array_values(array_filter($list, static fn ($one) => ! $one[$at]));
        // Headings: one for the page, no step left out, no two alike
        $headings = $open($this->headings, 2);
        $first = array_values(array_filter($headings, static fn ($one) => $one[0] === 1));
        if (count($first) !== 1) { $this->problem(count($first) . ' main headings instead of one' . ($first ? ': ' . implode(' | ', array_column($first, 1)) : '')); }
        $before = 0; $above = $seen = [];
        foreach ($headings as [$level, $name]) {
            if ($before && $level > $before + 1) { $this->problem("The heading “{$name}” (level $level) leaves out a step after level $before"); }
            $above = array_slice($above, 0, $level - 1);
            $at = implode(' › ', $above) . " › $name";
            if (isset($seen[$at])) { $this->problem("The heading “{$name}” is there twice"); }
            $seen[$at] = true;
            $above[$level - 1] = $name;
            $before = $level;
        }
        // Regions: exactly one main part, at most one top and one foot, and every other one has a name of its own
        $count = array_count_values(array_column($this->regions, 0));
        foreach (['main', 'banner', 'contentinfo'] as $one) { if (($count[$one] ?? 0) !== 1 && ($one === 'main' || isset($count[$one]))) { $this->problem(($count[$one] ?? 0) . " times “{$one}” instead of once"); } }
        $seen = [];
        foreach ($this->regions as [$role, $name]) {
            if (in_array($role, ['main', 'banner', 'contentinfo'], true)) { continue; }
            if ($name === '' && ($role !== 'search' || $count[$role] > 1) && ($role !== 'complementary' || $count[$role] > 1)) { $this->problem("A region ($role) without a name"); }
            if ($name !== '' && isset($seen["$role $name"])) { $this->problem("The region “{$name}” ($role) is there twice"); }
            $seen["$role $name"] = true;
        }
        // Links and buttons: the same name means the same thing
        foreach (['link' => $open($this->links, 3), 'button' => $open($this->buttons, 3)] as $what => $list) {
            $seen = []; $before = null;
            foreach ($list as $one) {
                [$name, $does, $part] = $one;
                // The value in a sentence says with its title what it is: “Photo, what one of them is called”
                $says = $what === 'link' ? trim((string) ($one[4] ?? '')) : '';
                $key = mb_strtolower($says === '' || $says === $name ? $name : "$name, $says");
                if ($name !== '' && in_array($key, self::EMPTY_NAMES, true) && empty($one[5])) { $this->problem("A $what is only called “{$name}”: $does"); }
                if ($name !== '' && isset($seen[$key]) && $seen[$key][0] !== $does) { $this->problem("“{$name}” is the name of two different {$what}s"); }
                elseif ($name !== '' && isset($seen[$key]) && $seen[$key][1] === $part && $part !== '' && ! str_ends_with($part, '(text)')) { $this->problem("The $what “{$name}” is there twice in one entry"); }
                if ($what === 'link' && $before && $before[1] === $does && $before[2] === $part && ! str_ends_with($part, '(text)')) { $this->problem("Two links next to each other lead to the same place: “{$before[0]}” and “{$name}”"); }
                $seen[$key] ??= [$does, $part];
                $before = $one;
            }
        }
        // Form fields: no two with the same name in the same group
        $seen = [];
        foreach ($open($this->fields, 4) as [$name, $type, $is, $group]) {
            $key = mb_strtolower("$group › $name") . ($type === 'radio' ? $is : '');
            if ($name !== '' && isset($seen[$key]) && $seen[$key] !== $is) { $this->problem("“{$name}” is the name of two different form fields" . ($group === '' ? '' : " in “{$group}”")); }
            $seen[$key] = $is;
        }
    }

    /** One question at a time: a page has one form that asks something, and that asks one thing. Looking for something is no question. */
    private function asks(): void {
        $forms = [];
        foreach ($this->page->query('//form[not(@role="search")]') as $form) {
            $asks = [];
            foreach ($this->page->query('.//input[not(@type="hidden" or @type="submit" or @type="button" or @type="search")][not(@hidden)] | .//select | .//textarea', $form) as $field) {
                $name = preg_replace(['/^upload_/', '/\[.*$/', '/_format$/'], '', $field->getAttribute('name'));
                if ($name !== '' && ! $this->page->query('ancestor-or-self::*[@hidden or @aria-hidden="true"]', $field)->length) { $asks[$name] = true; }
            }
            if (isset($asks['words'])) { unset($asks['files']); } // files belong to what is written
            if ($asks) { $forms[] = $form->getAttribute('action') . ': ' . implode(', ', array_keys($asks)); if (count($asks) > 1) { $this->problem('Asks several things at once: ' . end($forms)); } }
        }
        if (count($forms) > 1) { $this->problem('Several forms on one page: ' . implode(' | ', $forms)); }
    }

    /** Reads the lists aloud. */
    public function aloud(): string {
        $text = '';
        foreach (['Headings' => array_map(static fn ($one) => str_repeat('  ', $one[0]) . "$one[0] $one[1]", $this->headings), 'Regions' => array_map(static fn ($one) => "  $one[1] ($one[0])", $this->regions), 'Links' => array_map(static fn ($one) => ($one[3] ? '  + ' : '  ') . "$one[0]  →  $one[1]", $this->links),
            'Buttons' => array_map(static fn ($one) => ($one[3] ? '  + ' : '  ') . $one[0] . ($one[4] ? ' (opens)' : ''), $this->buttons), 'Fields' => array_map(static fn ($one) => ($one[4] ? '  + ' : '  ') . ($one[3] === '' ? '' : "$one[3] › ") . "$one[0] ($one[1])", $this->fields)] as $title => $list) { if ($list) { $text .= "$title (" . count($list) . ")\n" . implode("\n", $list) . "\n\n"; } }
        return $text . ($this->problems ? 'Problems (' . count($this->problems) . ")\n  " . implode("\n  ", array_keys($this->problems)) . "\n" : "No problems\n");
    }
}

$options = getopt('', ['as:', 'most:', 'narrow', 'all'], $at);
$addresses = array_slice($argv, $at);
$begun = microtime(true);
fresh_network();
Network::found(['name' => 'Garden Friends', 'owner' => 'Olivia', 'email' => 'olivia@example.com', 'password' => 'a long password']);
set_error_handler(static function (int $level, string $text, string $file, int $line): bool { if (! (error_reporting() & $level)) { return false; } throw new \ErrorException($text, 0, $level, $file, $line); });
$who = static fn (string $name): Person => $name === 'guest' ? Person::guest() : Person::of($name);
$fill = static function (): void { world(); Setting::set('joining', 'everyone'); };

if ($addresses) {
    $fill();
    foreach ($addresses as $address) {
        [$status, $text, $goes] = visit($address, $who($options['as'] ?? 'guest'));
        echo "$address: $status" . ($goes === '' ? '' : " → $goes") . "\n\n", $goes === '' && is_page($text) ? (new Heard($text, $address, isset($options['narrow'])))->aloud() : mb_substr($text, 0, 500), "\n";
    }
    exit;
}

$pages = $failures = 0;
$found = [];
$names = isset($options['as']) ? [$options['as']] : ['guest', 'ada', 'cora', 'olivia'];
// First a network as it is on its first day, with nobody but its owner and nothing in it, and then one with something of everything
foreach ([...array_map(static fn ($name) => [$name, true], array_intersect($names, ['guest', 'olivia'])), ...array_map(static fn ($name) => [$name, false], $names)] as [$name, $isEmpty]) {
    if (! $isEmpty && $fill) { $fill(); $fill = null; }
    $person = $who($name);
    $open = ['/' => '', '/sitemap' => '', '/404' => ''];
    foreach (Kind::used() as $word => $kind) { $open["/do/publish?kind=$word"] = ''; } // the forms behind the buttons that menus have
    foreach (Pages::all() as $word => $page) { if (! $page->inner && ! $page->isData && ! $page->at && $word !== 'any') { $open['/' . strtr($word, '_', '/')] = ''; } }
    $kinds = $paths = [];
    while ($open && $pages < (int) ($options['most'] ?? 5000)) {
        $address = (string) array_key_first($open);
        $from = array_shift($open);
        $kind = kind_of_address($address);
        if (($kinds[$kind] = ($kinds[$kind] ?? 0) + 1) > 2 || preg_match('~^/(files|collective|xn)/|/do/sign_out|/feed|/embed|\.\w+$~', $address)) { continue; }
        // The rules have a page for each role, kind and action: they all sound alike
        $path = strtok($kind, '?');
        if (($paths[$path] = ($paths[$path] ?? 0) + 1) > (str_contains($path, 'rules') ? 8 : 120)) { continue; }
        $pages++;
        try { [$status, $text, $goes] = visit($address, $person); }
        catch (\Throwable $e) { $found["The page fails: {$e->getMessage()} in " . basename(dirname($e->getFile())) . '/' . basename($e->getFile()) . ":{$e->getLine()}"][] = "$name $address (from $from)"; continue; }
        if ($status >= 500 || $status === 404 && $address !== '/404' && $from !== '') { $found["A link leads to nothing ($status)"][] = "$name $address (from $from)"; }
        if ($goes !== '') { if ($goes[0] === '/') { $open += [strstr("$goes#", '#', true) => $address]; } continue; }
        if (! is_page($text)) { continue; }
        foreach (ways($text) as $way) { if (! isset($open[$way])) { $open[$way] = $address; } }
        if (! class_exists('DOMDocument')) { continue; }
        foreach ([false, true] as $isNarrow) { foreach (array_keys((new Heard($text, $address, $isNarrow))->problems) as $problem) { $found[$problem][] = "$name $address" . ($isEmpty ? ' on the first day' : ''); } }
    }
}
foreach ($found as $problem => &$where) { $where = array_values(array_unique($where)); }
unset($where);
uasort($found, static fn ($a, $b) => count($b) <=> count($a));
foreach (isset($options['all']) ? $found : array_slice($found, 0, 60, true) as $problem => $where) { echo $problem, "\n    ", count($where), 'x: ', implode(', ', array_slice($where, 0, 3)), "\n"; }
echo "$pages pages, ", count($found), ' problems in ', round(microtime(true) - $begun, 1), " s\n";
exit($found ? 1 : 0);
