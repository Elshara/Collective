<?php
namespace Collective;

/** An idea in another form, at its address with an ending: /events/34-picnic.ics, /articles/32-roses.md, /@ada.vcf, /photos/25.json. */
return ['title' => 'Copy', 'inner' => true, 'isData' => true, 'keep' => 60, 'show' => static function (Page $page): ?string {
    $page->isIndexed = false;
    $idea = $page->idea;
    $format = Format::of($page->rest[0], 'idea');
    $locked = $idea->word()->can('closed') ? $idea->word()->closed($idea, Person::current()) : null;
    if ($locked) { throw new Problem((string) $locked, '', 403); }
    $address = strtok($idea->url(), '#') . ".$format->ending";
    if ($page->path !== rawurldecode($address) && ! $idea->parent) { return $page->go($address, 301); }
    $page->type = (string) $format->type;
    $page->headers = ['Link' => '<' . $idea->url(true) . '>; rel="canonical"'];
    if ($format->isFile) { $page->headers['Content-Disposition'] = 'attachment; filename="' . (Text::slug($idea->headline()) ?: $idea->kind) . ".$format->ending\""; }
    return Format::write($format, [$idea], ['single' => true, 'title' => $idea->headline(), 'language' => $idea->language ?: Text::language(), 'network' => (string) Setting::get('name'), 'address' => $idea->url(true)]);
}];
