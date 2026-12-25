<?php
/** Contacts read from an address book. */
class XN_ContactImportResult {

    const IN_PROGRESS = 'in-progress';
    const COMPLETE = 'complete';

    public $status = self::COMPLETE;
    public $size = 0;
    public $importedContacts = array();

    public static function load($id) {
        return array('contact-import:1' => 'No such import (perhaps it expired)', 'xn:status' => 404);
    }
}
