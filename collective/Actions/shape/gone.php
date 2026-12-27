<?php
namespace Collective;

/**
 * Says where somebody is led whose format is not there any more, because it has been taken back.
 *
 *     $gone = Reader::find('Actions/shape', 'gone');
 *     [$gone(['kind' => 'photo']), $gone(['kind' => 'smell']), $gone([])]  →  [null, '/customize', null]
 */
return function (array $given): ?string {
    return ($given['kind'] ?? '') === '' || is_string($given['kind']) && Kinds::exists($given['kind']) ? null : '/customize';
};
