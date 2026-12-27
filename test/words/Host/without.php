<?php
/* What happens on a host where a part of PHP is missing: only what needs it is gone, and somebody is told how to add it.

require_once NF_APP_BASE . '/test/visit.php';
Host::$without = ['openssl'];
[$status, $text] = visit('/settings/notices', ada());
[$status, str_contains($text, 'id="devices"'), str_contains($text, '/do/choose?')]  →  [200, false, true]
Checkups::get('encryption')->do(Checkups::get('encryption'))[0]  →  'warn'
Host::$without = [];
[$status, $text] = visit('/settings/notices', ada());
[$status, str_contains($text, 'id="devices"')]  →  [200, true]

Files that cannot be read lead to a sentence that people understand, and not to an error:

Host::$without = ['xmlreader'];
$import = Idea::make('import', [], ada())->save();
$feed = file_called('<?xml version="1.0"?><rss version="2.0"><channel><title>A</title><item><title>B</title><link>https://a.example/b</link><description>C</description></item></channel></rss>', 'feed.xml');
$said = ''; try { $import->bring([[$feed->path, 'feed.xml']])->look(); } catch (Problem $problem) { $said = $problem->getMessage(); }
[str_contains($said, 'a part of PHP is missing'), str_contains($said, 'xml')]  →  [true, true]
Host::$without = [];
*/
