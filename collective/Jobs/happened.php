<?php
namespace Collective;

return ['title' => 'What follows from something that has happened', 'do' => static function (array $data): void {
    foreach (Listeners::all() as $listener) {
        if ($listener->can('do') && $listener->hears((string) $data['action'])) { $listener->do($data); }
    }
}];
