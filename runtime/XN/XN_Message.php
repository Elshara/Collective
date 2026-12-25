<?php
/**
 * A message between members, as it appears in the mailbox of the current user.
 */
class XN_Message {

    /** Identifies the copy of the message that is in the mailbox. */
    private $id = null;
    private $sender;
    private $recipients = array();
    private $subject = '';
    private $body = '';
    private $type = 'message';
    private $folder = 'Inbox';
    private $created = null;
    private $isRead = false;
    private $isReplied = false;
    private $inReplyTo = 0;

    private function __construct() { }

    /**
     * Starts a message from the current user.
     *
     * @param array $values  recipients (screen names and e-mail addresses), subject, body, destinationFolder, and optionally inReplyTo (ID of a message in the sender's mailbox)
     */
    public static function create($values) {
        $message = new XN_Message();
        $message->sender = XN_Profile::current()->screenName;
        $message->recipients = array_values(array_map('strval', (array) ($values['recipients'] ?? array())));
        $message->subject = Collective_Text::clean((string) ($values['subject'] ?? ''));
        $message->body = Collective_Text::clean((string) ($values['body'] ?? ''));
        $message->folder = $values['destinationFolder'] ?? 'Inbox';
        $message->inReplyTo = (int) ($values['inReplyTo'] ?? 0);
        return $message;
    }

    /** Returns a message from the mailbox of the current user, or an array of errors. */
    public static function load($id) {
        $row = Collective_Db::row(self::SELECT . ' WHERE c.id = ? AND c.owner = ?', array((int) $id, (string) XN_Profile::current()->screenName));
        return $row ? self::fromRow($row) : array('message:1' => 'No such message', 'xn:status' => 404);
    }

    const SELECT = 'SELECT c.id, c.folder, c.is_read, c.is_replied, c.created, m.sender, m.recipients, m.subject, m.body, m.type FROM {message_copy} c JOIN {message} m ON m.id = c.message_id';

    /**
     * Sends a new message, or stores whether an existing one has been read.
     *
     * @return true|array  true, or an array of errors
     */
    public function save() {
        $viewer = XN_Profile::current()->screenName;
        if (! $viewer) { return array('message:2' => 'Not signed in', 'xn:status' => 401); }
        if ($this->id) {
            Collective_Db::update('message_copy', array('is_read' => (int) $this->isRead), array('id' => (int) $this->id, 'owner' => $viewer));
            return true;
        }
        if (! $this->recipients) { return array('message:3' => 'No recipients', 'xn:status' => 400); }
        $names = array_keys(self::accounts($this->recipients));
        // The sender is not told that a recipient has blocked them
        $blocking = $names ? Collective_Db::column('SELECT owner FROM {contact} WHERE contact = ? AND relationship = ? AND owner IN (' . Collective_Db::marks($names) . ')', array_merge(array($viewer, XN_Profile::BLOCK), $names)) : array();
        $folder = XN_MessageFolder::_check($this->folder);
        $now = time();
        Collective_Db::transaction(function () use ($viewer, $names, $blocking, $folder, $now) {
            $id = Collective_Db::insert('message', array('sender' => $viewer, 'recipients' => json_encode($this->recipients, JSON_UNESCAPED_UNICODE), 'type' => $this->type,
                    'subject' => $this->subject, 'body' => $this->body, 'in_reply_to' => $this->inReplyTo, 'created' => $now));
            foreach (array_diff($names, $blocking) as $name) {
                Collective_Db::insert('message_copy', array('message_id' => (int) $id, 'owner' => $name, 'folder' => $folder, 'is_read' => 0, 'created' => $now));
            }
            if ($folder !== 'Alerts') { $this->id = Collective_Db::insert('message_copy', array('message_id' => (int) $id, 'owner' => $viewer, 'folder' => 'Sent', 'is_read' => 1, 'created' => $now)); }
            if ($this->inReplyTo) { Collective_Db::update('message_copy', array('is_replied' => 1), array('id' => $this->inReplyTo, 'owner' => $viewer)); }
        });
        $this->created = $now;
        return true;
    }

    /** Returns the members among the recipients, keyed by screen name. */
    private static function accounts(array $recipients): array {
        $accounts = array();
        foreach (XN_Profile::load($recipients) as $profile) { $accounts[$profile->screenName] = $profile; }
        return $accounts;
    }

    /** Removes messages from the mailbox of the current user. */
    public static function delete($ids) {
        $viewer = (string) XN_Profile::current()->screenName;
        $ids = array_map(static fn ($id) => (int) ($id instanceof XN_Message ? $id->id : $id), array_values((array) $ids));
        if (! $ids) { return true; }
        $marks = Collective_Db::marks($ids);
        $messages = Collective_Db::column("SELECT message_id FROM {message_copy} WHERE owner = ? AND id IN ($marks)", array_merge(array($viewer), $ids));
        Collective_Db::exec("DELETE FROM {message_copy} WHERE owner = ? AND id IN ($marks)", array_merge(array($viewer), $ids));
        // The text goes once nobody has a copy left
        if ($messages) { Collective_Db::exec('DELETE FROM {message} WHERE id IN (' . Collective_Db::marks($messages) . ') AND NOT EXISTS (SELECT 1 FROM {message_copy} c WHERE c.message_id = {message}.id)', array_map('intval', $messages)); }
        return true;
    }

    public function __get($name) {
        switch ($name) {
            case 'id': return $this->id === null ? null : (string) $this->id;
            case 'sender': case 'recipients': case 'subject': case 'body': case 'type': case 'folder': return $this->$name;
            case 'read': return $this->isRead;
            case 'hasReplies': return $this->isReplied;
            case 'createdDate': return $this->created === null ? null : XN_Attribute::formatDate($this->created);
            case 'bodyExcerpt': return Collective_Text::excerpt(preg_replace('/^\s*>.*$/m', '', $this->body), 200);
        }
        throw new XN_IllegalArgumentException("Messages have no property $name");
    }

    public function __isset($name) {
        return in_array($name, array('sender', 'recipients', 'subject', 'body', 'type', 'folder', 'read', 'hasReplies', 'bodyExcerpt'), true) || ($name === 'id' && $this->id !== null) || ($name === 'createdDate' && $this->created !== null);
    }

    public function __set($name, $value) {
        if ($name === 'read') { $this->isRead = (bool) $value; return; }
        if ($this->id === null && in_array($name, array('subject', 'body', 'type'), true)) { $this->$name = Collective_Text::clean((string) $value); return; }
        throw new XN_IllegalArgumentException("Cannot set $name");
    }

    /** @internal  Used by XN_Query. Returns array(messages, total count), newest first. */
    public static function _find(array $conditions, int $limit, int $begin): array {
        $folder = XN_MessageFolder::_check($conditions['folder'][1] ?? 'Inbox');
        $parameters = array((string) XN_Profile::current()->screenName, $folder);
        $rows = Collective_Db::all(self::SELECT . " WHERE c.owner = ? AND c.folder = ? ORDER BY c.created DESC, c.id DESC LIMIT $limit OFFSET $begin", $parameters);
        $total = (int) Collective_Db::value('SELECT COUNT(*) FROM {message_copy} c WHERE c.owner = ? AND c.folder = ?', $parameters);
        return array(array_map(array(self::class, 'fromRow'), $rows), $total);
    }

    private static function fromRow(array $row): XN_Message {
        $message = new XN_Message();
        $message->id = $row['id'];
        $message->sender = $row['sender'];
        $message->recipients = json_decode($row['recipients'], true) ?: array();
        $message->subject = (string) $row['subject'];
        $message->body = (string) $row['body'];
        $message->type = $row['type'];
        $message->folder = $row['folder'];
        $message->created = (int) $row['created'];
        $message->isRead = (bool) $row['is_read'];
        $message->isReplied = (bool) $row['is_replied'];
        return $message;
    }
}
