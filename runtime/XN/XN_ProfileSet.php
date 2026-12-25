<?php
/**
 * A mailing list, such as everyone in the network or the followers of a discussion.
 *
 * Mail to its name followed by @lists reaches every member of the set.
 */
class XN_ProfileSet {

    /** The set of all members */
    const USERS = 'users';

    public $name;

    private function __construct($name) {
        $this->name = (string) $name;
    }

    /** Returns the set, or null if there is none of that name. */
    public static function load($name) {
        return Collective_Db::value('SELECT 1 FROM {member_set} WHERE name = ?', array((string) $name)) ? new XN_ProfileSet($name) : null;
    }

    /** Returns the set, and creates it if necessary. Labels serve to change several sets at once. */
    public static function loadOrCreate($name, $labels = array()) {
        if (Collective_Db::insertIgnore('member_set', array('name' => (string) $name, 'owner' => (string) XN_Profile::current()->screenName, 'created' => time()))) {
            foreach ((array) $labels as $label) { Collective_Db::insertIgnore('member_set_label', array('label' => (string) $label, 'set_name' => (string) $name)); }
        }
        return new XN_ProfileSet($name);
    }

    public static function listSets() {
        return Collective_Db::column('SELECT name FROM {member_set} ORDER BY name');
    }

    public function __get($name) {
        if ($name === 'size') { return (int) Collective_Db::value('SELECT COUNT(*) FROM {member_set_entry} WHERE set_name = ?', array($this->name)); }
        return null;
    }

    /** Returns screen names in alphabetical order. */
    public function members($start = 0, $count = 100) {
        return Collective_Db::column('SELECT member FROM {member_set_entry} WHERE set_name = ? ORDER BY member LIMIT ' . (int) $count . ' OFFSET ' . (int) $start, array($this->name));
    }

    /** @internal  Returns the members after the given one, for working through a long list in portions. */
    public static function _membersAfter(string $name, string $previous, int $count): array {
        return Collective_Db::column('SELECT member FROM {member_set_entry} WHERE set_name = ? AND member > ? ORDER BY member LIMIT ' . $count, array($name, $previous));
    }

    public function addMembers($screenNames) {
        foreach ((array) $screenNames as $screenName) { Collective_Db::insertIgnore('member_set_entry', array('set_name' => $this->name, 'member' => (string) $screenName, 'created' => time())); }
        return true;
    }

    public function removeMember($screenName) {
        Collective_Db::exec('DELETE FROM {member_set_entry} WHERE set_name = ? AND member = ?', array($this->name, (string) $screenName));
        return true;
    }

    public static function addMembersToSets($screenNames, $sets) {
        foreach ((array) $sets as $set) { self::loadOrCreate($set)->addMembers($screenNames); }
        return true;
    }

    public static function setContainsUser($name, $screenName) {
        return (bool) Collective_Db::value('SELECT 1 FROM {member_set_entry} WHERE set_name = ? AND member = ?', array((string) $name, (string) $screenName));
    }

    /** Removes a member from every set that has the label. */
    public static function removeMemberByLabel($screenName, $label) {
        Collective_Db::exec('DELETE FROM {member_set_entry} WHERE member = ? AND set_name IN (SELECT set_name FROM {member_set_label} WHERE label = ?)', array((string) $screenName, (string) $label));
        return true;
    }

    /** Deletes every set that has the label, or the set of that name. */
    public static function delete($label) {
        $names = Collective_Db::column('SELECT set_name FROM {member_set_label} WHERE label = ?', array((string) $label));
        $names[] = (string) $label;
        foreach (array_chunk($names, 200) as $chunk) {
            foreach (array('member_set_entry' => 'set_name', 'member_set_label' => 'set_name', 'member_set' => 'name') as $table => $column) {
                Collective_Db::exec("DELETE FROM {{$table}} WHERE $column IN (" . Collective_Db::marks($chunk) . ')', $chunk);
            }
        }
        return true;
    }
}
