<?php
/** An e-book must begin with a file that says what it is, uncompressed. */
return function (\Collective\Export $export, array $about): void {
    $export->put('mimetype', 'application/epub+zip', true);
    $export->put('META-INF/container.xml', '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container"><rootfiles><rootfile full-path="book.opf" media-type="application/oebps-package+xml"/></rootfiles></container>');
};
