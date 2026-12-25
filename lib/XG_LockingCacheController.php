<?php
/** $Id: class.php 3530 2006-08-15 14:48:07Z andrew $
 *
 *  Extension of the NF_Controller caching
 *
 **/
class XG_LockingCacheController extends XG_BrowserAwareController {

    /**
     * Sets the action caching. When the cached output is about to expire, one request
     * renews it while the others still get the old output.
     *
     * @param $method		string		Pass __METHOD__ and save us from calling debug_backtrace()
     * @param $cacheKey		string		Cache key
     * @param $expire		int			Cache expiration in seconds
     */
    protected function setLockingCaching($method, $cacheKey, $expire = 86400) {
        if (isset($_GET['xn_debug'])) { //  If xn_debug is on we don't want to cache the output
            return;
        }
        list($class, $function) = explode('::', $method);
        $key = $this->_cacheKey($class, $function, array($cacheKey));
        $output = XN_Cache::get($key, intval($expire * 1.1));
        if (is_array($output)) {
            XG_App::includeFileOnce('/lib/XG_LockHelper.php');
            // The lock is released automatically at the end of the request
            if (time() - $output['time'] < $expire * 0.9 || ! XG_LockHelper::lock("$key:lock", 0)) { $this->_showCached($output); }
        }
        $this->_disposition = array('_doRender', mb_substr($function, mb_strlen('action_')), $this->_controllerToUrl($class),
                array(self::CACHE_AT_LOCATION => array($key, NULL)));
    }
}
