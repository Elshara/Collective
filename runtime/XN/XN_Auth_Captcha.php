<?php
/**
 * Keeps programs from signing up.
 *
 * Without configuration it uses checks that people do not notice: a field that only programs fill in, a
 * minimum time, and a value that the browser has to work out. If the owner has entered keys for Cloudflare
 * Turnstile, hCaptcha or Google reCAPTCHA in the settings, that service is asked as well.
 */
class XN_Auth_Captcha {

    /** Script, class name of the box, field with the answer, and address for checking it. */
    const SERVICES = array(
        'turnstile' => array('https://challenges.cloudflare.com/turnstile/v0/api.js', 'cf-turnstile', 'cf-turnstile-response', 'https://challenges.cloudflare.com/turnstile/v0/siteverify'),
        'hcaptcha' => array('https://js.hcaptcha.com/1/api.js', 'h-captcha', 'h-captcha-response', 'https://api.hcaptcha.com/siteverify'),
        'recaptcha' => array('https://www.google.com/recaptcha/api.js', 'g-recaptcha', 'g-recaptcha-response', 'https://www.google.com/recaptcha/api/siteverify'));

    const SHORTEST_TIME = 3;
    const LONGEST_TIME = 14400;

    public $token;
    public $value = null;

    public static function create($token = null) {
        $captcha = new XN_Auth_Captcha();
        if ($token === null) {
            $data = time() . '.' . Collective_Crypto::token(9);
            $token = $data . '.' . Collective_Crypto::sign($data, 'captcha');
        }
        $captcha->token = (string) $token;
        return $captcha;
    }

    /** Returns the HTML to put into the form. */
    public function html() {
        $service = self::SERVICES[Collective_Config::get('captcha.service', '')] ?? null;
        $token = xnhtmlentities($this->token);
        $html = '<input type="hidden" name="captchaToken" value="' . $token . '" />'
                . '<input type="hidden" name="captchaValue" value="" />'
                . '<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave this empty <input type="text" name="homepage" value="" tabindex="-1" autocomplete="off" /></label></div>'
                . '<script type="text/javascript">(function(){var t=' . json_encode($this->token, JSON_HEX_TAG) . ',h=2166136261,i,r;for(r=0;r<' . self::ROUNDS . ';r++)for(i=0;i<t.length;i++){h^=t.charCodeAt(i);h=Math.imul(h,16777619)>>>0}'
                . 'var f=document.getElementsByName("captchaValue");f[f.length-1].value=String(h)})()</script>'
                . '<noscript><p class="errordesc">' . xg_html('FORM_NEEDS_JAVASCRIPT') . '</p></noscript>';
        if ($service) { $html .= '<div class="' . $service[1] . '" data-sitekey="' . xnhtmlentities(Collective_Config::get('captcha.site_key')) . '"></div><script src="' . $service[0] . '" async defer></script>'; }
        return $html;
    }

    const ROUNDS = 40;

    private static function answer(string $token): string {
        $hash = 2166136261;
        for ($round = 0; $round < self::ROUNDS; $round++) {
            for ($i = 0; $i < strlen($token); $i++) { $hash = (($hash ^ ord($token[$i])) * 16777619) & 0xffffffff; }
        }
        return (string) $hash;
    }

    /** Whether a person, rather than a program, seems to have filled in the form. */
    public function isSolved(): bool {
        $parts = explode('.', $this->token);
        if (count($parts) !== 3 || ! Collective_Crypto::verify("$parts[0].$parts[1]", 'captcha', $parts[2])) { return false; }
        $age = time() - (int) $parts[0];
        if ($age < self::SHORTEST_TIME || $age > self::LONGEST_TIME) { return false; }
        if (! hash_equals(self::answer($this->token), (string) $this->value) || (string) ($_POST['homepage'] ?? '') !== '') { return false; }
        if (Collective_Session::tooMany('captcha', $this->token, 1, self::LONGEST_TIME)) { return false; } // used already
        $name = Collective_Config::get('captcha.service', '');
        if (isset(self::SERVICES[$name])) {
            $reply = Collective_Http::fetch(self::SERVICES[$name][3], array('method' => 'POST', 'headers' => array('Content-Type' => 'application/x-www-form-urlencoded'),
                    'body' => http_build_query(array('secret' => Collective_Config::get('captcha.secret'), 'response' => (string) ($_POST[self::SERVICES[$name][2]] ?? '')))));
            $result = json_decode($reply['body'], true);
            if (empty($result['success'])) { return false; }
        }
        Collective_Session::recordAttempt('captcha', $this->token);
        return true;
    }
}
