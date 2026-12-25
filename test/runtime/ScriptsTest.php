<?php
/** The browser sends the names of script modules in a short form. */

/** The browser's side: compressModuleHash() in ning-loader.js. */
function compress_modules(array $names): string {
    $root = array();
    foreach ($names as $name) { $node = &$root; foreach (explode('.', $name) as $part) { if (! isset($node[$part])) { $node[$part] = array(); } $node = &$node[$part]; } $node['__module__'] = true; unset($node); }
    $compress = function (array $node, bool $isInner) use (&$compress) {
        $isModule = isset($node['__module__']);
        unset($node['__module__']);
        $modules = array();
        foreach ($node as $name => $child) { $modules[] = $name . $compress($child, true); }
        if (count($modules) > ($isModule ? 0 : 1)) { return preg_replace('/(\)|}),/', '$1', ($isModule ? '{' : '(') . implode(',', $modules) . ($isModule ? '}' : ')')); }
        return $modules ? ($isInner ? '.' : '') . $modules[0] : '';
    };
    return $compress($root, false);
}

test('the short form of module names is read as the browser wrote it', function () {
    $lists = array(array('xg.shared.util'), array('xg.shared.util', 'xg.shared.PostLink'), array('xg.shared', 'xg.shared.util', 'xg.index.a.b', 'xg.index.a.c', 'xg.index.z', 'dojo.lfx'), array('a', 'b'), array('a.b.c', 'a.b.c.d', 'a.b.c.d.e', 'a.x'),
            array('xg.shared.messagecatalogs.en_US', 'xg.shared.messagecatalogs.de_DE', 'xg.shared.util', 'xg.index.embed.footer', 'xg.index.panel', 'xg.photo.index._shared'));
    foreach ($lists as $list) {
        $read = Collective_Scripts::parse(compress_modules($list), false);
        sort($read);
        sort($list);
        same($list, $read, compress_modules($list));
    }
});

test('a cut list does not claim modules that the browser may not have', function () {
    $all = array('xg.shared.util', 'xg.shared.utility', 'xg.index.panel', 'dojo.lfx.html');
    $text = compress_modules($all);
    for ($length = 1; $length < strlen($text); $length++) {
        same(array(), array_values(array_diff(Collective_Scripts::parse(substr($text, 0, $length), true), $all)), substr($text, 0, $length));
    }
});

test('modules come after the ones they need, and only once', function () {
    $code = Collective_Scripts::bundle(array('xg.index.admin.manage', 'xg.shared.util', 'xg.shared.messagecatalogs.en_US'));
    same(1, substr_count($code, 'findModule("xg.shared.util"'));
    ok(strpos($code, 'findModule("xg.shared.util"') < strpos($code, 'findModule("xg.index.admin.manage"'));
    same('', Collective_Scripts::bundle(array('xg.shared.util'), array('xg.shared.util')));
});

test('only script files of the program are sent', function () {
    foreach (array('xg.shared.nothing', 'dojo.lfx.html', 'xg', 'xg.shared', 'a..b', 'xg.../../../../etc/passwd') as $name) { same('', Collective_Scripts::bundle(array($name)), $name); }
});
