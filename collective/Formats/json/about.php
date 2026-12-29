<?php
namespace Collective;

/** Everything about each idea, exactly as it is. Another network of this kind takes it over without losing anything. */
return ['title' => 'Everything (JSON)', 'about' => 'Complete, for programs and for moving to another network of this kind', 'icon' => 'braces', 'isWhole' => true, 'ending' => 'json', 'type' => 'application/json; charset=utf-8', 'for' => ['idea', 'export', 'import'], 'rank' => 8, 'order' => 20, 'takes' => 'Everything from another network of this kind',
    'begin' => static fn (array $about): string => empty($about['single']) ? '{"format":"collective","version":1,"network":' . Format::json(['name' => $about['network'] ?? Setting::get('name'), 'url' => Request::origin()]) . (empty($about['by']) ? '' : ',"by":' . Format::json(['id' => $about['by']->id, 'name' => $about['by']->name, 'title' => $about['by']->title]))
        . (empty($about['settings']) ? '' : ',"settings":' . str_replace('"/files/', '"' . Request::origin() . '/files/', Format::json($about['settings']))) . ',"made":"' . Time::iso(time()) . "\",\"ideas\":[\n" : '',
    'item' => static fn (Idea $idea, array $about): string => (($about['n'] ?? 0) ? ",\n" : '') . Format::json(empty($about['isCopy']) ? $idea->record() : Export::whole($idea, ! empty($about['mails']))),
    'end' => static fn (array $about): string => empty($about['single']) ? "\n]}\n" : "\n"];
