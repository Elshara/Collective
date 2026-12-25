<?php
/**
 * Dispatches requests pertaining to page modules, also known as "embeds".
 * These <div> elements typically have the "xg_embed" CSS class.
 */
class Activity_EmbedController extends W_Controller {

    protected function _before() {
        XG_App::includeFileOnce('/lib/XG_Embed.php');
        XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
    }

    public function action_embed1($args) { $this->renderEmbed($args['embed'], 1); }
    public function action_embed2($args) { $this->renderEmbed($args['embed'], 2); }
    private function renderEmbed($embed, $columnCount) {
        $appName = XN_Application::load()->name;
        if ($embed->getType() == 'homepage') {
            $this->rssTitle        = xg_text('LATEST_ACTIVITY_ON_APPNAME',$appName);
        } else {
            XG_App::includeFileOnce('/lib/XG_FullNameHelper.php');
            $this->rssTitle        = xg_text('XS_LATEST_ACTIVITY_ON_APPNAME',XG_FullNameHelper::fullName($embed->getOwnerName()),$appName);
            $embedOwnerUser     = User::load($embed->getOwnerName());
            $this->activity_off_user    = (($embedOwnerUser->my->activityNewContent=='N')&&($embedOwnerUser->my->activityNewComment=='N')&&($embedOwnerUser->my->activityProfileUpdate=='N'));
        }
        $this->setValuesUrl = $this->_buildUrl('embed', 'setValues', array('id' => $embed->getLocator()));
        $defaultItemNum = 8;
        if ($embed->get('activityNum') == null) {
            $embed->set('activityNum', $defaultItemNum);
        }

        $this->embed        = $embed;
        $this->columnCount  = $columnCount;
        ob_start();
        W_Cache::getWidget('activity')->dispatch('embed', 'moduleBodyAndFooterHtml', array('embed' => $embed, 'columnCount' => $columnCount));;
        $moduleBodyAndFooterHtml = trim(ob_get_contents());
        ob_end_clean();
        $this->moduleBodyAndFooterHtml = $moduleBodyAndFooterHtml;
        if (trim($this->moduleBodyAndFooterHtml)) {
            $this->render('embed');
        }
    }

    public function action_setValues() {
        XG_BoxHelper::save(array('activityNum' => 'count'));
    }
    public function action_moduleBodyAndFooterHtml($embed, $columnCount) {
        if ($embed->getType() == 'homepage') {
      // $this->setCaching(array($embed->get('activityNum') . '-item-' .$columnCount . '-column-homepage-activity-embed', XG_Cache::key('type', 'ActivityLogItem')));
        } else {
            $embedOwnerUser = User::load($embed->getOwnerName());
            $this->activity_off_user    = (($embedOwnerUser->my->activityNewContent=='N')&&($embedOwnerUser->my->activityNewComment=='N')&&($embedOwnerUser->my->activityProfileUpdate=='N'));
            $this->embedOwnerUser       = $embedOwnerUser;
        }
        $this->activity_off_network = ((!XG_App::logNewContent())&&(!XG_App::logNewComments())&&(!XG_App::logNewMembers())&&(!XG_App::logProfileUpdates()));
        $this->logItems = array();
        if ($embed->get('activityNum') > 0) {
            $this->_widget->includeFileOnce('/lib/helpers/Activity_LogHelper.php');
            $isProfile = $embed->getType() == 'profiles';
            $log = Activity_LogHelper::items($isProfile ? $embed->getOwnerName() : null, 0, $embed->get('activityNum'), $isProfile && $embed->isOwnedByCurrentUser());
            $this->logItems = $log['items'];
        }
        $embed->set('activityItemsCount', xg_count($this->logItems));
        $this->embed = $embed;
        // TODO: Rename fragment_moduleBodyAndFooter.php to moduleBodyAndFooterHtml.php
        // then remove this line [Jon Aquino 2007-09-04]
        $this->render('fragment_moduleBodyAndFooter');
    }
}