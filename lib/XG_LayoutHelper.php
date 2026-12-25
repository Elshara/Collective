<?php

XG_App::includeFileOnce('/lib/XG_Embed.php');
XG_App::includeFileOnce('/lib/XG_LangHelper.php');
XG_App::includeFileOnce('/lib/XG_LayoutEditHelper.php');

/**
 * Useful functions for HTML output for layouts
 *
 * @see XG_Layout
 */
class XG_LayoutHelper {

    // the index position of the sidebar in a layout when querying for //column
    const LAYOUT_SIDEBAR_INDEX_POSITION = 3;

    // list of embed actions that are non-cacheable
    protected static $nonCacheableEmbedActions = array('embed1you');

    /**
     * Outputs the HTML for the specified layout.
     *
     * @param $xgLayout		XG_Layout	The layout to render.
     * @param $controller W_Controller  The current controller, specifying layoutName and layoutType
     */
    public static function renderLayout($xgLayout, $controller) {
        // TODO: Pass $xgLayout around instead of $controller
        $xgLayout = XG_LayoutHelper::updateSidebarIfNecessary($xgLayout);
        $xgLayout = XG_LayoutHelper::removeGadgetsEmbeds($xgLayout); // gadgets is an obsolete mozzle, remove any traces of it
        $layout = $xgLayout->getLayout()->documentElement;
        if ($layout) {
            foreach ($layout->childNodes as $colgroup) {
                if ($colgroup instanceof DOMElement) {
                    self::renderElement($colgroup, $controller, $xgLayout);
                }
            }
        }
    }

    private static function getSidebarEmbedElements(W_Controller $controller) {
        if (! XG_App::appIsLaunched()) { return array(); }

        $controller->app = XN_Application::load();

        $controller->enabledModules = XG_ModuleHelper::getEnabledModules();
        $controller->disabledModules = XG_ModuleHelper::getDisabledModules();

        $xgLayout = XG_Layout::load('index');
        $layout = $xgLayout->getLayout();

        $xpath = new DOMXPath($layout);

        //  Use the contents of the 'layout' element within the document
        $controller->layout = $xgLayout->getLayout()->documentElement;
        $controller->layoutName = $xgLayout->getName();
        $controller->layoutType = $xgLayout->getType();

        $nodeList = $xpath->query('/layout/colgroup/column[2]');
        return array($nodeList->item(0)->childNodes, $xgLayout);
    }

    public static function renderNonCacheableSidebarEmbeds(W_Controller $controller) {
        list ($elements, $xgLayout) = self::getSidebarEmbedElements($controller);
        foreach ($elements ?: array() as $element) {
            if (in_array($element->getAttribute('action'), self::$nonCacheableEmbedActions)) {
                self::renderElement($element, $controller, $xgLayout);
            }
        }
    }

    /**
     * Outputs the HTML for modules in the sidebar.
     *
     * What is in the sidebar is determined by reading the PageLayout object's XML.
     *
     * @param	W_Controller    $controller	Current controller.
     * @param   boolean         $sitewide       Render the sitewide modules if true; non-sitewide if false
     * @return 					void
     */
    public static function renderSidebarEmbeds(W_Controller $controller, $sitewide = true) {
        list ($elements, $xgLayout) = self::getSidebarEmbedElements($controller);
        foreach ($elements ?: array() as $element) {
            // render only selected (sitewide/non-sitewide) non-cacheable embed actions (BAZ-8304) [ywh 2008-07-15]
            if ((($element->getAttribute('sitewide') == '1') === $sitewide) &&
                ! in_array($element->getAttribute('action'), self::$nonCacheableEmbedActions)) {
                self::renderElement($element, $controller, $xgLayout);
            }
        }
    }

    /**
     * Read the supplied layout and check if it contains an old style sidebar of the form:
     *
     * <module widgetName="main" action="sidebar" embedInstanceId="1"/>
     *
     * If so, replace it with a module element for You.
     *
     * This function exists to ensure the backwards compatibility of old format PageLayout XML
     * now that we store sidebar modules (both permanent and moveable) in the XML as well as
     * main page items instead of just a single "sidebar" module.
     *
     * In the past we did not store the sidebar for the whole site in the index PageLayout object in
     * the content store.  Just the items to appear on the main page.  Sidebar items were
     * hardcoded.  To preserve the layouts of those networks that were created before v1.11
     * we check here for the presence of the old sidebar module.  If it is there we  update the XML
     * for the sidebar in the PageLayout object in the content store with the items that were
     * previously hardcoded.  This change only affects the homepage PageLayout ('index').
     * Other page layouts for My Page or Groups still call action_sidebar which (eventually)
     * renders the main page's sitewide sidebar modules.
     *
     * This function is also piggybacked to add the Activity dashboard widget to the top of the
     * center column on every homepage because it is being released at the same time.  If we
     * need to do this kind of thing again we will have to introduce versioning similar to that
     * on user pages.
     *
     * @param	$xgLayout	XG_Layout	XG_Layout that contains the site-wide sidebar.
     * @return  XG_Layout			The supplied layout if no changes are required.  The newly modified layout if changes have been made.
     */
    public static function updateSidebarIfNecessary($xgLayout) {
        // do not perform this check non non-homepage layouts
        if ($xgLayout->getName() !== 'index') {
            return $xgLayout;
        }

        // check if the main/sidebar exists in the layout
        $layoutXml = $xgLayout->getLayout();
        if (! self::hasEmbed($layoutXml, 'main', 'sidebar')) {
            return $xgLayout;
        }

        $sidebarModulePath = '/layout/colgroup/column[2]/module';
        $added = 0;
        foreach (array('embed1you') as $embedAction) {
            if (! self::hasEmbed($layoutXml, 'main', $embedAction)) {
                if ($xgLayout->insertModule('main', $embedAction, $sidebarModulePath, array('sitewide' => true))) {
                    $added++;
                } else {
                    error_log('updateSidebarIfNecessary; could not add missing sidebar module [' . $embedAction . ']');
                }
            }
        }
        if ($added > 0) {
            error_log('updateSidebarIfNecessary; added ' . $added . ' missing sidebar modules');
        }

        // add activity module
        if (! self::hasEmbed($layoutXml, 'activity', 'embed2')) {
            if (! $xgLayout->insertModule('activity', 'embed2', '/layout/colgroup/column/colgroup/column[2]/module', NULL)) {
                error_log("could not add activity dashboard");
            }
        }

        // remove sidebar module from XML
        $xgLayout->removeElement($sidebarModulePath . "[@action='sidebar']");
        $xgLayout = null; // Force save by calling XG_Layout's destructor. TODO Should actually add a save method to xg_layout to make this explicit.

        return XG_Layout::load('index');
    }

    /**
     * Adds the Welcome module to the homepage layout, if it is missing.
     *
     * @param $xgLayout XG_Layout  the homepage layout
     * @return integer  the embedInstanceId of the new module
     */
    public static function addWelcomeBoxIfNecessary($xgLayout) {
        return $xgLayout->addModuleOnce('main', 'embed2welcome', '/layout/colgroup/column/colgroup/column[2]');
    }
    
    /**
     * Removes any gadgets embed from the layout XML, if present.
     *
     * @param   $xgLayout   XG_Layout   The layout to alter.
     * @return              XG_Layout   The altered layout.
     */
    public static function removeGadgetsEmbeds($xgLayout) {
        $xpathQuery = "//module[@widgetName='gadgets']";
        $nodeList = $xgLayout->query($xpathQuery);
        for ($i = 0; $i < $nodeList->length; $i++) {
            $xgLayout->removeElement($xpathQuery);
        }
        return $xgLayout;
    }

    /**
     * Outputs the HTML for the specified module
     *
     * @param $element DOMElement  the module element
     * @param $controller W_Controller  the current controller, specifying layoutName and layoutType
     * @param $layoutName string The name that, with the type,
     *      uniquely identifies a layout instance, e.g., 'index', or the content ID of a User object
     * @param $layoutType string  optional layout type. 'homepage' is the default and
     *      is the front page layout. 'profiles' is the layout for a user profile page.
     * @param $xgLayout XG_Layout  The layout being rendered.
     */
    private static function renderModule(DOMElement $element, $controller, $layoutName, $layoutType, $xgLayout) {
        $widgetName = $element->getAttribute('widgetName');
        $action = $element->getAttribute('action');

        // prevent explicit rendering of the sidebar via layout (BAZ-9647) [ywh 2008-09-09]
        if (($widgetName === 'main') && ($action === 'sidebar')) {
            return;
        }

        $embedInstanceId = $element->getAttribute('embedInstanceId');
        $isActive = $element->getAttribute('isActive');
        /* Do not show "normal" embeds in the sidebar when not signed in to a private network BAZ-4433 [2007-09-14 bakert] */
        $alwaysShow = array('embed1you');
        $hidingPage = (XG_LangHelper::endsWith($_SERVER['SCRIPT_URI'], '/notAllowed') || XG_LangHelper::endsWith($_SERVER['SCRIPT_URI'], '/banned'));
        if ($hidingPage && ! in_array($action, $alwaysShow)) { return; }
        $actionArgs = array('maxEmbedWidth' => $xgLayout->getMaxEmbedWidth($element->parentNode), 'embed' => new XG_Embed($embedInstanceId, $layoutType, $layoutName));
        // Three cases: enabled module, disabled module, permanent module [Jon Aquino 2006-11-18]
        // some group modules now have an isActive attribute, so ensure that it's not set to 0
        if (array_key_exists($widgetName, (array) $controller->disabledModules) && ! $element->getAttribute('forceDisplay')) {
            return;
        }
        if ($widgetName === 'profiles' && $xgLayout->getType() === 'homepage' && strpos($action, 'blogposts') !== false && ! W_Cache::getWidget('profiles')->config['showBlogsTab']) {
            return;
        }
        $level = ob_get_level();
        ob_start();
        try {
            $widget = W_Cache::getWidget($widgetName);
            if ($widget && $widget->controllerHasAction('embed', $action) && $isActive != '0') {
                // $actionArgs within an array makes one argument with named parts
                $widget->dispatch('embed', $action, array($actionArgs));
            }
            ob_end_flush();
        } catch (Throwable $e) {
            // The rest of the page does not depend on this box, so leave the box out
            while (ob_get_level() > $level) { ob_end_clean(); }
            error_log("Box $widgetName/$action not shown: " . $e->getMessage() . "\n" . $e->getTraceAsString());
        }
    }

    /** Name of the class containing the renderModule function; overridden by the unit tests. */
    protected static $renderModuleClass = 'XG_LayoutHelper';

    /**
     * Outputs the HTML for the specified element
     *
     * @param $element DOMElement  the element (of type "module", "column", or "colgroup")
     * @param $controller W_Controller  the current controller, specifying layoutName and layoutType
     * @param $xgLayout XG_Layout  The layout being rendered.
     */
    private static function renderElement($element, $controller, $xgLayout) {
        switch ($element->tagName) {
            case 'module':
                call_user_func(array(self::$renderModuleClass, 'renderModule'), $element, $controller, $controller->layoutName, $controller->layoutType, $xgLayout);
                break;
            case 'column':
                self::renderColumn($element, $controller, $xgLayout, XG_Layout::getColumnIndexInLayout($element, $xgLayout) === self::LAYOUT_SIDEBAR_INDEX_POSITION);
                break;
            case 'colgroup':
                self::renderContainer($element, $controller, $xgLayout);
                break;
        }
    }

    /**
     * Outputs the HTML for the specified container
     *
     * @param $element DOMElement  the container element (e.g., of type "colgroup")
     * @param $controller W_Controller  the current controller, specifying layoutName and layoutType
     * @param $xgLayout XG_Layout  The layout being rendered.
     */
    private static function renderContainer(DOMElement $element, $controller, $xgLayout) {
        echo '<div ';
        $classes = array('xg_' . $element->tagName);
        if (!$element->previousSibling) {
            $classes[] = 'first-child';
        }
        if (!$element->nextSibling) {
            $classes[] = 'last-child';
        }
        echo " class='" . join(' ', $classes) . "'>\n";
        $children = $element->childNodes;
        foreach ($children as $child) {
            self::renderElement($child, $controller, $xgLayout);
        }
        echo "</div>\n";
    }

    /**
     * Outputs the HTML for the specified column
     *
     * @param $element DOMElement  the column element
     * @param $controller W_Controller  the current controller, specifying layoutName and layoutType
     * @param $xgLayout XG_Layout  The layout being rendered.
     * @param $isSidebar boolean  is the column to be rendered the sidebar?
     */
    private static function renderColumn(DOMElement $element, $controller, $xgLayout, $isSidebar = false) {
        // TODO: Eliminate group-specific logic. Actually, the groups homepage
        // shouldn't use XG_Layout. [Jon Aquino 2008-02-29]
        if ($controller->layoutType == 'groups') {
            $colWidth = $element->getAttribute('width');
            $spanWidth = $colWidth * 4;
            echo '<div ';
            $classes = array('xg_span-' . $spanWidth, 'xg_column');
            // TODO: currently the first inner column should get at 'first-child', but doesn't
            // because the previousSibling test finds the preceeding module on group detail pages
            if (!$element->previousSibling) {
                $classes[] = 'first-child';
            }
            if (!$element->nextSibling && $element->previousSibling) {
                $classes[] = 'last-child';
            }
            echo " class='" . join(' ', $classes) . "'>\n";
            if (! $isSidebar) {
                $children = $element->childNodes;
                foreach ($children as $child) {
                    self::renderElement($child, $controller, $xgLayout);
                }
            } else {
                xg_sidebar($controller, $controller->isProfilePage, $controller->isMemberProfilePage);
            }
        } else {
            $maxEmbedWidth = $xgLayout->getMaxEmbedWidth($element);
            $colWidth = $element->getAttribute('width');
            echo '<div _maxEmbedWidth="' . $maxEmbedWidth . '" _columnCount="' . $colWidth . '" ';
            $classes = array('xg_' . $colWidth . 'col');
            if (!$element->previousSibling) {
                $classes[] = 'first-child';
            }
            if (!$element->nextSibling) {
                $classes[] = 'last-child';
            }
            //TODO: This is quite a hacky way to get the column IDs in there.  [Thomas David Baker 2008-05-14]
            if (in_array('xg_1col', $classes) && in_array('first-child', $classes)) {
                echo ' id="xg_layout_column_1"';
            }
            //TODO: This is quite a hacky way to get the column IDs in there.  [Thomas David Baker 2008-05-14]
            if (in_array('xg_2col', $classes)) {
                echo ' id="xg_layout_column_2"';
            }
            echo " class='" . join(' ', $classes) . "'>\n";
            if (! $isSidebar) {
                $children = $element->childNodes;
                foreach ($children as $child) {
                    self::renderElement($child, $controller, $xgLayout);
                }
            } else {
                xg_sidebar($controller, $controller->isProfilePage, $controller->isMemberProfilePage);
            }
        }
        echo "&nbsp;";  // placeholder to enforce width
        echo "</div>\n";
    }

    /**
     * Finds the attributes of module elements
     *
     * @param $element DOMElement  the root node to search
     * @param $attributes  array  array to which to add  the names and values
     *     of the attributes of $element (if it is of type "module") and its child module elements
     */
    public static function getAttributes($element, &$attributes) {
        if ($element->tagName == 'module') {
            $embed = array();
            $attrList = $element->attributes;
            if ($attrList) {
                $i = 0;
                while ($item = $attrList->item($i)) {
                    $embed[$item->name] = $item->value;
                    $i++;
                }
            }
            $attributes[$element->getAttribute('embedInstanceId')] = $embed;
        }
        else {
            foreach ($element->childNodes as $child) {
                self::getAttributes($child, $attributes);
            }
        }
    }

    /**
     * Returns the names of the widgets represented in the given layout.
     *
     * @param $domDocument DOMDocument  the layout
     * @return array  widget names, e.g., photos
     */
    public static function widgetNamesInLayout($domDocument) {
        $xpath = new DOMXPath($domDocument);
        $widgetNames = array();
        $widgetNodes = $xpath->query('//module');
        for ($n = 0; $n < $widgetNodes->length; $n++) {
            $widgetNames[] = $widgetNodes->item($n)->getAttribute('widgetName');
        }
        return array_unique($widgetNames);
    }

    /**
     * check the specified layout for presence of the specified embed
     *
     * @param layout DOMDocument  the layout to check
     * @param widgetName string  the embed's widget name
     * @param action string|Array  the action or actions to search for
     *
     * @return boolean  true if the embed is present; false if it's not present
     */
    public static function hasEmbed($layout, $widgetName, $action = array()) {
        $xpath = new DOMXPath($layout);
        if (! is_array($action)) { $action = array($action); }
        $query = "//module[(@action='" . implode("' or @action='", $action) . "') and @widgetName='" . $widgetName . "']";
        $nodeList = $xpath->query($query);
        return $nodeList->length > 0;
    }

}
