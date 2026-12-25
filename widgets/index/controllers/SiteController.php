<?php
/**
 * The owner's pages about how the network runs, how others find it, and which rules apply.
 */
class Index_SiteController extends W_Controller {

    protected function _before() {
        XG_SecurityHelper::redirectIfNotOwner();
    }

    /**
     * Shows and changes how search engines and social networks present the network.
     */
    public function action_seo() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->error = Index_SeoHelper::save($_POST);
            if (! $this->error) {
                NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
                $this->redirectTo('seo', 'site', array('saved' => 1));
                return;
            }
        }
        $setting = function ($name, $default = '') { return is_string($_POST[$name] ?? null) ? $_POST[$name] : (string) Collective_Settings::get("seo.$name", $default); };
        $this->values = array();
        foreach (array_merge(array('twitter', 'same_as', 'robots'), array_keys(Collective_Seo::VERIFICATIONS)) as $name) { $this->values[$name] = $setting($name); }
        $this->isVisible = ($_POST['visible'] ?? (Collective_Settings::get('seo.hidden', 'N') === 'Y' ? 'N' : 'Y')) !== 'N';
        $this->allowsTraining = $setting('ai_training', 'Y') !== 'N';
        $this->usesIndexNow = $setting('indexnow', 'Y') !== 'N';
        $this->picture = Collective_Settings::get('seo.image', '') ?: null;
        if (is_string($_POST['redirects'] ?? null)) {
            $this->redirects = $_POST['redirects'];
        } else {
            $this->redirects = '';
            foreach (Collective_Seo::redirects() as $old => $new) { $this->redirects .= "$old $new\n"; }
        }
        $this->checks = Index_SeoHelper::checks();
        $this->appName = XN_Application::load()->name;
        $this->tagline = (string) $this->_widget->config['tagline'];
        $this->description = (string) XG_MetatagHelper::networkDescription();
    }

    /**
     * Shows how the installation is doing, and changes how it sends e-mail and does background work.
     *
     * Expected POST variables: section - which part of the page has been sent; test - whether to send an e-mail to try the settings
     */
    public function action_system() {
        $this->errors = array();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $section = (string) $_POST['section'];
            switch ($section) {
                case 'mail':
                    $this->errors['mail'] = Index_SystemHelper::saveMail($_POST) ?: (empty($_POST['test']) ? null : $this->sendTest());
                    break;
                case 'signup':
                    $this->errors['signup'] = Index_SystemHelper::saveCaptcha($_POST);
                    break;
                case 'uploads':
                    Collective_Config::save(array('max_upload_mb' => max(1, min(20000, (int) $_POST['max_upload_mb'] ?: 512))));
                    break;
                case 'work':
                    Collective_Jobs::testLoopback();
                    Collective_Jobs::run(15, false);
                    break;
                case 'log':
                    Index_SystemHelper::emptyLog();
                    break;
                case 'cache':
                    NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
                    if (function_exists('opcache_reset')) { @opcache_reset(); }
                    break;
                default:
                    throw new Exception('Unknown section');
            }
            if (empty($this->errors[$section])) {
                $notice = $section === 'mail' && ! empty($_POST['test']) ? xg_text('TEST_EMAIL_SENT_TO_X', $this->_user->email) : ($section === 'work' ? xg_text('WAITING_WORK_IS_DONE') : null);
                if ($notice) { XG_ActionHelper::notice($notice); }
                header('Location: ' . $this->_buildUrl('site', 'system', $notice ? array() : array('saved' => 1)) . "#$section");
                return;
            }
        }
        $mail = Collective_Config::get('mail', array()) + array('transport' => 'mail', 'host' => '', 'port' => 587, 'secure' => 'tls', 'user' => '', 'password' => '', 'from' => '', 'per_hour' => 200);
        $this->hasPassword = $mail['password'] !== '';
        unset($mail['password']);
        $this->mail = ($_POST['section'] ?? '') === 'mail' ? array_intersect_key(array_filter($_POST, 'is_string'), $mail) + $mail : $mail;
        $this->mailFooter = (string) Collective_Settings::get('mail.footer', '');
        $this->sender = Collective_Mailer::sender();
        $this->mailError = Collective_Settings::get('mail.last_error');
        $this->mailsWaiting = Collective_Mailer::waiting();
        $this->captcha = array('service' => (string) Collective_Config::get('captcha.service', ''), 'site_key' => (string) Collective_Config::get('captcha.site_key', ''));
        $this->hasCaptchaSecret = (string) Collective_Config::get('captcha.secret', '') !== '';
        $this->lastRun = (int) Collective_Settings::get('jobs.last_run', 0);
        $this->jobsWaiting = (int) Collective_Db::value('SELECT COUNT(*) FROM {job} WHERE run_after <= ?', array(time()));
        $this->backgroundWork = Index_SystemHelper::backgroundWork();
        $this->largestUpload = (int) (Collective_Uploads::largestFile() / 1048576);
        $this->facts = Index_SystemHelper::facts();
        $this->log = Index_SystemHelper::logTail();
    }

    /** Sends an e-mail to the owner at once. @return string|null  why it did not work, or null */
    private function sendTest() {
        $app = XN_Application::load()->name;
        return Collective_Mailer::sendNow(Collective_Mailer::format(xg_username($this->_user), $this->_user->email), xg_text('TEST_EMAIL_FROM_X', $app), xg_text('TEST_EMAIL_TEXT', $app, Collective_Request::origin()));
    }

    /**
     * Shows and changes the terms of service and the privacy policy.
     */
    public function action_policies() {
        $this->policies = array('termsOfService' => array(xg_text('TERMS_OF_SERVICE'), '/terms'), 'privacyPolicy' => array(xg_text('PRIVACY_POLICY'), '/privacy'));
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($this->policies as $name => $policy) {
                if (! is_string($_POST[$name] ?? null)) { continue; }
                $html = trim(Collective_Html::clean($_POST[$name]));
                // As long as the general text has not been changed, later versions of it are used, too
                $isGeneral = ! empty($_POST["{$name}_general"]) || $html === '' || Collective_Text::fromHtml($html) === Collective_Text::fromHtml(Index_AuthorizationHelper::generalPolicyHtml($name));
                $this->_widget->setPlugin($name, $isGeneral ? null : $html);
            }
            NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
            $this->redirectTo('policies', 'site', array('saved' => 1));
            return;
        }
        $this->texts = $this->isGeneral = array();
        foreach ($this->policies as $name => $policy) {
            $this->texts[$name] = Index_AuthorizationHelper::policyHtml($name);
            $this->isGeneral[$name] = $this->_widget->getPlugin($name) === null;
        }
    }
}
