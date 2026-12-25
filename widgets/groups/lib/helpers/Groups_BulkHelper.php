<?php

/**
 * Useful functions for working with bulk operations.
 */
class Groups_BulkHelper {

    /**
     * Deletes GroupMembership objects created by the specified user.
     *
     * @param $limit integer  Maximum number of content objects to remove (approximate).
     * @param $user string  Username of the person whose content to remove.
     * @return array  'changed' => the number of content objects deleted,
     *     'remaining' => 1 or 0 depending on whether or not there are content objects remaining to delete
     */
    public static function removeGroupMemberships($limit, $user) {
        $changed = 0;
        $query = XN_Query::create('Content');
        $query->filter('owner');
        $query->filter('type', '=', 'GroupMembership');
        $query->filter('my.mozzle', '=', 'groups');
        $query->filter('my.username', '=', $user);
        if (defined('UNIT_TESTING')) { $query->filter('my.test', '=', 'Y'); }
        $query->begin(0);
        $query->end($limit - $changed);
        foreach ($query->execute() as $object) {
            XN_Content::delete($object);
            $changed++;
        }
        return array('changed' => $changed, 'remaining' => $changed >= $limit ? 1 : 0);
    }


}
