<?php

/**
 * The version of the program, and the creation of features' instances.
 */
class XG_Version {

    /**
     * Returns the version of the program. Data is adapted to new versions by Collective_Front::upgrade().
     */
    public static function currentCodeVersion() {
        return COLLECTIVE_VERSION;
    }

    /**
     *  Create an instance of a mozzle if one doesn't already exist.
     *
     * @param $name Name of the instance
     * @param $root Name of the widget
     * @param $extraConfigXml  Extra XML to insert into the <config> section
     * @param $isFirstOrder  whether it is offered on the Add Features page
     * @param $isPermanent
     * @param $isEnabledDefault
     */
    public static function createNewInstance($name, $root = null, $extraConfigXml = '', $isFirstOrder = 1, $isPermanent = 0, $isEnabledDefault = 0) {
        if (is_null($root)) { $root = $name; }
        XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
        $moduleInfo = XG_ModuleHelper::getAllModules();
        if (isset($moduleInfo[$name])) { return; }
        //  Find a free instance ID
        $takenIds = array();
        foreach ($moduleInfo as $module) { $takenIds[$module->id] = TRUE; }
        for ($id = 47; isset($takenIds[$id]); $id++) { }
        $title = xg_xmlentities(ucwords($name));
        W_WidgetApp::createInstance($name, '<?xml version="1.0"?>
<widget id="' . $id . '" root="' . $root . '">
    <name>' . $name . '</name>
    <config>
        <version type="string" checkState="true">0.1</version>
        <title>' . $title . '</title>
        <displayName>' . $title . '</displayName>
        <description></description>
        <isMozzle type="number">1</isMozzle>
        <isFirstOrderFeature type="number">' . (int) $isFirstOrder . '</isFirstOrderFeature>
        <isPermanent type="number">' . (int) $isPermanent . '</isPermanent>
        <isEnabledDefault type="number">' . (int) $isEnabledDefault . '</isEnabledDefault>
        ' . $extraConfigXml . '
    </config>
</widget>', '<?xml version="1.0"?>
<widget>
    <privateConfig>
        <isEnabled/>
    </privateConfig>
</widget>');
    }

    /**
     * Removes an instance and its settings.
     *
     * @param   $name   string  Name of the mozzle to remove.
     */
    public static function removeInstance($name) {
        W_WidgetApp::deleteInstance($name);
    }

    /**
     * Chooses the colors of badges and players that members put on other websites, based on the theme.
     *
     * @param force Overwrite the owner's choice
     */
    public static function createBadgeAndPlayerConfig($force = false) {
        $widget = W_Cache::getWidget('main');
        if (!$force) {
            foreach ($widget->privateConfig as $key => $value) {
                if ((mb_substr($key, 0, 7) == 'embeds_') && mb_strlen((string) $value)) { return; }
            }
        }
        $widget->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
        Index_AppearanceHelper::getAppearanceSettings(NULL, $themeColors, $themeImagePaths);
        $color = preg_match('/^[0-9a-f]{6}$/i', (string) $themeColors['ningbarColor']) ? $themeColors['ningbarColor'] : '3F484B';
        list($red, $green, $blue) = array_map('hexdec', str_split($color, 2));
        XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
        XG_EmbeddableHelper::setEmbedCustomization(array(
                'embeds_backgroundColor' => $color,
                'embeds_displayNameInPlayer' => 'Y',
                'embeds_networkNameColor' => ($red + $green + $blue) / 3 > 150 ? '333333' : 'EEEEEE',
                'embeds_badgeLogoImageUrl' => ''));
    }

    /**
     * Adds the version of a script, style sheet or picture to its URL, so that browsers load it again after it has changed.
     *
     * @param $url string  the URL to which to append the version
     * @return string  the URL with the version, e.g., http://example.org/xn_resources/a.css?v=t81g2p
     */
    public static function addVersionParameter($url) {
        return Collective_Styles::versioned((string) $url);
    }

    /** Does the same as addVersionParameter(). */
    public static function addXnVersionParameter($url) {
        return Collective_Styles::versioned((string) $url);
    }
}
