<?php
namespace Collective;

return ['title' => 'Sends a notice to the phone and by e-mail', 'do' => static function (array $data): void {
    $row = Db::row('SELECT * FROM {notice} WHERE id = ?', [(int) $data['notice']]);
    if ($row && ! (int) $row['sent']) { Notice::deliver($row); }
}];
