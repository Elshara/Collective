<?php
namespace Collective;

/** Tells robots what they may read. What the owner has chosen under "Connections" decides about those that train AI. */
return ['title' => 'Rules for robots', 'at' => 'robots.txt', 'isData' => true, 'open' => true, 'starts' => false, 'keep' => 3600, 'show' => static function (Page $page): string {
    if (Setting::get('privacy') === 'members') { return "# This network is only for its members\nUser-agent: *\nDisallow: /\n"; }
    $word = Settings::get('crawlers');
    $allows = (string) Setting::get('crawlers');
    $lines = ['User-agent: *', 'Content-Signal: search=yes, ai-input=' . ($allows === 'none' ? 'no' : 'yes') . ', ai-train=' . ($allows === 'all' ? 'yes' : 'no')];
    // Forms, private pages, and lists in every possible order: nothing that somebody looks for
    foreach (['/do/', '/do?', '/api/', '/api$', '/part/', '/manage$', '/manage/', '/settings$', '/settings/', '/messages$', '/messages/', '/notices$', '/me$', '/me?', '/search?', '/history?', '/reactions?', '/*?*sort=', '/*?*where', '/*?*display=', '/*?*group=', '/*?*words='] as $path) { $lines[] = "Disallow: $path"; }
    $refused = [...($allows === 'all' ? [] : (array) $word->training), ...($allows === 'none' ? (array) $word->reading : [])];
    if ($refused) { $lines[] = ''; foreach ($refused as $name) { $lines[] = "User-agent: $name"; } $lines[] = 'Disallow: /'; }
    return implode("\n", $lines) . "\n\nSitemap: " . Request::origin() . "/sitemap.xml\n";
}];
