<?php
/**
 * How a member is related to another one. Found with XN_Query::create('Contact').
 */
class XN_Contact {

    public $owner;
    /** Screen name of the other member */
    public $contact;
    public $screenName;
    /** One of the constants of XN_Profile */
    public $relationship;
    public $createdDate;
    public $updatedDate;
    public $messages = null;

    private function __construct(string $owner, string $contact, ?array $row) {
        $this->owner = $owner;
        $this->contact = $this->screenName = $contact;
        $this->relationship = $row['relationship'] ?? XN_Profile::NOT_FRIEND;
        if ($row) {
            $this->createdDate = XN_Attribute::formatDate($row['created']);
            $this->updatedDate = XN_Attribute::formatDate($row['updated']);
        }
    }

    public function __get($name) {
        throw new XN_IllegalArgumentException("Contacts have no property $name");
    }

    /** @internal  Used by XN_Query. Returns array(contacts, total count). */
    public static function _find(array $conditions, array $orders, int $limit, int $begin): array {
        $owners = array_values((array) ($conditions['owner'][1] ?? XN_Profile::current()->screenName));
        if (! $owners || $owners === array('')) { return array(array(), 0); }
        if (isset($conditions['contact'])) {
            // One result per person asked for, also for those who are not related at all
            $names = array_values(array_unique(array_map('strval', array_filter((array) $conditions['contact'][1]))));
            if (! $names) { return array(array(), 0); }
            $rows = array();
            foreach (Collective_Db::all('SELECT * FROM {contact} WHERE owner = ? AND contact IN (' . Collective_Db::marks($names) . ')', array_merge(array($owners[0]), $names)) as $row) { $rows[mb_strtolower($row['contact'])] = $row; }
            $contacts = array();
            foreach ($names as $name) {
                $contact = new XN_Contact($owners[0], $name, $rows[mb_strtolower($name)] ?? null);
                if (! isset($conditions['relationship']) || in_array($contact->relationship, (array) $conditions['relationship'][1], true)) { $contacts[] = $contact; }
            }
            return array(array_slice($contacts, $begin, $limit), count($contacts));
        }
        $where = 'c.owner IN (' . Collective_Db::marks($owners) . ')';
        $parameters = $owners;
        if (isset($conditions['relationship'])) {
            $relationships = array_values((array) $conditions['relationship'][1]);
            $where .= ' AND c.relationship IN (' . Collective_Db::marks($relationships) . ')';
            array_push($parameters, ...$relationships);
        }
        $columns = array('name' => 'a.full_name', 'screenName' => 'c.contact', 'contact' => 'c.contact', 'createdDate' => 'c.created', 'updatedDate' => 'c.updated');
        $sorting = array();
        foreach ($orders as list($attribute, $direction)) {
            if (isset($columns[$attribute])) { $sorting[] = $columns[$attribute] . (strtolower($direction) === 'desc' ? ' DESC' : ''); }
        }
        $sorting[] = 'c.contact';
        $rows = Collective_Db::all("SELECT c.* FROM {contact} c JOIN {account} a ON a.screen_name = c.contact WHERE $where ORDER BY " . implode(', ', $sorting) . " LIMIT $limit OFFSET $begin", $parameters);
        $total = $begin === 0 && count($rows) < $limit ? count($rows) : (int) Collective_Db::value("SELECT COUNT(*) FROM {contact} c JOIN {account} a ON a.screen_name = c.contact WHERE $where", $parameters);
        return array(array_map(static fn ($row) => new XN_Contact($row['owner'], $row['contact'], $row), $rows), $total);
    }

    /** @internal  Returns the screen names of the members with the given relationship to a member. */
    public static function _names(string $owner, string $relationship): array {
        return Collective_Db::column('SELECT contact FROM {contact} WHERE owner = ? AND relationship = ?', array($owner, $relationship));
    }

    /** @internal  Changes the relationship of a member to another one. See XN_Profile::setContactStatus(). */
    public static function _relate(string $owner, string $contact, string $relationship): void {
        $contact = (string) Collective_Db::value('SELECT screen_name FROM {account} WHERE screen_name = ?', array($contact));
        if ($owner === '' || $contact === '' || $owner === $contact) { return; }
        Collective_Db::transaction(static function () use ($owner, $contact, $relationship) {
            $mine = Collective_Db::value('SELECT relationship FROM {contact} WHERE owner = ? AND contact = ?', array($owner, $contact));
            $theirs = Collective_Db::value('SELECT relationship FROM {contact} WHERE owner = ? AND contact = ?', array($contact, $owner));
            switch ($relationship) {
                case XN_Profile::FRIEND:
                    if ($theirs === XN_Profile::BLOCK || $mine === XN_Profile::FRIEND) { return; } // the request is lost without the sender being told
                    $isAccepted = $mine === XN_Profile::GROUPIE || $theirs === XN_Profile::FRIEND_PENDING;
                    self::put($owner, $contact, $isAccepted ? XN_Profile::FRIEND : XN_Profile::FRIEND_PENDING);
                    self::put($contact, $owner, $isAccepted ? XN_Profile::FRIEND : XN_Profile::GROUPIE);
                    return;
                case XN_Profile::NOT_FRIEND:
                    self::put($owner, $contact, null);
                    if ($theirs !== XN_Profile::BLOCK) { self::put($contact, $owner, null); }
                    return;
                case XN_Profile::BLOCK: case XN_Profile::BLOCKED:
                    self::put($owner, $contact, XN_Profile::BLOCK);
                    if ($theirs !== XN_Profile::BLOCK) { self::put($contact, $owner, null); }
                    return;
            }
            throw new XN_IllegalArgumentException("Unknown relationship $relationship");
        });
    }

    /** @internal  Makes two members friends without either having to ask, as when an invitation is accepted. */
    public static function _befriend(string $first, string $second): void {
        self::_relate($first, $second, XN_Profile::FRIEND);
        self::_relate($second, $first, XN_Profile::FRIEND);
    }

    private static function put(string $owner, string $contact, ?string $relationship): void {
        if ($relationship === null) {
            Collective_Db::exec('DELETE FROM {contact} WHERE owner = ? AND contact = ?', array($owner, $contact));
            return;
        }
        $now = time();
        if (! Collective_Db::insertIgnore('contact', array('owner' => $owner, 'contact' => $contact, 'relationship' => $relationship, 'created' => $now, 'updated' => $now))) {
            Collective_Db::update('contact', array('relationship' => $relationship, 'updated' => $now), array('owner' => $owner, 'contact' => $contact));
        }
    }
}
