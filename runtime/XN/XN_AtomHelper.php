<?php
/** What remains of the platform's web services: host names, and reading the answer of XN_REST::post('/content...'). */
class XN_AtomHelper {

    /** Ning gave each network a subdomain. Here the network has a domain of its own, so nothing is appended. */
    public static $DOMAIN_SUFFIX = '';
    public static $EXTERNAL_PORT = '80';
    public static $EXTERNAL_SSL_PORT = '443';
    const APP_ATOM_PREFIX = '/xn/atom/1.0';

    /** Returns the host of this network. */
    public static function HOST_APP($name = null) {
        return Collective_Request::host();
    }

    /** Returns the object that XN_REST::post() has created. */
    public static function loadFromAtomFeed($xml, $class) {
        if ($class !== 'XN_Content' || ! preg_match('@<id>(\d+)</id>@', (string) $xml, $match)) { throw new XN_Exception('Unexpected answer'); }
        return XN_Content::load($match[1]);
    }
}
