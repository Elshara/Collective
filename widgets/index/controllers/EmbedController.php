<?php
XG_App::includeFileOnce('/lib/XG_Embed.php');
XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
XG_App::includeFileOnce('/lib/XG_MetatagHelper.php');

/**
 * Dispatches requests pertaining to page modules, also known as "embeds".
 * These <div> elements typically have the "xg_embed" CSS class.
 */
class Index_EmbedController extends XG_BrowserAwareController {

    const DEFAULT_SIDEBAR_CACHING_TTL = 300;
    const MIN_SIDEBAR_CACHING_INTERVAL = 30;

    /**
     * Prints the start of the page: <head>, the bar at the top, the name of the network and the menu.
     *
     * @param   $highlight              string  key of the tab to highlight
     * @param   $title                  string  name of the page, or null for that of the network
     * @param   $profileThemeCssUrl     string  URL of the theme chosen by the member whose page this is
     * @param   $profileCustomCssUrl    string  URL of the CSS written by the member whose page this is
     * @param   $options                array   isMainPage: whether this is the main page of the network
     *                                          metaDescription: text or HTML for search engines and social networks. Not necessary with "about"; see xg_header()
     *                                          metaKeywords: text or HTML
     *                                          xgDivClass: CSS class of the whole page
     *                                          displayHeader: whether to show the name of the network and the menu
     *                                          hideNavigation: hides the menu
     *                                          hideNingbar: hides the bar at the top
     *                                          hideLaunchBar: hides the steps that lead to the launch of the network
     *                                          isPreview: whether the page is an example that also has to show the menu before the launch
     *                                          noHead: whether the page works without the scripts of the program
     *                                          forceDojo: whether the page needs Dojo itself
     *                                          loadJQueryUi: whether the page needs jQuery UI
     */
    public function action_header($highlight = NULL, $title = NULL, $profileThemeCssUrl = NULL, $profileCustomCssUrl = NULL, $options = NULL) {
        XG_App::includeFileOnce('/lib/XG_HtmlLayoutHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
        $options = (array) $options;
        $config = $this->_widget->config;
        $this->app = XN_Application::load();
        $isLaunched = XG_App::appIsLaunched();
        $isMainPage = (bool) $options['isMainPage'];
        $this->isMember = $this->_user->isLoggedIn() && User::isMember($this->_user);
        $this->displayBar = ! $options['hideNingbar'];
        $this->displayHeader = ($isLaunched || ! empty($options['isPreview'])) && ($options['displayHeader'] ?? true);
        $this->hideNavigation = isset($options['hideNavigation']);
        $this->displaySearch = $isLaunched && (XG_App::everythingIsVisible() || $this->isMember);
        $this->canSignUp = $isLaunched && (! XG_App::appIsPrivate() || XG_App::allowJoinByAll());
        $this->language = preg_match('/^([a-z]{2})_([A-Z]{2})$/', XG_LOCALE) ? str_replace('_', '-', XG_LOCALE) : 'en';
        $this->tagline = trim((string) $config['tagline']);
        $this->logoImage = $config['logoImageUrl'];

        // Titles and descriptions should not be the same on two pages, so that search engines can tell them apart
        $name = $this->app->name;
        $pageNumber = is_scalar($_GET['page'] ?? '') ? (int) ($_GET['page'] ?? 0) : 0;
        $title = trim((string) $title);
        if ($title === '') { $title = $name; }
        if ($pageNumber > 1 && ! $isMainPage) { $title .= ' – ' . xg_text('PAGE_N', $pageNumber); }
        if ($isMainPage) {
            $this->siteTitle = $this->tagline === '' ? $name : "$name - $this->tagline";
        } else {
            $this->siteTitle = $title === $name ? $name : "$title - $name";
        }
        $description = XG_MetatagHelper::excerpt($options['metaDescription'] ?? '');
        if ($description === '') { $description = $isMainPage ? XG_MetatagHelper::networkDescription() : Collective_Seo::sectionDescription(); }
        $keywords = $options['metaKeywords'] ?? ($isMainPage ? XG_MetatagHelper::appTags() : '');
        $this->seoHtml = Collective_Seo::head(array('title' => $title, 'siteTitle' => $this->siteTitle, 'description' => $description,
                'keywords' => Collective_Text::excerpt(Collective_Text::fromHtml((string) $keywords), 500), 'isMainPage' => $isMainPage));
        $this->trail = $this->displayHeader ? Collective_Seo::trail() : array();
        list($this->barColor) = Index_AppearanceHelper::barColors();
        $this->iconUrl = Collective_Seo::iconUrl(64) ?? '/icon.svg';
        $this->touchIconUrl = Collective_Seo::iconUrl(180) ?? '/icon.svg';

        // Style sheets: the program's, then the theme, so that owners and members can override everything.
        // A member's theme replaces that of the network.
        $this->headScript = XG_HtmlLayoutHelper::headScript($options);
        $this->themeCssUrls = array($profileThemeCssUrl ?: Index_AppearanceHelper::getThemeCssUrl());
        if ($profileThemeCssUrl || $profileCustomCssUrl) {
            if ($profileCustomCssUrl) { $this->themeCssUrls[] = $profileCustomCssUrl; }
        } elseif ($isLaunched && (string) Index_AppearanceHelper::getCustomCss(null) !== '') {
            $this->themeCssUrls[] = Index_AppearanceHelper::getCustomCssUrl();
        }
        $route = XG_App::getRequestedRoute();
        $widgetClass = 'xg_widget_' . $route['widgetName'];
        $this->cssClasses = trim("$options[xgDivClass] $widgetClass {$widgetClass}_$route[controllerName] {$widgetClass}_$route[controllerName]_$route[actionName]");

        // The steps that lead to the launch of the network
        $this->displayLaunchBar = ! $isLaunched && ! isset($options['hideLaunchBar']) && ! isset($options['blankLaunchBar']) && XG_SecurityHelper::userIsAdmin();
        if ($this->displayLaunchBar) {
            $this->prelaunchSteps = XG_App::getLaunchbarSteps();
            $this->requestedStep = XG_App::getRequestedStep();
            $this->backLink = XG_App::getPreviousStepUrl();
            $this->nextLink = XG_App::getNextStepUrl();
        }

        if ($this->displayHeader && ! $this->hideNavigation) {
            $this->navEntries = XG_ModuleHelper::getNavEntries(XG_SecurityHelper::userIsAdmin());
            $this->navHighlight = $highlight ?? 'home';
            if ($this->navEntries['method'] == XG_ModuleHelper::TABS_TAB_MANAGER) {
                $this->navHighlight = XG_ModuleHelper::getNavHighlightForTabManager($this->navEntries['tabs'], $this->navHighlight);
            }
        }
        if ($this->displayBar) {
            $this->createLinks = $this->displayHeader && ! $this->hideNavigation ? XG_CreateHelper::links() : array();
            $this->searchQuery = $route['controllerName'] === 'search' && is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
            if ($this->isMember) { $this->countNews(); }
            $profilesWidget = W_Cache::getWidget('profiles');
            $this->inboxUrl = $profilesWidget->buildUrl('message', 'listInbox');
            $this->friendsUrl = $this->numFriendRequests > 0 ? $profilesWidget->buildUrl('friendrequest', 'listReceived') : User::quickFriendsUrl($this->_user->screenName);
        }
    }

    /** Finds out how many messages and requests are waiting for the current user. */
    private function countNews() {
        $profilesWidget = W_Cache::getWidget('profiles');
        $profilesWidget->includeFileOnce('/lib/helpers/Profiles_CachedCountHelper.php');
        $profilesWidget->includeFileOnce('/lib/helpers/Profiles_MessageHelper.php');
        $this->numFriendRequests = Profiles_CachedCountHelper::instance()->getApproximateReceivedFriendRequestCount();
        $this->numUnreadMsgs = Profiles_MessageHelper::getInboxUnreadMessageCount();
        $this->numUnreadAlertsMsgs = Profiles_MessageHelper::getAlertsUnreadMessageCount();
    }

    /**
     * Prints the end of the page: the line at the bottom and the scripts.
     *
     * @param $extraHtml string  scripts or HTML to add at the very end
     * @param $options array  displayFooter: whether to show the line at the bottom;
     *         parseWidgets: whether the page has elements with a dojoType attribute. Setting it to false speeds up large pages without them.
     */
    public function action_footer($extraHtml=null, $options = null) {
        $options = (array) $options;
        $this->app = XN_Application::load();
        $this->extraHtml = $extraHtml;
        $this->hideLinks = ! XG_App::appIsLaunched();
        $this->displayFooter = $options['displayFooter'] !== false;
        $this->parseWidgets = $options['parseWidgets'] !== false;
        if ($this->displayFooter) {
            $this->ownerProfile = XG_Cache::profiles($this->app->ownerName);
            $isMember = $this->_user->isLoggedIn() && User::isMember($this->_user);
            $this->showCreatorLink = XG_App::everythingIsVisible() || $isMember;
            $this->links = array();
            if ($this->showCreatorLink) { $this->links[$this->_widget->buildUrl('embeddable', 'list')] = xg_html('BADGES'); }
            if (! XG_SecurityHelper::userIsAdmin()) { $this->links[$this->_widget->buildUrl('index', 'report')] = xg_html('REPORT_AN_ISSUE'); }
            $this->links[$this->_widget->buildUrl('authorization', 'privacyPolicy')] = xg_html('PRIVACY');
            $this->links[$this->_widget->buildUrl('authorization', 'termsOfService')] = xg_html('TERMS_OF_SERVICE');
        }

        XG_App::includeFileOnce('/lib/XG_HtmlLayoutHelper.php');
        if (XG_HtmlLayoutHelper::hasScripts()) {
            XG_App::ningLoaderRequire('xg.shared.util', 'xg.index.panel');
            $route = XG_App::getRequestedRoute();
            $numberFormat = XG_LanguageHelper::getNumberFormat();
            // Browsers keep the scripts until the program or its texts change
            $this->scriptVersion = COLLECTIVE_VERSION . '_' . Collective_Scripts::version() . '_' . $this->_widget->config['languageVersion'];
            $this->scriptSettings = array(
                'token' => XG_SecurityHelper::getCsrfToken(),
                'cdn' => '',
                'version' => $this->scriptVersion,
                'num_thousand_sep' => $numberFormat['thousand'],
                'global' => array(
                    'currentMozzle' => $route['widgetName'],
                    'userCanInvite' => (bool) XG_App::canSeeInviteLinks($this->_user),
                    'appIsLaunched' => (bool) XG_App::appIsLaunched(),
                    'requestBase' => NF_BASE_URL,
                    'locale' => XG_LOCALE));
            $this->modulePrefixes = array('xg.custom.shared' => '/xn_resources/instances/shared/js', 'xg.shared' => '/xn_resources/widgets/shared/js', 'xg.index' => '/xn_resources/widgets/index/js');
            foreach (XG_ModuleHelper::getAllModules() as $widget) {
                if ($widget->dir == $widget->root) { $this->modulePrefixes["xg.$widget->dir"] = "/xn_resources/widgets/$widget->dir/js"; }
            }
        }

        /* BAZ-4567: sync some User objects with system profiles */
        XG_UserHelper::syncMapWithProfiles();
    }

    /* For actions outside of the index mozzle (add profile) that
     * need to render the back/next button
     */
    public function action_backNext($nextText = null) {
        $this->backLink = XG_App::getPreviousStepUrl();
        $this->nextLink = XG_App::getNextStepUrl();
        $this->nextText = is_null($nextText) ? xg_html('NEXT') : $nextText;
    }

    /**
     * Renders the sitewide sidebar embeds.
     *
     * @param boolean $onlySitewide  render only the site-wide sidebar?
     * @param boolean $isMemberProfilePage  are we rendering the user's profile page?
     * @param boolean $onlyUserBox  render only the Hello, User box?
     */
    public function action_sidebar($onlySitewide = true, $isMemberProfilePage = false, $onlyUserBox = false) {
        // render non-cacheable sidebar embeds (like hello,username and pending embeds)
        ob_start();
        XG_App::includeFileOnce('/lib/XG_LayoutHelper.php');
        XG_LayoutHelper::renderNonCacheableSidebarEmbeds($this);
        $this->sidebarNonCacheableHtml = ob_get_clean();

    if (! $onlyUserBox) {
        // Administrators can change the boxes, with forms that lead back to the present page. For all others the sidebar is kept for a while.
        $cacheKey = 'sidebar-' . XN_Profile::current()->screenName;
        $sidebarCachingTtl = $this->_widget->privateConfig['sidebarCachingTtl'] ?? self::DEFAULT_SIDEBAR_CACHING_TTL;
        $enableCaching = $sidebarCachingTtl >= self::MIN_SIDEBAR_CACHING_INTERVAL && ! XG_SecurityHelper::userIsAdmin();
        $sidebarCache = null;

        // try the cache first
        if ($enableCaching) { $sidebarCache = XN_Cache::get($cacheKey, $sidebarCachingTtl); }

        if (is_null($sidebarCache) || ! $enableCaching) {
        // cache entry does not exist so rebuild it

        // enable capturing of caching dependencies (ningLoaderRequire and addToSection)
        XG_App::startSidebarRendering();

        ob_start();
        // render the sitewide modules
        XG_LayoutHelper::renderSidebarEmbeds($this, true);
        $sidebarSitewideHtml = ob_get_clean();
        $sitewideDeps = XG_App::getSidebarCachingDependencies();

        // end capturing
        XG_App::endSidebarRendering();

        // separate dependencies for sitewide vs. non-sitewide embeds
        // enable capturing of caching dependencies (ningLoaderRequire and addToSection)
        XG_App::startSidebarRendering();

        ob_start();
        // always render the non-sitewide modules so we can stuff the contents into the cache
        XG_LayoutHelper::renderSidebarEmbeds($this, false);
        $sidebarNonSitewideHtml = ob_get_clean();
        $nonSitewideDeps = XG_App::getSidebarCachingDependencies();

        // end capturing
        XG_App::endSidebarRendering();

        // cache the sidebar
        $sidebarCache = array('sitewide' => array('html' => $sidebarSitewideHtml, 'deps' => $sitewideDeps),
                      'nonSitewide' => array('html' => $sidebarNonSitewideHtml, 'deps' => $nonSitewideDeps));
        if ($enableCaching) { XN_Cache::put($cacheKey, $sidebarCache); }
        } else {
        // cached

        // deal with sitewide sidebar dependencies
        foreach ((array)$sidebarCache['sitewide']['deps']['addToSection'] as $section) {
            XG_App::addToSection($section);
        }
        foreach ((array)$sidebarCache['sitewide']['deps']['addToCssSection'] as $section) {
            XG_App::addToCssSection($section);
        }
        call_user_func_array(array('XG_App', 'ningLoaderRequire'), (array) $sidebarCache['sitewide']['deps']['ningLoaderRequire']);

        if (! $onlySitewide) {
            // deal with non-sitewide sidebar dependencies
            foreach ((array)$sidebarCache['nonSitewide']['deps']['addToSection'] as $section) {
            XG_App::addToSection($section);
            }
            foreach ((array)$sidebarCache['nonSitewide']['deps']['addToCssSection'] as $section) {
            XG_App::addToCssSection($section);
            }
            call_user_func_array(array('XG_App', 'ningLoaderRequire'), (array) $sidebarCache['nonSitewide']['deps']['ningLoaderRequire']);
        }
        }

        $this->onlySitewide = $onlySitewide;

        if (XG_App::membersCanCustomizeLayout() && $isMemberProfilePage) {
        // all modules in the sidebar on frink member profile pages should have no_drag class
        $sidebarCache['sitewide']['html'] = XG_LayoutHelper::modifyModuleEmbedClasses('+no_drag', $sidebarCache['sitewide']['html'], '<div class="xg_handle">No Drag</div>');
        $sidebarCache['nonSitewide']['html'] = XG_LayoutHelper::modifyModuleEmbedClasses('+no_drag', $sidebarCache['nonSitewide']['html'], '<div class="xg_handle">No Drag</div>');
        } else {
        // remove the no_drag class from all other pages as its not needed
        $sidebarCache['sitewide']['html'] = XG_LayoutHelper::modifyModuleEmbedClasses('-no_drag', $sidebarCache['sitewide']['html']);
        $sidebarCache['nonSitewide']['html'] = XG_LayoutHelper::modifyModuleEmbedClasses('-no_drag', $sidebarCache['nonSitewide']['html']);
        }
        $this->sidebarSitewideHtml = $sidebarCache['sitewide']['html'];
        $this->sidebarNonSitewideHtml = $sidebarCache['nonSitewide']['html'];
    } else {
        // case where only the user box is rendered
        $this->onlySitewide = true;
        $this->sidebarSitewideHtml = $this->sidebarNonSitewideHtml = '';
    }
    }

    /**
     * Action which renders either the sidebar box describing the logged in user
     *   or a sign in box if no user is signed in
     * Designed to be called from the sidebar action
     */
    public function action_sidebarUserBox() {
        $this->_widget->includeFileOnce('/lib/helpers/Index_ManageHelper.php');
        $this->approvalLinks = Index_ManageHelper::approvalLinks();
        if (User::isMember($this->_user)) { $this->countNews(); }
    }

    /** For actions outside of the index mozzle that need to render the
     * next button for the join-the-app flow
     */
    public function action_joinBackNext($backLabel = NULL, $nextLabel = NULL) {
        $this->backLabel = $backLabel;
        $this->nextLabel = $nextLabel;
    }

    /** A message for just-logged-out folks */
    public function action_justLoggedOut() {
        if (XG_App::getLogoutCookie()) {
            XG_App::setLogoutCookie(false);
        } else {
            $this->render('blank');
        }
    }

    public function action_embed1siteDescription() {
        $this->description = XG_MetatagHelper::appDescription();
    }

    public function action_embed2siteDescription() {
        $this->forwardTo('embed1siteDescription');
    }

    public function action_embed1you() {
        //TODO This item has several names.  Rationalize?
        $this->forwardTo('sidebarUserBox');
    }

    /** Displays who runs the network. */
    public function action_embed1createdBy() {
        $this->app = XN_Application::load();
        $this->owner = XG_Cache::profiles($this->app->ownerName);
        $this->render('_networkCreator');
    }

    public function action_error() {
        $this->render('blank');
    }

    /** The welcome message that appears until hidden */
    public function action_embed2welcome($args) {
        if (! $this->_user->isLoggedIn()) { return $this->render('blank'); }
        if (! $this->_user->isOwner()) {
            if (User::isMember($this->_user)) {
                return $this->forwardTo('embed2welcomeMember');
            }
            return $this->render('blank');
        }

        if (! $args['embed']->get('visible')) { return $this->render('blank'); }
        $this->locator = $args['embed']->getLocator();
    }

    /**
     * Displays a welcome box for a new member.
     * Assumes that the current user is a member of the network.
     */
    public function action_embed2welcomeMember() {
        if (User::load($this->_user)->my->showWelcomeBox !== 'Y') { return $this->render('blank'); }
        $this->render('embed2welcome');
    }

    public function action_welcomeSetValues() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return; }
        if ($this->_user->isOwner()) {
            $embed = XG_Embed::load($_GET['id']);
            $embed->set('visible', '0');
            $embed->save();
        } elseif (User::isMember($this->_user)) {
            $user = User::load($this->_user);
            $user->my->showWelcomeBox = null;
            $user->save();
        }
    }

    /**
     * Displays a module promoting network badges
     */
    public function action_getBadge() {
    }

    /** For actions outside of the index mozzle that need to render the
     *  Hello X, (signout) link in the manage pages
     */
    public function action_signOut() {
    }

}