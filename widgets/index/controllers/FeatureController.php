<?php
XG_App::includeFileOnce('/lib/XG_LangHelper.php');
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_FeatureHelper.php');
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_ManageHelper.php');

/** Chooses the features of the network, and arranges the main page. This is also a step before the launch. */
class Index_FeatureController extends W_Controller {

    protected function _before() {
        XG_SecurityHelper::redirectIfNotAdmin();
    }

    /**
     * Shows and saves the form.
     *
     * Expected POST variables:
     *     features - name of the widget => Y or N
     *     items - the modules, in their order; see Index_FeatureHelper::saveModules()
     *     places - the place of each module
     *     iteration - number of the layout that was shown
     *     move - see XG_ArrangeHelper
     */
    public function action_add() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            list($items, $places) = XG_ArrangeHelper::read();
            Index_FeatureHelper::setFeatures(array_filter((array) ($_POST['features'] ?? array()), 'is_string'));
            if (Index_FeatureHelper::saveModules($items, $places, $_POST['iteration'] ?? 0)) {
                $url = $this->_buildUrl('feature', 'add');
                $this->redirectTo(isset($_POST['move']) ? "$url#layout" : Index_SetupHelper::finish('Features', $url));
                return;
            }
            $this->error = xg_text('LAYOUT_CHANGED_MEANWHILE');
        }
        // Otherwise the Back button might show an arrangement that is no longer current
        XG_LangHelper::browserNeverCache();
        $this->features = Index_FeatureHelper::features();
        $this->modules = Index_FeatureHelper::modules();
        $this->iteration = Index_FeatureHelper::iteration();
        $this->isSetup = Index_SetupHelper::isActive();
    }

}
