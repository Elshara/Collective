<?php
namespace Collective;

/** A thing in another form, at its address with an ending: /events/34-picnic.ics, /articles/32-roses.md, /@ada.vcf, /photos/25.json. */
return ['title' => 'Copy', 'inner' => true, 'isData' => true, 'keep' => 60, 'show' => static function (Page $page): ?string {
    $page->isIndexed = false;
    $thing = $page->thing;
    $format = Format::of($page->rest[0], 'thing');
    $locked = $thing->word()->can('closed') ? $thing->word()->closed($thing, Person::current()) : null;
    if ($locked) { throw new Problem((string) $locked, '', 403); }
    $address = strtok($thing->url(), '#') . ".$format->ending";
    if ($page->path !== rawurldecode($address) && ! $thing->parent) { return $page->go($address, 301); }
    $page->type = (string) $format->type;
    $page->headers = ['Link' => '<' . $thing->url(true) . '>; rel="canonical"'];
    if ($format->isFile) { $page->headers['Content-Disposition'] = 'attachment; filename="' . (Text::slug($thing->headline()) ?: $thing->kind) . ".$format->ending\""; }
    return Format::write($format, [$thing], ['single' => true, 'title' => $thing->headline(), 'language' => $thing->language ?: Text::language(), 'network' => (string) Setting::get('name'), 'address' => $thing->url(true)]);
}];
