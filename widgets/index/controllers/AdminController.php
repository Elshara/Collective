<?php
XG_App::includeFileOnce('/lib/XG_Layout.php');
XG_App::includeFileOnce('/lib/XG_FileHelper.php');
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_ManageHelper.php');

/** The management area: its overview and the description of the network. */
class Index_AdminController extends W_Controller {

    /** Shows what needs attention, a few figures, and the way to everything that can be changed. */
    public function action_manage() {
        XG_SecurityHelper::redirectIfNotAdmin();
        $this->isOwner = XG_SecurityHelper::userIsOwner();
        $this->isOnline = XN_Application::load()->publishedState === 'Y';
        $this->attention = Index_ManageHelper::attention();
        $this->figures = Index_ManageHelper::figures();
        $this->areas = Index_ManageHelper::areas();
    }

    /**
     * Opens or closes the network. While it is closed, only the owner and the administrators can use it.
     *
     * Expected POST variables:
     *     online - Y or N
     */
    public function action_setOnline() {
        XG_SecurityHelper::redirectIfNotOwner();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            XG_App::setOnlineStatus($_POST['online'] === 'Y');
            NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
        }
        $this->redirectTo('manage', 'admin');
    }

    /** Edits the HTML that is added to the end of every page, e.g., for statistics. */
    public function action_tracking() {
        XG_SecurityHelper::redirectIfNotOwner();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->_widget->setPlugin('pageEnd', trim((string) $_POST['pageEnd']));
            NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
            $this->redirectTo('tracking', 'admin', array('saved' => 1));
            return;
        }
        $this->pageEnd = (string) $this->_widget->getPlugin('pageEnd');
    }

    /** Edits the name and the description of the network. This is also the first step after the installation. */
    public function action_appProfile() {
        XG_SecurityHelper::redirectIfNotOwner();
        $app = XN_Application::load();
        $config = $this->_widget->config;
        $this->isSetup = Index_SetupHelper::isActive();
        $this->values = array('name' => $app->name, 'tagline' => $config['tagline'], 'description' => $config['description'], 'tags' => $app->tags,
                'locale' => XG_LOCALE, 'timezone' => xg_timezone()->getName(), 'appPrivacy' => $config['appPrivacy'] === 'private' ? 'private' : 'public');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($this->values as $name => $value) {
                if (is_string($_POST[$name] ?? null)) { $this->values[$name] = trim(strip_tags($_POST[$name])); }
            }
            $this->error = $this->saveAppProfile();
            if (! $this->error) {
                $this->redirectTo(Index_SetupHelper::finish('About Your Site', $this->_buildUrl('admin', 'appProfile')));
                return;
            }
        }
        $this->iconUrl = $app->iconUrl(128, 128);
        $this->avatarUrl = XG_HttpHelper::addParameters($config['defaultAvatarUrl'] ?: '/xn_resources/instances/main/gfx/avatar.svg', array('width' => 128, 'height' => 128, 'crop' => '1:1'));
        $this->languages = XG_LanguageHelper::localesAndNames();
        $this->timezones = array();
        foreach (DateTimeZone::listIdentifiers() as $name) { $this->timezones[$name] = str_replace('_', ' ', $name); }
    }

    /**
     * Saves the form of action_appProfile.
     *
     * @return string  an error message, or null
     */
    private function saveAppProfile() {
        $values = $this->values;
        if ($values['name'] === '') { return xg_text('PLEASE_ENTER_NAME_OF_NETWORK'); }
        foreach (array('icon', 'profile_icon') as $field) {
            $status = (int) ($_POST["$field:status"] ?? 4);
            if ($status !== 0 && $status !== 4) { return XG_FileHelper::uploadErrorMessage($status); }
            if ($status === 0 && ! XG_FileHelper::isValidImageType($field)) { return xg_text('PICTURE_TYPE_NOT_SUPPORTED'); }
        }
        $app = XN_Application::load();
        $app->name = mb_substr($values['name'], 0, 64);
        $app->description = $values['description'];
        $app->tags = $values['tags'];
        $app->save();
        if (($_POST['icon:status'] ?? 4) == 0) { $app->setIcon(XN_Request::uploadedFileContents($_POST['icon'])); }

        $config =& $this->_widget->config;
        $config['tagline'] = $values['tagline'];
        $config['description'] = $values['description'];
        if (in_array($values['timezone'], DateTimeZone::listIdentifiers(), true)) { $config['timezone'] = $values['timezone']; }
        if ($this->isSetup) {
            // The page about privacy has more choices. These are the ones that most networks want
            $config['appPrivacy'] = $values['appPrivacy'] === 'private' ? 'private' : 'public';
            $config['nonregVisibility'] = 'everything';
            $config['allowInvites'] = 'yes';
            $config['allowJoin'] = $config['appPrivacy'] === 'private' ? 'invited' : 'all';
        }
        if (($_POST['profile_icon:status'] ?? 4) == 0) {
            list($avatar) = XG_FileHelper::createUploadedFileObject('profile_icon');
            $config['defaultAvatarUrl'] = $avatar->fileUrl('data');
            $config['defaultAvatarId'] = $avatar->id;
        } elseif (($_POST['profile_icon_action'] ?? '') === 'remove') {
            $config['defaultAvatarUrl'] = $config['defaultAvatarId'] = '';
        }
        $this->_widget->saveConfig();
        if (isset(XG_LanguageHelper::localesAndNames()[$values['locale']])) { XG_LanguageHelper::setCurrentLocale($values['locale']); }
        XG_App::includeFileOnce('/lib/XG_MetatagHelper.php');
        XG_MetatagHelper::flushCache();
        return null;
    }

    /** Explains how to feature photos, videos and so on. */
    public function action_featuring() {
    }
}
