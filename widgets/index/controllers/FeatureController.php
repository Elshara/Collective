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
     *     move - number of the module that is to change places with its neighbour, and the direction, e.g., 4:-1 (without scripts)
     */
    public function action_add() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $items = array_values(array_filter((array) ($_POST['items'] ?? array()), 'is_string'));
            $places = array_values(array_filter((array) ($_POST['places'] ?? array()), 'is_string'));
            if (preg_match('/^(\d+):(-?1)$/', (string) ($_POST['move'] ?? ''), $match)) { self::move($items, $places, (int) $match[1], (int) $match[2]); }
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

    /** Exchanges a module with the next one, or the previous one, at the same place. */
    private static function move(&$items, &$places, $i, $direction) {
        for ($j = $i + $direction; isset($items[$j]); $j += $direction) {
            if (($places[$j] ?? null) !== ($places[$i] ?? null)) { continue; }
            list($items[$i], $items[$j]) = array($items[$j], $items[$i]);
            return;
        }
    }
}
