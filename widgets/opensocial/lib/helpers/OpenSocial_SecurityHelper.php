<?php

class OpenSocial_SecurityHelper {

    /**
     * Default implementation of the SecureToken generator. @TODO
     */
    public static function generateSecureToken($gadget) {
      $data = array('o' => $gadget->ownerName,
            'v' => $gadget->viewerName,
            'd' => $gadget->domain,
            'u' => $gadget->appUrl,
            'm' => $gadget->index);

        $json = new NF_JSON();
        return self::getOsocEncryptedToken(OpenSocial_SecurityHelper::encrypt($json->encode($data)), $gadget->appUrl);
    }
    
    /**
     * Get final token, encoded by the core
     *
     * @param   $st     string      our security token that will be wrapped by the osoc
     * @param   $appUrl string      URI of the gadget XML
     * @return          string      final security token
     */
    public static function getOsocEncryptedToken($st, $appUrl) {
        W_Cache::getWidget('opensocial')->includeFileOnce('/lib/helpers/OpenSocial_GadgetHelper.php');
        try {
            $wrappedSt = XN_REST::post("http://" . OpenSocial_GadgetHelper::getOsocDomain() . "/xn/rest/1.0/token(url='" . rawurlencode($appUrl) . "')",
                                 $st, 'text/plain', array('X-Ning-RequestToken' => XN_REST::$SECURITY_TOKEN));
        } catch (Exception $e) {
            // OpenSocial Apps will not load in this case, but that doesn't mean we shouldn't render the page
            $wrappedSt = "";
        }
        return $wrappedSt;
    }

    /**
     * Encrypt the supplied data using the opensocial app key.
     *
     * @param   $data   String to encrypt.
     */
    public static function encrypt($data) {
        return Collective_Crypto::seal(gzdeflate($data, 9), self::appKey());
    }

    /**
     * Decrypt the supplied data and unserialize using the supplied key.
     *
     * @param   $data   String to decrypt.
     * @return          Decrypted String, or false if the data was not encrypted with this network's key.
     */
    public static function decrypt($data) {
        $decrypted = Collective_Crypto::open($data, self::appKey());
        return $decrypted === false ? false : gzinflate($decrypted);
    }

    /**
     * Get this network's security token.
     */
    public static function appKey() {
        $opensocialWidget = W_Cache::getWidget('opensocial');

        if (! mb_strlen($opensocialWidget->privateConfig['secure_token'])) {
            self::generateKey();
        }
        return pack('H*', $opensocialWidget->privateConfig['secure_token']);
    }

    /**
     * Generate a new security token.
     */
    private static function generateKey() {
        $opensocialWidget = W_Cache::getWidget('opensocial');

        // our key is just a random 32 bytes string;
        $key = random_bytes(32);

        $opensocialWidget->privateConfig['secure_token'] = bin2hex($key);
        $opensocialWidget->saveConfig();
    }
    
    /**
     * Can the current user delete review?
     *
     * @param OpenSocialAppReview $review  review that needs to be deleted
     * @return boolean  true if it can, false if it cannot.
     */
    public static function currentUserCanDeleteReview($review) {
        return XG_SecurityHelper::userIsAdmin() || $review->my->user == XN_Profile::current()->screenName;
    }
}
