<?php
/**
 * Information about blocked email senders.
 * See BAZ-7510 for details.
 */
class BlockedContactList extends W_Model {
    /**
     * The mozzle that created this object
     *
     * @var XN_Attribute::STRING
     */
    public $mozzle;

    /**
     * System attribute marking whether to make the content available on Ning search results.
     *
     * @var XN_Attribute::STRING
     */
    public $isPrivate;

    /**
     * Recipient's email. For unregistered user it's a raw email, for registered users it's screenName@users
     * (to avoid problems when users change their emails).
     *
     * When a new user joins the network, the title of the blocked contact list for his email is updated with his screenName.
     *
     * @var XN_Attribute::STRING
     */
    public $title;

    /**
     * Serialized list of blocked sender's emails
     *
     * @var XN_Attribute::STRING optional
     */
    public $senders;

    /**
     * Blocks all emails for unregistered users. Registered users use "my->emailNeverPref" attribute.
     *
     * @var XN_Attribute::NUMBER
     */
    public $blockEverything;

/** xn-ignore-start 2365cb7691764f05894c2de6698b7da0 **/
    /**
     *  Checks wether address is an alias.
     *
     *  @param      $address   string   Address to check
     *  @return     bool
     */
    public static function isAlias($address) {
        return preg_match('/^[^@]+@lists$/i', trim($address)); /** @non-mb */
    }

    /**
     *  Loads or creates BlockedContactList object by the recipient's email/screenName
     *
     *  @param      $recipient	string		Recipient's email/screenName
     *  @param		$create		bool		Create object if it doesn't exist
     *  @return     W_Content
     */
    public static function load($recipient, $create = false) {
        $recipient = self::_recipient($recipient);
        $q = XN_Query::create('Content')
            ->filter('owner')
            ->filter('type','=','BlockedContactList')
            ->filter('title','=', $recipient)
            ->begin(0)->end(1)->alwaysReturnTotalCount(FALSE)
            ->execute();
        if ($q) {
            return $q[0];
        }
        if (!$create) {
            return NULL;
        }
        $r = W_Content::create('BlockedContactList');
        $r->title = $recipient;
        $r->isPrivate = true;
        $r->my->mozzle = 'main';
        $r->my->blockEverything = 0;
        return $r;
    }

    /**
     *  Blocks all emails from the sender sent to the recipient.
     *
     *  @param      $recipient	string			Recipient's email/screenName
     *  @param		$sender		string|list		Sender's email(s)/screenName(s)
     *  @return     void
     */
    public static function blockSender($recipient, $sender) {
        if (self::isAlias($recipient)) {
            return;
        }
        $info = self::load($recipient, true);
        $data = $info->my->senders ? xg_unserialize($info->my->senders) : array();
        foreach((array)$sender as $s) {
            if ($s) {
                $data[mb_strtolower($s)] = 1;
            }
        }
        $info->my->senders = serialize($data);
        $info->save();
    }


    /**
     *  Unblocks all emails from the sender sent to the recipient.
     *
     *  @param      $recipient  string          Recipient's email/screenName
     *  @param      $sender     string|list     Sender's email(s)/screenName(s)
     *  @return     void
     */
    public static function unblockSender($recipient, $sender) {
        if (self::isAlias($recipient)) {
            return;
        }
        $info = self::load($recipient, true);
        $data = $info->my->senders ? xg_unserialize($info->my->senders) : array();
        foreach((array)$sender as $s) {
            if ($s) {
                unset($data[mb_strtolower($s)]);
            }
        }
        $info->my->senders = serialize($data);
        $info->save();
    }
    
    /**
     *  Block all emails to a registered/unregistered user.
     *
     *  @param      $recipient   string    Recipient's email/screenName
     *  @return     void
     */
    public static function blockAllEmails($recipient) {
        if (self::isAlias($recipient)) {
            return;
        }
        if (($profile = XG_Cache::profiles($recipient)) && ($user = User::load($profile->screenName))) {
            // For registered users also update the corresponding user attribute
            W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
            Index_NotificationHelper::stopAllFollowing($profile->screenName);
            $user->my->emailNeverPref = 'Y';
            $user->save();
        }
        $info = self::load($recipient, true);
        $info->my->blockEverything = 1;
        $info->save();
    }

    /**
     *  Checks whether the sender is in the recipient's black list
     *
     *  @param      $recipient	string			Recipient's email/screenName
     *  @param		$sender		array|string	Sender's email(s)/screenName(s)
     *  @return     bool
     */
    public static function isSenderBlocked($recipient, $sender) {
        if (self::isAlias($recipient)) {
            return false; // aliases are unblockable: BAZ-8994
        }
        if (!$info = self::load($recipient)) {
            return false;
        }
        if (($profile = XG_Cache::profiles($recipient)) && ($user = User::load($profile->screenName))) {
            // blockEverything is ignored for registered users, User->my->emailNeverPref is used instead.
        } elseif ($info->my->blockEverything) {
            return true;
        }
        if ( $info->my->senders && is_array($senders = xg_unserialize($info->my->senders)) ) {
            foreach ((array)$sender as $s) {
                if ( $s && isset($senders[mb_strtolower($s)]) ) {
                    return true;
                }
            }
            // nothing found
        }
        return false;
    }

    /**
     * 	Merges two blocked lists together and then removes the source.
     *
     *  When a new user joins the network and there are already some blocked contacts for his email,
     *  we need to merge them to screenName@users.
     *
     *  @param      $source			string		Source email/screenName
     *  @param		$destination	string		Destination email/screenName
     *  @param		$blockEverything int-ref	Receives the "block everything" flag value.
     *  										Can be used to set the default user email preferences.
     *  @return     void
     */
    public static function merge($source, $destination, &$blockEverything = null) {
        $blockEverything = 0;
        if (!$source || !$destination) {
            return;
        }

        // No profile lookup, just simple conversion
        $source = mb_strtolower($source);
        if (mb_strpos($source, '@') === false) {
            $source .= '@users';
        }
        // No profile lookup, just simple conversion
        $destination = mb_strtolower($destination);
        if (mb_strpos($destination, '@') === false) {
            $destination .= '@users';
        }

        $res = XN_Query::create('Content')
            ->filter('owner')
            ->filter('type','=','BlockedContactList')
            ->filter('title','in', array($source, $destination))
            ->alwaysReturnTotalCount(FALSE)
            ->execute();
        $src = $dst = NULL;
        foreach($res as $o) {
            if ($o->title == $source) {
                $src = $o;
            } elseif ($o->title == $destination) {
                $dst = $o;
            }
        }
        if (!$src) { // nothing to merge
            return;
        }
        $blockEverything = $src->my->blockEverything;
        if (!$dst) { // no info for screenName, just fix the title
            $src->title = $destination;
            $src->save();
        } else { // merge the data and remove old info
            $srcSenders = xg_unserialize($src->my->senders);
            $dstSenders = xg_unserialize($dst->my->senders);
            $dst->my->senders = serialize(array_merge((array) ($dstSenders ? $dstSenders : array()), (array) ($srcSenders ? $srcSenders : array())));
            $dst->my->blockEverything = (int)$src->my->blockEverything; // overwrite blockEverything
            $dst->save();
            XN_Content::delete($src);
        }
    }

    
    /**
     *  Creates the code for an unsubscribe link, with which the recipient of an e-mail can choose what to get
     *  without signing in. It keeps working, because people look at old e-mails when they have had enough.
     *
     *  @param      $recipient		string		Recipient's email/screenName
     *  @param		$sender			string		Screen name of the person who caused the e-mail
     *  @param		$kind			string		What one click switches off: see Index_NotificationHelper::turnOff(); empty for all e-mails
     *  @return     string
     */
    public static function createOptoutCode($recipient, $sender, $kind = '') {
        return Collective_Crypto::seal(pack('N', time()) . implode("\0", array($recipient, $sender, $kind)), Collective_Config::key('unsubscribe'));
    }

    /**
     *  Parses the opt-out code. Returns false if the code is wrong or expired.
     *  Recipient, sender and kind are the same as for createOptoutCode().
     *
     *  @param      $code   string    Opt-out code
     *  @param      $expire int       Seconds after which the code is not valid any more; null if it does not expire
     *  @return     struct{recipient, sender} and kind, if it is about one kind of e-mail
     */
    public static function parseOptoutCode($code, $expire = null) {
        $data = is_string($code) ? Collective_Crypto::open($code, Collective_Config::key('unsubscribe')) : false;
        if ($data === false || strlen($data) < 6) { return false; }
        list(, $time) = unpack('N', substr($data, 0, 4));
        if ($expire !== null && $time <= time() - $expire) { return false; }
        list($recipient, $sender, $kind) = explode("\0", substr($data, 4)) + array('', '', '');
        if ($recipient === '') { return false; }
        return array('recipient' => $recipient, 'sender' => $sender) + ($kind === '' ? array() : array('kind' => $kind));
    }

    // Canonical recipient name
    protected static function _recipient($recipient) { # string
        $recipient = mb_strtolower($recipient);
        if (mb_strpos($recipient, '@') === false) {
            return $recipient . '@users';
        }
        return ($profile = XG_Cache::profiles($recipient)) ? $profile->screenName . '@users' : $recipient;
    }

/** xn-ignore-end 2365cb7691764f05894c2de6698b7da0 **/
}
