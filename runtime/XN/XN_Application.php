<?php
/**
 * The network itself: its name, its owner, its icon.
 */
class XN_Application {

    const PREMIUM_RUN_OWN_ADS = 'run-own-ads';
    const PREMIUM_PRIVATE_SOURCE = 'private-source';

    /** Address of the page being shown */
    public static $CURRENT_URL = '';

    /** Property => name of the setting */
    const SETTINGS = array('name' => 'app.name', 'description' => 'app.description', 'tags' => 'app.tags', 'category' => 'app.category', 'ownerName' => 'app.owner', 'icon' => 'app.icon');

    private static $instance = null;
    private $changes = array();

    private function __construct() { }

    /** Returns the network. There is only one, whatever name is given. */
    public static function load($name = null) {
        if (! self::$instance) { self::$instance = new XN_Application(); }
        return self::$instance;
    }

    public function __get($name) {
        if (isset(self::SETTINGS[$name])) { return $this->changes[$name] ?? Collective_Settings::get(self::SETTINGS[$name]); }
        switch ($name) {
            // Identifies the network. Stays the same when it moves to another domain.
            case 'relativeUrl': return Collective_Settings::get('app.id', 'network');
            case 'categories': return array_values(array_filter(array($this->category)));
            case 'domains': return array(Collective_Request::host());
            case 'createdDate': return XN_Attribute::formatDate((int) Collective_Settings::get('app.created', time()));
            case 'publishedState': return Collective_Settings::get('app.online', 'Y');
            // The features that Ning sold separately: there are no ads but the owner's, and the files belong to the owner
            case 'premiumServices': return array(self::PREMIUM_RUN_OWN_ADS => true, self::PREMIUM_PRIVATE_SOURCE => true);
        }
        return null;
    }

    public function __isset($name) {
        return $this->__get($name) !== null;
    }

    public function __set($name, $value) {
        if ($name === 'publishedState') { Collective_Settings::set('app.online', $value === 'Y' || $value === true ? 'Y' : 'N'); return; }
        if (! isset(self::SETTINGS[$name])) { throw new XN_IllegalArgumentException("Cannot set $name"); }
        $this->changes[$name] = $value === null ? null : Collective_Text::clean(is_array($value) ? implode(', ', $value) : (string) $value);
    }

    public function save() {
        foreach ($this->changes as $name => $value) { Collective_Settings::set(self::SETTINGS[$name], $value); }
        $this->changes = array();
        return true;
    }

    /** Returns the address of the icon, scaled if it is one that the owner has uploaded. */
    public function iconUrl($width = null, $height = null) {
        $icon = $this->icon;
        if (! $icon) { return Collective_Request::origin() . '/xn_resources/instances/main/gfx/icon.svg'; }
        $parameters = array_filter(array('width' => $width, 'height' => $height));
        if (count($parameters) === 2) { $parameters['crop'] = '1:1'; }
        return $icon . ($parameters ? '?' . http_build_query($parameters) : '');
    }

    /** Makes an uploaded picture the icon of the network. */
    public function setIcon(string $data): bool {
        $file = Collective_Files::storeData($data, 'icon');
        if (strncmp($file['type'], 'image/', 6) !== 0) { Collective_Files::delete($file['token']); return false; }
        if (preg_match('@/files/[\w-]{2}/([\w-]{20,64})/@', (string) $this->icon, $match)) { Collective_Files::delete($match[1]); }
        $this->icon = Collective_Files::url($file['token'], $file['name']);
        $this->save();
        return true;
    }

    public function __serialize(): array { return array(); }

    public function __unserialize(array $data): void { }
}
