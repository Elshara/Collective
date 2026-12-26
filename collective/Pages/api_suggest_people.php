<?php
namespace Collective;

/** People whose name begins like this: for mentions, for fields for people. */
return ['title' => 'Suggestions: people', 'inner' => false, 'isData' => true, 'who' => ['member'], 'show' => static fn (Page $page): array => array_map(static fn ($one) => Suggest::row($one), array_values(Suggest::find((string) ($page->query['words'] ?? ''), ['person'], 8)))];
