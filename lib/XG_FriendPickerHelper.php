<?php
/**
 * Lets people choose some of their friends, e.g., as recipients of a message or an invitation, or some of the
 * addresses that they have uploaded. The lists are ordinary check boxes; browsers with scripts can search in them.
 */
class XG_FriendPickerHelper {

    /** How many friends the list shows. All others are reached with "All Friends". */
    const SHOWN = 500;

    /** How many uploaded addresses the list shows. PHP accepts no more than 1,000 fields of a form. */
    const CONTACTS_SHOWN = 900;

    /** Value of the box that stands for the addresses not shown. */
    const MORE = 'more';

    private static $friends = array();

    /**
     * Returns the friends of the person who is signed in, by name.
     *
     * @param $limit integer  how many at most
     * @return array  screen name => XN_Profile
     */
    public static function friends($limit = self::SHOWN) {
        if (! isset(self::$friends[$limit])) {
            W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MessageHelper.php');
            self::$friends[$limit] = array();
            $friends = Index_MessageHelper::instance()->friendsOnNetwork(XN_Profile::current()->screenName, 0, $limit);
            foreach ($friends['profiles'] as $profile) { self::$friends[$limit][$profile->screenName] = $profile; }
        }
        return self::$friends[$limit];
    }

    /**
     * Returns a list of all friends with check boxes, for a form that calls chosen() when it is sent.
     *
     * @param $unavailable array  friends who cannot be chosen: screen name => reason
     * @return string  HTML, or an empty string if the person has no friends
     */
    public static function html($unavailable = array()) {
        $friends = self::friends();
        if (! $friends) { return ''; }
        $chosen = array_flip(array_filter((array) ($_POST['friends'] ?? array()), 'is_string'));
        $items = array();
        foreach ($friends as $screenName => $profile) {
            $reason = $unavailable[$screenName] ?? null;
            $items[] = array('value' => $screenName, 'isOn' => isset($chosen[$screenName]) && $reason === null, 'isOff' => $reason !== null,
                    'html' => '<img src="' . xnhtmlentities(XG_UserHelper::getThumbnailUrl($profile, 32, 32)) . '" alt="" width="32" height="32" loading="lazy"> <span>'
                            . xnhtmlentities(xg_username($profile)) . ($reason === null ? '' : ' <small>' . xnhtmlentities($reason) . '</small>') . '</span>');
        }
        return self::listHtml('friends[]', $items, xg_text('ALL_FRIENDS'), 'friendSet', ($_POST['friendSet'] ?? '') !== '');
    }

    /**
     * Returns the friends who were chosen in a form with html(). Choosing all friends leaves out those who do not want
     * messages that are sent to all friends of somebody.
     *
     * @param $unavailable array  friends who cannot be chosen: screen name => reason
     * @return array  screen names
     */
    public static function chosen($unavailable = array()) {
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MessageHelper.php');
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_FriendHelper.php');
        if (is_string($_POST['friendSet'] ?? null) && $_POST['friendSet'] !== '') {
            $screenNames = Index_MessageHelper::instance()->removeAllFriendsOptOuts(array_keys(self::friends(Profiles_FriendHelper::FRIEND_LIMIT)));
        } else {
            $chosen = array_filter((array) ($_POST['friends'] ?? array()), 'is_string');
            $screenNames = $chosen ? array_intersect($chosen, array_keys(self::friends())) : array();
        }
        return array_values(array_diff(array_unique($screenNames), array_map('strval', array_keys($unavailable))));
    }

    /**
     * Returns a list of addresses with check boxes, all of them checked, for a form that calls chosenContacts() when it is sent.
     * One box at the end stands for all addresses that the list does not show.
     *
     * @param $contacts array  arrays with the keys "name" and "emailAddress"
     * @return string  HTML
     */
    public static function contactsHtml($contacts) {
        $isSent = $_SERVER['REQUEST_METHOD'] === 'POST';
        $chosen = array_flip(array_filter((array) ($_POST['contacts'] ?? array()), 'is_string'));
        $items = array();
        foreach (array_slice($contacts, 0, self::CONTACTS_SHOWN) as $contact) {
            $name = trim((string) $contact['name']);
            $items[] = array('value' => $contact['emailAddress'], 'isOn' => ! $isSent || isset($chosen[$contact['emailAddress']]),
                    'html' => '<span>' . xnhtmlentities($name === '' ? $contact['emailAddress'] : $name) . ($name === '' ? '' : ' <small>' . xnhtmlentities($contact['emailAddress']) . '</small>') . '</span>');
        }
        $numMore = count($contacts) - count($items);
        if ($numMore > 0) { $items[] = array('value' => self::MORE, 'isOn' => ! $isSent || isset($chosen[self::MORE]), 'html' => '<span>' . xg_html('ADDRESSES_NOT_SHOWN', $numMore) . '</span>'); }
        return self::listHtml('contacts[]', $items, xg_text('SELECT_ALL'), null, count(array_filter(array_column($items, 'isOn'))) === count($items));
    }

    /** Returns those of the contacts that were chosen in a form with contactsHtml(). */
    public static function chosenContacts($contacts) {
        $chosen = array_flip(array_filter((array) ($_POST['contacts'] ?? array()), 'is_string'));
        $shown = array_filter(array_slice($contacts, 0, self::CONTACTS_SHOWN), static fn ($contact) => isset($chosen[$contact['emailAddress']]));
        return array_merge(array_values($shown), isset($chosen[self::MORE]) ? array_slice($contacts, self::CONTACTS_SHOWN) : array());
    }

    /** @param $allName string  name of the field for choosing everything, or null if only scripts need the box */
    private static function listHtml($name, $items, $allText, $allName, $isAllOn) {
        $id = 'choice_' . preg_replace('/\W/', '', $name);
        $html = '<div class="xg_picker"><p class="xg_picker_tools"><label' . ($allName ? '' : ' hidden data-needs-script') . '><input type="checkbox" data-check-all="' . $id . '"'
                . ($allName ? ' name="' . $allName . '" value="ALL"' : '') . ($isAllOn ? ' checked' : '') . '> ' . xnhtmlentities($allText) . '</label>';
        if (count($items) > 8) {
            $html .= '<input type="search" class="textfield" data-filter="' . $id . '" hidden data-needs-script placeholder="' . xg_html('SEARCH') . '" aria-label="' . xg_html('SEARCH') . '">';
        }
        $html .= '</p><ul id="' . $id . '" class="xg_picker_list">';
        foreach ($items as $item) {
            $html .= '<li><label' . (empty($item['isOff']) ? '' : ' class="is-off"') . '><input type="checkbox" name="' . $name . '" value="' . xnhtmlentities($item['value']) . '"'
                    . ($item['isOn'] ? ' checked' : '') . (empty($item['isOff']) ? '' : ' disabled') . '> ' . $item['html'] . '</label></li>';
        }
        return $html . '</ul></div>';
    }
}
