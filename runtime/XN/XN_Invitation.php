<?php
/**
 * An invitation to join the network, a group or an event. Whoever has its ID can use it.
 */
class XN_Invitation {

    private $values = array('id' => null, 'author' => null, 'recipient' => '', 'name' => '', 'label' => '', 'max_use' => 0, 'used' => 0, 'created' => null);

    private function __construct(array $values) {
        $this->values = $values + $this->values;
    }

    /**
     * Starts an invitation by the current user.
     *
     * @param array $values  recipient (e-mail address), name, label, maxUse (0 or missing: may be used any number of times)
     */
    public static function create($values = array()) {
        return new XN_Invitation(array('author' => (string) XN_Profile::current()->screenName, 'recipient' => mb_substr((string) ($values['recipient'] ?? ''), 0, 190), 'name' => (string) ($values['name'] ?? ''),
                'label' => mb_substr((string) ($values['label'] ?? ''), 0, 190), 'max_use' => (int) ($values['maxUse'] ?? 0)));
    }

    /** Returns the invitation, or an array of errors if it does not exist or has been used up. */
    public static function load($id) {
        $row = is_string($id) && $id !== '' ? Collective_Db::row('SELECT * FROM {invitation} WHERE id = ?', array($id)) : null;
        return $row ? new XN_Invitation($row) : array('invitation:1' => 'No such invitation', 'xn:status' => 404);
    }

    public function save() {
        if ($this->values['id'] === null) {
            $this->values['id'] = Collective_Crypto::token(16);
            $this->values['created'] = time();
        }
        Collective_Db::upsert('invitation', $this->values, array('id'));
        return true;
    }

    /**
     * Uses the invitation: makes the person who accepts it a friend of the one who sent it.
     *
     * @param XN_Profile $profile  who accepts it
     */
    public function consume($profile) {
        if ($profile->screenName && $this->values['author'] !== $profile->screenName) { XN_Contact::_befriend($this->values['author'], $profile->screenName); }
        $this->values['used']++;
        if ($this->values['max_use'] > 0 && $this->values['used'] >= $this->values['max_use']) { return self::delete($this); }
        Collective_Db::exec('UPDATE {invitation} SET used = used + 1 WHERE id = ?', array($this->values['id']));
        return true;
    }

    /** Deletes invitations, given as objects, IDs, or arrays of them. */
    public static function delete() {
        $arguments = func_get_args();
        $ids = array();
        array_walk_recursive($arguments, static function ($item) use (&$ids) { $ids[] = $item instanceof XN_Invitation ? $item->id : (string) $item; });
        foreach (array_chunk(array_filter($ids), 200) as $chunk) { Collective_Db::exec('DELETE FROM {invitation} WHERE id IN (' . Collective_Db::marks($chunk) . ')', $chunk); }
        return true;
    }

    public function __get($name) {
        switch ($name) {
            case 'inviter': return $this->values['author'];
            case 'maxUse': return (int) $this->values['max_use'];
            case 'createdDate': return $this->values['created'] === null ? null : XN_Attribute::formatDate($this->values['created']);
            case 'id': case 'author': case 'recipient': case 'name': case 'label': return $this->values[$name] === '' ? null : $this->values[$name];
        }
        return null;
    }

    public function __isset($name) {
        return $this->__get($name) !== null;
    }

    /** @internal  Used by XN_Query. Returns array(invitations, total count). */
    public static function _find(array $conditions, array $orders, int $limit, int $begin): array {
        $columns = array('label' => 'label', 'author' => 'author', 'inviter' => 'author', 'recipient' => 'recipient', 'id' => 'id', 'createddate' => 'created');
        $where = array('1 = 1');
        $parameters = array();
        foreach ($conditions as $name => list($operator, $value)) {
            if (! isset($columns[$name])) { throw new XN_IllegalArgumentException("Cannot filter invitations by $name"); }
            $values = array_map(static fn ($item) => $name === 'createddate' ? XN_Attribute::toTime($item) : (string) $item, array_values((array) $value));
            if ($operator === 'in' || is_array($value)) {
                if (! $values) { return array(array(), 0); }
                $where[] = $columns[$name] . ' IN (' . Collective_Db::marks($values) . ')';
            } else {
                $signs = array('eic' => '=', '=' => '=', '<>' => '<>', 'neic' => '<>', '<' => '<', '>' => '>', '<=' => '<=', '>=' => '>=');
                if (! isset($signs[$operator])) { throw new XN_IllegalArgumentException("Cannot filter invitations with $operator"); }
                $where[] = $columns[$name] . " $signs[$operator] ?";
            }
            array_push($parameters, ...$values);
        }
        $where = implode(' AND ', $where);
        $isDescending = $orders ? strtolower((string) $orders[0][1]) === 'desc' : false;
        $sorting = $isDescending ? 'created DESC, id DESC' : 'created, id';
        $rows = Collective_Db::all("SELECT * FROM {invitation} WHERE $where ORDER BY $sorting LIMIT $limit OFFSET $begin", $parameters);
        $total = $begin === 0 && count($rows) < $limit ? count($rows) : (int) Collective_Db::value("SELECT COUNT(*) FROM {invitation} WHERE $where", $parameters);
        return array(array_map(static fn ($row) => new XN_Invitation($row), $rows), $total);
    }
}
