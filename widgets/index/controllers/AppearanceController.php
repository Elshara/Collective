<?php
XG_App::includeFileOnce('/lib/XG_AppearanceTemplateHelper.php');
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_ManageHelper.php');

/** Edits the appearance of the network. This is also the last step before the launch. */
class Index_AppearanceController extends W_Controller {

    public function action_edit() {
        XG_SecurityHelper::redirectIfNotAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Index_AppearanceHelper::save(null, $_POST);
            NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
            $url = $this->_buildUrl('appearance', 'edit');
            // Someone who chooses a theme wants to see it before going on
            $this->redirectTo(isset($_POST['theme']) ? $url : Index_SetupHelper::finish('Appearance', $url));
            return;
        }
        $this->isSetup = Index_SetupHelper::isActive();
    }

    /** Shows a page with examples of everything that has a color, for the preview. */
    public function action_preview() {
        if (! $this->_user->isLoggedIn()) { return $this->renderNothing(); }
        $this->user = isset($_GET['user']) ? User::load((string) $_GET['user']) : null;
        $this->profile = $this->_user;
    }
}
