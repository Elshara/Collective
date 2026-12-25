<?php

/**
 * Common code for saving and querying User objects.
 */
class XG_UserHelper {

    /** Genders: value => name of the text */
    const GENDERS = array('f' => 'FEMALE', 'm' => 'MALE', 'x' => 'NON_BINARY');

    /**
     * Determines whether the other user is a friend of the current user.
     *
     * @param profile    The profile of the current user
     * @param screenName The screen name of the other user
     * @return true iff the other user is a friend
     */
    public static function isFriend($profile, $screenName) {
        if ($profile->isLoggedIn()) {
            // The trick is to query for the user object and restrict the query
            // via a friends query against the owner of the user object (which is
            // the Ning user)
            $query = XN_Query::create('Content')
                             ->filter('type', '=', 'User')
                             ->filter('owner')
                             ->filter('title', 'eic', $screenName)
                             ->filter('contributorName', 'in', XN_Query::FRIENDS());
            return xg_count($query->execute()) > 0;
        } else {
            return false;
        }
    }

    /**
     * Sets the display name on the profile object, the User object and GroupMemberships belonging to the user.
     *
     * @param $profile XN_Profile  the profile of the user to update
     * @param $fullName string  the name displayed on pages
     * @param $updateProfile boolean  whether to update the profile object
     */
    public static function setFullName($profile, $fullName, $updateProfile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        if ($updateProfile) { $profile->fullName = $fullName; }
        if ($user && $user instanceof XN_Content) { W_Content::create($user)->setFullName($fullName); }
        if ($user && $user instanceof W_Content) { $user->setFullName($fullName); }
        GroupMembership::setFullName($profile->screenName, $fullName);
    }

    /**
     * Returns the display name on the profile object or the User object.
     *
     * @param $profile XN_Profile  the profile of the user
     * @return string  the name displayed on pages
     */
    public static function getFullName($profile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        return ($user && $user->my->syncdWithProfile == 'Y') ? $user->my->fullName : $profile->fullName;
    }

    /**
     * Stores a picture of a person that was uploaded with a form. The account and the User object refer to the same file.
     *
     * @param $profile XN_Profile  the person, who is saved by the caller
     * @param $postParameterName string  the name of the form field with the file, e.g., 'photo'
     * @param $createActivityLogItem boolean  whether to tell others about the new picture
     */
    public static function setThumbnailFromPostParameter($profile, $postParameterName, $createActivityLogItem = true) {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST (1137980255)'); }
        if (! $profile) { return; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        if (! $user) { $profile->thumbnailUrl = $_POST[$postParameterName]; return; }
        // Deleted when the new picture has been saved [BAZ-5374]
        if ($user->my->thumbnailId) { $user->my->previousThumbnailId = $user->my->thumbnailId; }
        XG_App::includeFileOnce('/lib/XG_FileHelper.php');
        list($uploadedFile) = XG_FileHelper::createUploadedFileObject($postParameterName);
        $user->my->thumbnailUrl = $uploadedFile->fileUrl('data');
        $user->my->thumbnailId = $uploadedFile->id;
        $profile->thumbnailUrl = $user->my->thumbnailUrl;
        if ($createActivityLogItem) { self::addProfilePhotoChangeToActivityLog($user); }
    }

    /**
     * Takes a person's picture away, so that the default picture of the network is shown.
     *
     * @param $profile XN_Profile  the person, who is saved by the caller
     */
    public static function removeThumbnail($profile) {
        $user = User::loadOrRetrieveIfLoaded($profile);
        $profile->thumbnailUrl = null;
        if (! $user) { return; }
        if ($user->my->thumbnailId) { $user->my->previousThumbnailId = $user->my->thumbnailId; } // Deleted when the User object is saved
        $user->my->thumbnailUrl = $user->my->thumbnailId = null;
    }

    /**
     * Adds the profile photo update
     *
     * @param $user the user with the new profile photo
     */
    private static function addProfilePhotoChangeToActivityLog($user) {
        if ($user->my->xg_index_status == 'unfinished' || $user->my->xg_index_status == 'pending') {
            return;
        }
        XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
        XG_ActivityHelper::logActivityIfEnabled(
            XG_ActivityHelper::CATEGORY_USER_PROFILE,
            XG_ActivityHelper::SUBCATEGORY_PROFILE_PHOTO,
            $user->contributorName,
            array($user)
        );
    }

    /**
     * Uses the picture of the account for the User object as well. Somebody without a picture gets none:
     * the network's default picture is shown as long as there is no other one, see getThumbnailUrl().
     *
     * @param $profile XN_Profile  the person
     * @param $user XN_Content|W_Content  the person's User object, which is saved by the caller
     */
    public static function setThumbnailFromProfile($profile, $user) {
        if ($profile && $user && $profile->hasPicture()) { $user->my->thumbnailUrl = $profile->thumbnailUrl; }
    }

    /**
     * Returns the address of a person's picture: the one that the person has chosen, or the default picture of the network.
     *
     * @param $profile XN_Profile  the profile of the user
     * @param $width integer  an optional width for the returned image url
     * @param $height integer  an optional height for the returned image url
     * @return string  the URL for the user's photo
     */
    public static function getThumbnailUrl($profile, $width = null, $height = null) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        $picture = $user ? $user->my->thumbnailUrl : null;
        if (! $picture) {
            if (! $profile instanceof XN_Profile) { $profile = XN_Profile::load($profile->title); }
            $picture = $profile->hasPicture() ? null : W_Cache::getWidget('main')->config['defaultAvatarUrl'];
            if (! $picture) { return $profile->thumbnailUrl($width, $height); }
        }
        $parameters = array();
        if ($width !== null && $width !== XN_Profile::PRESERVE_ASPECT_RATIO) { $parameters['width'] = $width; }
        if ($height !== null && $height !== XN_Profile::PRESERVE_ASPECT_RATIO) { $parameters['height'] = $height; }
        $parameters['crop'] = '1:1'; // the picture must be a square [BAZ-4921]
        return XG_HttpHelper::addParameters($picture, $parameters);
    }

    /**
     * Sets the gender on the profile object, the User object, or both.
     *
     * @param $profile XN_Profile  the profile for the user to update
     * @param $gender string  'm', 'f', or null
     * @param $updateProfile boolean  whether to update the profile object
     */
    public static function setGender($profile, $gender, $updateProfile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        if ($updateProfile) { $profile->gender = $gender; }
        if ($user) { $user->my->gender = $gender; }
    }

    /**
     * Returns the gender on the profile object or the User object.
     *
     * @param $profile XN_Profile  the profile of the user
     * @return string  one of GENDERS, or null
     */
    public static function getGender($profile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        return ($user && $user->my->syncdWithProfile == 'Y') ? $user->my->gender : $profile->gender;
    }

    /**
     * Sets the birthdate on the profile object, the User object, or both.
     *
     * @param $profile XN_Profile  the profile of the user to update
     * @param $birthdate string  the birthday, e.g., 1977-02-15, or null
     * @param $updateProfile boolean  whether to update the profile object
     */
    public static function setBirthdate($profile, $birthdate, $updateProfile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        if ($updateProfile) { $profile->birthdate = $birthdate; }
        if ($user) { $user->my->birthdate = $birthdate; }
    }

    /**
     * Returns the birthdate on the profile object or the User object.
     *
     * @param $profile XN_Profile  the profile of the user
     * @return string  the birthday, e.g., 1977-02-15, or null
     */
    public static function getBirthdate($profile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        return ($user && $user->my->syncdWithProfile == 'Y') ? $user->my->birthdate : $profile->birthdate;
    }

    /**
     * Returns the age of the user, in years.
     *
     * @param $profile XN_Profile  the profile of the user
     * @return integer  the age in years, or null
     */
    public static function getAge($profile) {
        $birthdate = self::getBirthdate($profile);
        if (! $birthdate) { return null; }
        // TODO: Handle leap-years [Jon Aquino 2008-02-07]
        return (integer) floor((time() - strtotime($birthdate)) / (60 * 60 * 24 * 365));
    }

    /**
     * Returns whether to display the person's age.
     *
     * @param $profile XN_Profile  the profile of the user
     * @return boolean  whether to show the age
     */
    public static function canDisplayAge($profile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        return $user ? $user->my->displayAge !== 'N' : false;
    }

    /**
     * Returns whether to display the person's gender.
     *
     * @param $profile XN_Profile  the profile of the user
     * @return boolean  whether to show the gender
     */
    public static function canDisplayGender($profile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        return $user ? $user->my->displayGender !== 'N' : true;
    }

    /**
     * Sets the location on the profile object, the User object, or both.
     *
     * @param $profile XN_Profile  the profile for the user to update
     * @param $location string  the city name, or null
     * @param $updateProfile boolean  whether to update the profile object
     */
    public static function setLocation($profile, $location, $updateProfile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        if ($updateProfile) { $profile->location = $location; }
        if ($user) { $user->my->location = $location; }
    }

    /**
     * Returns the location on the profile object or the User object.
     *
     * @param $profile XN_Profile  the profile for the user
     * @return string  the city name, or null
     */
    public static function getLocation($profile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        return ($user && $user->my->syncdWithProfile == 'Y') ? $user->my->location : $profile->location;
    }

    /**
     * Sets the country code on the profile object, the User object, or both.
     *
     * @param $profile XN_Profile  the profile for the user to update
     * @param $country string  2-letter country code, e.g., AU
     * @param $updateProfile boolean  whether to update the profile object
     */
    public static function setCountry($profile, $country, $updateProfile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        if (($country != '') && ($country[0] == '_')) {
          $country = '';
        }
        if ($updateProfile) { $profile->country = $country; }
        if ($user) { $user->my->country = $country; }
    }

    /**
     * Returns the country code on the profile object or the User object.
     *
     * @param $profile XN_Profile  the profile for the user
     * @return string  2-letter country code, e.g., AU
     */
    public static function getCountry($profile) {
        if (! $profile) { return null; }
        $user = User::loadOrRetrieveIfLoaded($profile);
        $country = ($user && $user->my->syncdWithProfile == 'Y') ? $user->my->country : $profile->country;
        // First 2 characters only, to prevent XSS attack (BAZ-5541)  [Jon Aquino 2007-12-12]
        return $country ? mb_substr($country, 0, 2) : $country;
    }

    /**
     * The maximum number of User objects that can be opportunistically sync'd
     * per request
     */
    protected static $maxUserSync = 5;

    /**
     * User objects that potentially should get syncd at the end of the
     * request.
     */
    protected static $userSyncMap = array();

    /**
     * Add one or more user objects to the sync map
     *
     * @param User|array object(s) to add
     */
    public static function addToSyncMap($users) {
        $users = is_array($users) ? $users : array($users);
        foreach ($users as $user) {
            if ($user->my->syncdWithProfile != 'Y') {
                self::$userSyncMap[$user->title] = $user;
            }
        }
    }

    /**
     * Sync some loaded User objects with data from the system profile, if they hasn't
     * already been synchronized. This should generally be used to opportunistically
     * sync some User objects that don't represent the currently logged in user.
     * This method has a ceiling of how many User objects it will sync per request.
     *
     */
    public static function syncMapWithProfiles() {
        static $_usersSyncd = 0;
        /* Has the per-request max been reached? */
        if ($_usersSyncd > self::$maxUserSync) { return; }
        /* Trim off any excess users from the list */
        $users = array_slice(self::$userSyncMap, 0, self::$maxUserSync - $_usersSyncd, true);
        /* Are there any users to sync? */
        if (! count($users)) { return; }
        /* Load profile objects for relevant users, they've probably
         * been loaded already at some point in the request */
        $profiles = XG_Cache::profiles(array_keys($users));
        foreach ($users as $user) {
            try {
                $sync = User::syncWithProfile($user, $profiles[$user->title]);
                if ($sync) {
                    $_usersSyncd++;
                }
            } catch (Exception $e) {
                // If something goes wrong with the sync, don't interrupt
                // normal request flow
                $_usersSyncd++;
            }
            if ($_usersSyncd > self::$maxUserSync) { return; }
        }
    }

    /**
     * Returns a unique array of User objects based on an input XN_Content|W_Content or
     * array of the same.
     *
     * @param XN_Content|W_Content|Array(XN_Content|W_Content) objects  The input content object(s)
     *
     * @return Array(XN_Content(User))  The unique set of user objects for the input content object(s)
     */
    public static function uniqueContributorUserObjects($objects) {
        return User::loadMultiple($objects);
    }

}
