<?php
namespace Collective;

/**
 * Returns whether these are contacts of an address book.
 *
 *     Formats::get('vcf')->knows(file_called("BEGIN:VCARD\nFN:Ada\nEND:VCARD\n", 'x.vcf'))  →  true
 */
return function (Archive $files): bool {
    if (count($files->names()) !== 1) { return $files->has('/\.vcf$/i') && ! $files->has('/\.(json|html|xml|js)$/i'); }
    foreach ($files->parts($files->names()[0]) as $part) { return str_contains(substr($part, 0, 200), 'BEGIN:VCARD'); }
    return false;
};
