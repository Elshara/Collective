<?php
namespace Collective;
return ['title' => 'Placeholder', 'icon' => 'brackets', 'group' => 'insert', 'order' => 20, 'about' => 'Is replaced when somebody reads it: with the name of the reader, the date and so on', 'words' => 'merge field variable name date personal',
    'puts' => static fn (): array => array_combine(array_map(static fn ($name) => '{{' . $name . '}}', array_keys($all = Placeholders::all())), array_map(static fn ($one) => $one->title, $all))];
