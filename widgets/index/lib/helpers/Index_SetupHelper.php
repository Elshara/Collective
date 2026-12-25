<?php

/**
 * The steps that lead from the installation to the opening of the network: its description, its features and its
 * appearance. They are the same pages that change these things later; only their buttons differ.
 */
class Index_SetupHelper {

    /** Returns whether the network has not been opened yet. */
    public static function isActive() {
        return ! XG_App::appIsLaunched();
    }

    /**
     * Returns the buttons at the end of the form: Save and Cancel; before the launch Next, Launch and Back.
     *
     * @return string  HTML
     */
    public static function buttons() {
        if (! self::isActive()) {
            return '<p class="buttongroup"><input type="submit" class="button button-primary" value="' . xg_html('SAVE') . '"> <a class="button" href="'
                    . xnhtmlentities(W_Cache::getWidget('main')->buildUrl('admin', 'manage')) . '">' . xg_html('CANCEL') . '</a></p>';
        }
        $back = XG_App::getPreviousStepUrl();
        return '<p class="buttongroup">'
                . (XG_App::getNextStepUrl() ? '<button type="submit" class="button button-primary" name="next" value="step">' . xg_html('NEXT') . '</button>'
                        . '<button type="submit" class="button" name="next" value="launch">' . xg_html('LAUNCH_NOW') . '</button>'
                        : '<button type="submit" class="button button-primary" name="next" value="launch">' . xg_html('LAUNCH_NOW') . '</button>')
                . ($back ? '<a class="button right" href="' . xnhtmlentities($back) . '">' . xg_html('BACK') . '</a>' : '') . '</p>';
    }

    /**
     * Call this after the form has been saved.
     *
     * @param $step string  name of the step; see XG_App::getPrelaunchSteps()
     * @param $url string  address of the page
     * @return string  the page to go to
     */
    public static function finish($step, $url) {
        if (! self::isActive()) { return XG_HttpHelper::addParameter($url, 'saved', 1); }
        XG_App::markStepCompleted($step);
        $next = XG_App::getNextStepUrl();
        if ($next && ($_POST['next'] ?? '') !== 'launch') { return $next; }
        XG_SecurityHelper::redirectIfNotOwner();
        XG_App::launchApp();
        return '/';
    }
}
