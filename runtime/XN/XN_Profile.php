<?php
/**
 * A person's account: how they sign in, and who their friends are.
 *
 * What a member tells this network, such as answers to profile questions, is kept in the application's
 * own User objects.
 */
class XN_Profile {

    /** How another member is related to this one. */
    const FRIEND = 'friend';
    const NOT_FRIEND = 'not-friend';
    /** This member has asked the other to become friends */
    const FRIEND_PENDING = 'pending';
    /** The other has asked this member */
    const GROUPIE = 'groupie';
    const BLOCK = 'block';
    const BLOCKED = 'blocked';

    const PRESERVE_ASPECT_RATIO = 'preserve-aspect-ratio';
    const IS_VERIFIED = 'verified';

    /** Limits. bcrypt ignores everything after 72 bytes. */
    const SHORTEST_PASSWORD = 8;
    const LONGEST_PASSWORD = 72;

    /** Screen name of the member who is looking at the page, or null. Set by current(). */
    public static $VIEWER = null;

    private static $current = null;
    private static $currentName = null;

    /** @var array  the row of the account table */
    private $values = array();
    /** @var array  values not saved yet */
    private $changes = array();
    private $newPassword = null;

    private function __construct(array $values = array()) {
        $this->values = $values;
    }

    // Finding --------------------------------------------------------------------------------------

    /** Returns the profile of the person who is looking at the page. isLoggedIn() tells whether they are signed in. */
    public static function current() {
        $screenName = Collective_Session::screenName();
        if (! self::$current || self::$currentName !== $screenName) {
            $found = $screenName === null ? array() : self::find('screen_name', array($screenName));
            self::$current = $found ? reset($found) : new XN_Profile();
            self::$currentName = $screenName;
            self::$VIEWER = $screenName;
        }
        return self::$current;
    }

    /**
     * Loads profiles.
     *
     * @param string|array|null $names  a screen name or e-mail address, or an array of them; null for the current user
     * @return XN_Profile|array  for an array: the profiles that exist, keyed by the kind of name that was given
     * @throws XN_Exception  if a single profile does not exist
     */
    public static function load($names = null) {
        if ($names === null) { return self::current(); }
        if ($names instanceof XN_Profile) { return $names; }
        $byColumn = array('screen_name' => array(), 'email' => array());
        foreach ((array) $names as $name) {
            $name = preg_replace('/@users$/', '', trim((string) $name)); // screenname@users stands for the address of that member
            if ($name !== '') { $byColumn[strpos($name, '@') === false ? 'screen_name' : 'email'][] = $name; }
        }
        $profiles = array();
        foreach ($byColumn as $column => $wanted) { $profiles += self::find($column, $wanted); }
        if (is_array($names)) { return $profiles; }
        if (! $profiles) { throw new XN_Exception("Profile not found: $names"); }
        return reset($profiles);
    }

    private static function find(string $column, array $wanted): array {
        $profiles = array();
        foreach (array_chunk(array_values(array_unique($wanted)), 200) as $chunk) {
            foreach (Collective_Db::all("SELECT * FROM {account} WHERE $column IN (" . Collective_Db::marks($chunk) . ')', $chunk) as $row) { $profiles[$row[$column]] = new XN_Profile($row); }
        }
        return $profiles;
    }

    // Signing up, in and out -----------------------------------------------------------------------

    /** Starts a new account. Call save() to store it. */
    public static function create($email, $password) {
        $profile = new XN_Profile();
        $profile->changes['email'] = trim((string) $email);
        $profile->newPassword = (string) $password;
        return $profile;
    }

    /**
     * Signs in.
     *
     * @param string $name  e-mail address or screen name
     * @param array $options  set-cookies - false to check the password without signing in
     * @return true|array  true, or an array whose first key is an error code
     */
    public static function signIn($name, $password, $options = array()) {
        $name = trim((string) $name);
        $address = Collective_Request::address();
        // An attacker who tries many passwords for an account, or many accounts from an address, has to wait
        if (Collective_Session::tooMany('sign-in', $name, 10, 900) || Collective_Session::tooMany('sign-in', $address, 50, 900)) { return self::error('auth:5', 'Too many attempts; try again in 15 minutes', 429); }
        $found = $name === '' ? array() : self::find(strpos($name, '@') === false ? 'screen_name' : 'email', array($name));
        $profile = $found ? reset($found) : null;
        $password = substr((string) $password, 0, self::LONGEST_PASSWORD);
        $hash = $profile ? $profile->values['password'] : '';
        // Take as long for an unknown account as for a wrong password
        $isRight = $profile ? password_verify($password, $hash) : password_hash($password, PASSWORD_DEFAULT) === '';
        if (! $profile || ! $isRight) {
            Collective_Session::recordAttempt('sign-in', $name);
            Collective_Session::recordAttempt('sign-in', $address);
            return $profile ? self::error('auth:2', 'Wrong password', 401) : self::error('auth:1', 'No such account', 401);
        }
        Collective_Session::clearAttempts('sign-in', $name);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            Collective_Db::update('account', array('password' => password_hash($password, PASSWORD_DEFAULT)), array('id' => $profile->values['id']));
        }
        if (($options['set-cookies'] ?? true) === false) { return true; }
        Collective_Session::start($profile->values['screen_name']);
        return true;
    }

    public static function signOut() {
        Collective_Session::end();
    }

    /**
     * Sends a link with which a member can choose a new password.
     *
     * @param string|array $template  the e-mail as text, or array(text, HTML); #{URL} stands for the link
     * @param string $url  the page with the form for a new password
     * @return true|array  see signIn()
     */
    public static function resetPassword($name, $subject, $template, $url) {
        $address = Collective_Request::address();
        if (Collective_Session::tooMany('reset-password', $address, 10, 3600) || Collective_Session::tooMany('reset-password', (string) $name, 3, 3600)) { return self::error('auth:5', 'Too many attempts; try again in an hour', 429); }
        Collective_Session::recordAttempt('reset-password', $address);
        Collective_Session::recordAttempt('reset-password', (string) $name);
        try {
            $profile = self::load((string) $name);
        } catch (XN_Exception $e) {
            return self::error('auth:1', 'No such account', 404);
        }
        $token = Collective_Tokens::create('reset-password', $profile->screenName, 3600);
        $link = $url . (strpos($url, '?') === false ? '?' : '&') . 'reset=' . $token;
        list($text, $html) = (array) $template + array('', '');
        Collective_Mailer::send($profile->email, $subject, str_replace('#{URL}', $link, $text), array('html' => str_replace('#{URL}', xnhtmlentities($link), $html), 'priority' => 9));
        return true;
    }

    /**
     * Signs in somebody who has opened the link in the e-mail from resetPassword().
     *
     * The link works until the password has been changed or an hour has passed, because some mail programs
     * open links before people do.
     *
     * @return boolean  false if the link is not valid any more
     */
    public static function signInWithToken($token) {
        $address = Collective_Request::address();
        if (Collective_Session::tooMany('reset-link', $address, 20, 3600)) { return false; }
        $found = Collective_Tokens::find('reset-password', is_string($token) ? $token : null);
        if (! $found || ! self::find('screen_name', array($found['subject']))) {
            Collective_Session::recordAttempt('reset-link', $address);
            return false;
        }
        if ($found['subject'] !== Collective_Session::screenName()) { Collective_Session::start($found['subject']); }
        return true;
    }

    /** Whether the token from resetPassword() allows the current user to choose a new password without the old one. */
    public static function isResetToken($token) {
        $found = Collective_Tokens::find('reset-password', is_string($token) ? $token : null);
        return $found && $found['subject'] === Collective_Session::screenName();
    }

    /** For how long somebody can undo a change of the e-mail address */
    const RESTORE_DAYS = 7;

    /**
     * Returns a token that gives the account its former e-mail address back, to be sent to that address.
     *
     * Somebody who has got into an account changes the address first of all, and that must not lock out the owner.
     */
    public static function createRestoreToken($screenName, $formerAddress) {
        return Collective_Tokens::create('restore-email', (string) $screenName, self::RESTORE_DAYS * 86400, (string) $formerAddress, true);
    }

    /** Returns the e-mail address that a token from createRestoreToken() restores, or null if the token is not valid. */
    public static function formerAddress($token) {
        $found = Collective_Tokens::find('restore-email', is_string($token) ? $token : null);
        return $found && self::find('screen_name', array($found['subject'])) ? $found['data'] : null;
    }

    /**
     * Gives an account its former e-mail address back.
     *
     * The password stops working and everybody is signed out, as somebody else knows the password. Tokens for
     * later changes stop working too, but those for earlier ones do not: whoever had the address first wins.
     *
     * @return string|false  a token for choosing a new password: see resetPassword()
     */
    public static function restoreAddress($token) {
        $found = Collective_Tokens::find('restore-email', is_string($token) ? $token : null);
        if (! $found || Collective_Db::value('SELECT 1 FROM {account} WHERE email = ? AND screen_name <> ?', array($found['data'], $found['subject']))) { return false; }
        Collective_Db::transaction(static function () use ($found) {
            Collective_Db::update('account', array('email' => $found['data'], 'password' => password_hash(Collective_Crypto::token(32), PASSWORD_DEFAULT), 'updated' => time()), array('screen_name' => $found['subject']));
            Collective_Db::exec('DELETE FROM {account_session} WHERE screen_name = ?', array($found['subject']));
            Collective_Tokens::deleteFor('restore-email', $found['subject'], (int) $found['expires']);
        });
        return Collective_Tokens::create('reset-password', $found['subject'], 3600);
    }

    /** Whether this sign-in needs no further confirmation. */
    public function loginIsVerified() {
        return self::IS_VERIFIED;
    }

    public static function verificationUrl($target = null) {
        return (string) $target;
    }

    public function isLoggedIn() {
        return isset($this->values['id']) && $this->values['screen_name'] === Collective_Session::screenName();
    }

    /** Whether this is the person who created the network. */
    public function isOwner() {
        return isset($this->values['id']) && $this->values['screen_name'] === XN_Application::load()->ownerName;
    }

    // Properties -----------------------------------------------------------------------------------

    /** Property => column */
    const COLUMNS = array('screenName' => 'screen_name', 'email' => 'email', 'fullName' => 'full_name', 'birthdate' => 'birthdate', 'gender' => 'gender', 'location' => 'location',
            'country' => 'country', 'zip' => 'zip', 'description' => 'description', 'presence' => 'presence', 'picture' => 'picture');

    public function __get($name) {
        if (isset(self::COLUMNS[$name])) {
            $value = $this->changes[self::COLUMNS[$name]] ?? $this->values[self::COLUMNS[$name]] ?? null;
            if ($name === 'fullName' && (string) $value === '') { return $this->screenName; }
            return $value === '' ? null : $value;
        }
        switch ($name) {
            case 'id': return $this->screenName;
            case 'thumbnailUrl': return $this->thumbnailUrl();
            case 'createdDate': return isset($this->values['created']) ? XN_Attribute::formatDate($this->values['created']) : null;
            case 'lastSeen': return isset($this->values['last_seen']) ? (int) $this->values['last_seen'] : null;
            case 'isVerified': return ! empty($this->values['verified']);
        }
        return null;
    }

    public function __isset($name) {
        return $this->__get($name) !== null;
    }

    public function __set($name, $value) {
        if ($name === 'password') { $this->newPassword = (string) $value; return; }
        if ($name === 'thumbnailUrl') {
            $upload = Collective_Files::upload($value);
            if ($upload) {
                $file = Collective_Files::store($upload['tmp_name'], $upload['name']);
                if (strncmp($file['type'], 'image/', 6) !== 0) { Collective_Files::delete($file['token']); return; }
                $value = Collective_Files::url($file['token'], $file['name']);
            }
            $this->changes['picture'] = (string) $value;
            return;
        }
        if (! isset(self::COLUMNS[$name]) || $name === 'screenName') { throw new XN_IllegalArgumentException("Cannot set $name"); }
        $this->changes[self::COLUMNS[$name]] = Collective_Text::clean((string) $value);
    }

    public function setFullName($fullName) {
        $this->__set('fullName', $fullName);
        return $this;
    }

    /** Whether the person has chosen a picture of their own. */
    public function hasPicture() {
        return $this->picture !== null;
    }

    /**
     * Returns the address of the person's picture.
     *
     * @param int|string $width  in pixels, or PRESERVE_ASPECT_RATIO
     */
    public function thumbnailUrl($width = null, $height = null) {
        $picture = $this->picture ?: Collective_Request::origin() . '/xn_resources/instances/main/gfx/avatar.svg';
        $parameters = array();
        if ($width !== null && $width !== self::PRESERVE_ASPECT_RATIO) { $parameters['width'] = (int) $width; }
        if ($height !== null && $height !== self::PRESERVE_ASPECT_RATIO) { $parameters['height'] = (int) $height; }
        if (count($parameters) === 2) { $parameters['crop'] = '1:1'; }
        return $picture . ($parameters && $this->picture ? (strpos($picture, '?') === false ? '?' : '&') . http_build_query($parameters) : '');
    }


    // Saving ---------------------------------------------------------------------------------------

    /**
     * Stores the account.
     *
     * @param XN_Auth_Captcha|null $captcha  the answer to the question that keeps programs out, when somebody signs up
     * @return true|array  true, or an array whose first key is an error code
     */
    public function save($captcha = null) {
        if (isset($this->changes['email'])) {
            $email = $this->changes['email'] = trim($this->changes['email']);
            if ($email === '') { return self::error('profile:8', 'E-mail address missing'); }
            if (strlen($email) > 190 || ! filter_var($email, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE)) { return self::error('profile:9', 'Invalid e-mail address'); }
            $owner = Collective_Db::value('SELECT screen_name FROM {account} WHERE email = ?', array($email));
            if ($owner !== null && $owner !== $this->screenName) { return self::error('profile:7', 'E-mail address already registered', 409); }
        }
        if (mb_strlen($this->changes['full_name'] ?? '') > 100) { return self::error('profile:14', 'Name too long'); }
        if (mb_strlen($this->changes['location'] ?? '') > 150) { return self::error('profile:15', 'City too long'); }
        if (isset($this->changes['gender']) && ! in_array($this->changes['gender'], array('m', 'f', 'x'), true)) { $this->changes['gender'] = ''; }
        if (isset($this->changes['birthdate']) && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->changes['birthdate'])) { $this->changes['birthdate'] = ''; }
        if (isset($this->changes['country'])) { $this->changes['country'] = substr($this->changes['country'], 0, 2); }
        $isNew = ! isset($this->values['id']);
        if ($isNew && $captcha) {
            if (Collective_Session::tooMany('sign-up', Collective_Request::address(), 10, 3600)) { return self::error('auth:5', 'Too many new accounts from this address; try again later', 429); }
        }
        if ($isNew || $this->newPassword !== null) {
            if ((string) $this->newPassword === '') { return self::error('profile:10', 'Password missing'); }
            if (strlen($this->newPassword) > self::LONGEST_PASSWORD) { return self::error('profile:11', 'Password too long'); }
            if (mb_strlen($this->newPassword) < self::SHORTEST_PASSWORD) { return self::error('profile:16', 'Password too short'); }
            $this->changes['password'] = password_hash($this->newPassword, PASSWORD_DEFAULT);
        }
        if ($isNew && $captcha) { // last, because each answer counts only once
            if (! $captcha->isSolved()) { return self::error('auth:3', 'The form was not filled in by a person'); }
            Collective_Session::recordAttempt('sign-up', Collective_Request::address());
        }
        $now = time();
        $oldPicture = $this->values['picture'] ?? null;
        if ($isNew) {
            $row = $this->changes + array('created' => $now, 'updated' => $now, 'last_seen' => $now);
            for ($attempt = 1; ; $attempt++) {
                $row['screen_name'] = self::newScreenName();
                try {
                    Collective_Db::insert('account', $row);
                    break;
                } catch (PDOException $e) {
                    if (Collective_Db::value('SELECT 1 FROM {account} WHERE email = ?', array($row['email']))) { return self::error('profile:7', 'E-mail address already registered', 409); }
                    if ($attempt === 5) { throw $e; }
                }
            }
            $this->values = Collective_Db::row('SELECT * FROM {account} WHERE screen_name = ?', array($row['screen_name']));
        } elseif ($this->changes) {
            Collective_Db::update('account', $this->changes + array('updated' => $now), array('id' => $this->values['id']));
            $this->values = $this->changes + $this->values;
            if (isset($this->changes['password'])) { Collective_Session::endOthers($this->screenName); }
            if (isset($this->changes['password']) || isset($this->changes['email'])) { Collective_Tokens::deleteFor('reset-password', $this->screenName); }
        }
        if ($oldPicture && isset($this->changes['picture']) && $oldPicture !== $this->changes['picture'] && preg_match('@/files/[\w-]{2}/([\w-]{20,64})/@', $oldPicture, $match)) {
            Collective_Files::delete($match[1]);
        }
        $this->changes = array();
        $this->newPassword = null;
        return true;
    }

    /** Names are random, so that they reveal nothing; members choose a readable address for their page themselves. */
    private static function newScreenName(): string {
        $name = '';
        for ($i = 0; $i < 13; $i++) { $name .= ($i ? '0123456789abcdefghijklmnopqrstuvwxyz' : 'abcdefghijklmnopqrstuvwxyz')[random_int(0, $i ? 35 : 25)]; }
        return $name;
    }

    /** @internal  Deletes the account and everything the platform knows about the person. */
    public static function _delete(string $screenName): void {
        $row = Collective_Db::row('SELECT * FROM {account} WHERE screen_name = ?', array($screenName));
        if (! $row) { return; }
        if (preg_match('@/files/[\w-]{2}/([\w-]{20,64})/@', (string) $row['picture'], $match)) { Collective_Files::delete($match[1]); }
        Collective_Db::exec('DELETE FROM {account_session} WHERE screen_name = ?', array($screenName));
        Collective_Db::exec('DELETE FROM {contact} WHERE owner = ? OR contact = ?', array($screenName, $screenName));
        Collective_Db::exec('DELETE FROM {member_set_entry} WHERE member = ?', array($screenName));
        Collective_Db::exec('DELETE FROM {message_copy} WHERE owner = ?', array($screenName));
        Collective_Db::exec('DELETE FROM {invitation} WHERE author = ?', array($screenName));
        Collective_Db::exec('DELETE FROM {account} WHERE screen_name = ?', array($screenName));
        if ($screenName === self::$currentName) { Collective_Session::end(); }
    }

    /**
     * Changes how other members are related to this one.
     *
     * @param string|array $screenNames  the other members
     * @param string $relationship  FRIEND to ask, or to accept if they have asked already; NOT_FRIEND to end a friendship or a request; BLOCK
     */
    public function setContactStatus($screenNames, $relationship) {
        foreach ((array) $screenNames as $screenName) { XN_Contact::_relate($this->screenName, (string) $screenName, $relationship); }
        return true;
    }

    /** Errors are arrays: code => message, and the HTTP status as xn:status. */
    private static function error(string $code, string $message, int $status = 400): array {
        return array($code => $message, 'xn:status' => $status);
    }

    public function debugString() {
        return "XN_Profile:\n  screenName [{$this->screenName}]\n  fullName [{$this->fullName}]";
    }

    /** The password's hash does not belong in a cache. */
    public function __serialize(): array {
        return array('values' => array_diff_key($this->values, array('password' => 1)));
    }

    public function __unserialize(array $data): void {
        $this->values = $data['values'];
    }

    public function __debugInfo() {
        return array('screenName' => $this->screenName);
    }
}
