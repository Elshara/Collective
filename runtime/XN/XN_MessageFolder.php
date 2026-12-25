<?php
/** A folder in the mailbox of the current user. */
class XN_MessageFolder {

    const FOLDERS = array('inbox' => 'Inbox', 'alerts' => 'Alerts', 'sent' => 'Sent', 'saved' => 'Saved', 'archive' => 'Saved');

    private $name;

    public static function get($name) {
        $folder = new XN_MessageFolder();
        $folder->name = self::_check($name);
        return $folder;
    }

    /** @internal  Returns the name as it is stored. */
    public static function _check($name): string {
        $folder = self::FOLDERS[strtolower((string) $name)] ?? null;
        if (! $folder) { throw new XN_Exception("Invalid folder: $name"); }
        return $folder;
    }

    public function __get($name) {
        if ($name === 'name') { return $this->name; }
        if ($name !== 'unreadCount') { return null; }
        return (int) Collective_Db::value('SELECT COUNT(*) FROM {message_copy} WHERE owner = ? AND folder = ? AND is_read = 0', array((string) XN_Profile::current()->screenName, $this->name));
    }

    /** Moves messages of the current user into this folder. */
    public function move($ids) {
        foreach ((array) $ids as $id) {
            Collective_Db::update('message_copy', array('folder' => $this->name), array('id' => (int) $id, 'owner' => (string) XN_Profile::current()->screenName));
        }
        return true;
    }
}
