<?php

class Profiles_BlogController extends W_Controller {

    const PAGE_SIZE = 20;
    const COMMENTS_PER_PAGE = 10;

    /** Fields of the form for writing; the preview passes them on */
    const FIELDS = array('post_title', 'post_body', 'tags', 'post_when', 'postDate', 'postTime', 'post_privacy', 'post_add_comment_permission');

    protected function _before() {
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_HtmlHelper.php');
    }

    public function action_overridePrivacy($action) {
        //feeds implement their own privacy mechanism
        return (! XG_App::appIsPrivate() && $action == 'feed');
    }

    /** The form for a new post. */
    public function action_new() {
        XG_App::enforceMembership('blog', 'new');
        $user = User::load($this->_user);
        $this->showForm(null, array('post_when' => 'now', 'postDate' => xg_date('Y-m-d'), 'postTime' => xg_date('H:i'),
                'post_privacy' => $user->my->defaultVisibility, 'post_add_comment_permission' => $user->my->addCommentPermission));
    }

    /** The form for changing a post. */
    public function action_edit() {
        XG_App::enforceMembership('blog', 'edit', isset($_GET['id']) ? ('?id=' . urlencode($_GET['id'])) : '');
        $post = $this->requestedPost();
        if (! XG_SecurityHelper::userIsContributor($this->_user, $post)) { throw new Exception('Not allowed: only the author can change a post'); }
        $this->showForm($post, self::formDefaults($post));
    }

    /** Creates a post, or shows how it would look. */
    public function action_create() {
        XG_App::enforceMembership('blog', 'new');
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        $this->save(null);
    }

    /** Changes a post, or deletes it. */
    public function action_update() {
        XG_App::enforceMembership('blog', 'new');
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        $post = $this->requestedPost();
        if (self::pressedButton() === 'delete') {
            if (! XG_SecurityHelper::userIsAdminOrContributor($this->_user, $post)) { throw new Exception('Not allowed: somebody else has written the post'); }
            $author = $post->contributorName;
            $user = User::load($author);
            Profiles_BlogArchiveHelper::removePostFromArchiveIfEligible($user, $post);
            BlogPost::remove($post);
            $user->save();
            $this->redirectTo(xg_absolute_url('/profile/' . urlencode(User::profileAddress($author))));
            return;
        }
        if (! XG_SecurityHelper::userIsContributor($this->_user, $post)) { throw new Exception('Not allowed: only the author can change a post'); }
        $this->save($post);
    }

    /**
     * Returns the post that the address asks for.
     *
     * @return W_Content  the BlogPost
     * @throws Exception  if there is none, or if the current user may not read it; see XG_App::refusalStatus()
     */
    private function requestedPost() {
        $id = $_GET['id'] ?? null;
        if (! is_string($id) || $id === '') { throw new Exception('No post specified'); }
        $post = BlogPost::findById('BlogPost', $id);
        if (! $post) { throw new Exception('No such post'); }
        if (! XG_VisibilityHelper::canSee($post, $this->_user->screenName)) { throw new Exception('Not allowed: this person may not read the post'); }
        return $post;
    }

    /** Returns which button was pressed: publish, preview, draft, edit (back to the form) or delete. Links send it as a parameter. */
    private static function pressedButton() {
        foreach (array('preview', 'draft', 'edit', 'delete') as $button) {
            if (isset($_POST["post_action_$button"]) || ($_POST['post_action'] ?? null) === $button) { return $button; }
        }
        return 'publish';
    }

    /**
     * Shows the form for writing.
     *
     * @param $post W_Content  the BlogPost to change, or null for a new one
     * @param $defaults array  name of the field => value; what has been entered already wins
     * @param $errors array  what is wrong with the entries: name of the field => HTML
     */
    private function showForm($post, $defaults, $errors = array()) {
        $this->form = new XNC_Form($defaults);
        $this->errors = $errors;
        $this->post = $post;
        $this->canBeDraft = ! $post || $post->my->publishStatus == 'draft';
        $this->commentsAreModerated = User::load($this->_user)->my->{XG_App::widgetAttributeName($this->_widget, 'moderateBlogComments')} == 'Y';
        $this->pageHeadline = xg_text($post ? 'EDIT_POST' : 'ADD_NEW_BLOG_POST');
        $this->pageTitle = $post ? xg_text('EDIT_POST_COLON') . BlogPost::getTextTitle($post) : $this->pageHeadline;
        $this->formAction = $this->formAction($post);
        self::selectAppropriateTab(true);
        $this->render('new');
    }

    /** Returns the address that the form is sent to. */
    private function formAction($post) {
        return $post ? $this->_buildUrl('blog', 'update', array('id' => $post->id)) : $this->_buildUrl('blog', 'create');
    }

    /** Returns the values of the form for a post: name of the field => value. */
    private static function formDefaults($post) {
        $isLater = $post->my->publishStatus != 'draft' || $post->my->publishWhen != 'now';
        $time = $isLater ? strtotime($post->my->publishTime) : time();
        return array(
                'post_title' => $post->title,
                'post_body' => BlogPost::upgradeDescriptionFormat($post->description, $post->my->format),
                'tags' => XG_TagHelper::implode(XN_Tag::tagNamesFromTags(XG_TagHelper::getTagsForObjectAndUser($post->id, $post->contributorName))),
                'post_when' => $isLater ? 'later' : 'now',
                'postDate' => xg_date('Y-m-d', $time),
                'postTime' => xg_date('H:i', $time),
                'post_privacy' => $post->my->visibility,
                'post_add_comment_permission' => BlogPost::getAddCommentPermission($post, User::load($post->contributorName)));
    }

    /**
     * Reads the form for writing.
     *
     * @param $isDraft boolean  whether something may still be missing
     * @return array  array(the values for BlogPost::update(), what is wrong: name of the field => HTML)
     */
    private static function read($isDraft) {
        $text = static function ($name) { return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : ''; };
        $errors = array();
        $data = array('title' => mb_substr($text('post_title'), 0, BlogPost::MAX_TITLE_LENGTH), 'description' => $text('post_body'), 'publishStatus' => $isDraft ? 'draft' : 'publish');
        foreach (array('visibility' => 'post_privacy', 'addCommentPermission' => 'post_add_comment_permission') as $attribute => $name) {
            if (in_array($text($name), array('all', 'friends', 'me'), true)) { $data[$attribute] = $text($name); }
        }
        $time = time();
        $data['publishWhen'] = $text('post_when') === 'later' ? 'later' : 'now';
        if ($data['publishWhen'] === 'later') {
            if (preg_match('/^(\d+)-(\d+)-(\d+) (\d+):(\d+)$/', XG_Form::parseTimestamp('post'), $match)) {
                $time = xg_mktime($match[4], $match[5], 0, $match[2], $match[3], $match[1]);
                if ($time > time() && ! $isDraft) { $data['publishStatus'] = 'queued'; }
            } else {
                $errors['postDate'] = xg_html('WRONG_DATE_AND_TIME');
            }
        }
        $data['publishTime'] = gmdate('Y-m-d\TH:i:s\Z', $time);
        if ($isDraft) {
            foreach (array('title', 'description') as $name) { if ($data[$name] === '') { $data[$name] = xg_text('DRAFT_BRACKETS'); } }
        } elseif ($data['description'] === '') {
            $errors['post_body'] = xg_html('PLEASE_ENTER_SOMETHING_FOR_X', xg_html('ENTRY'));
        }
        if (mb_strlen($data['description']) > BlogPost::MAX_DESCRIPTION_LENGTH) { $errors['post_body'] = xg_html('TEXT_TOO_LONG', xg_number(mb_strlen($data['description'])), xg_number(BlogPost::MAX_DESCRIPTION_LENGTH)); }
        return array($data, $errors);
    }

    /**
     * Saves what was entered into the form, or shows a preview of it.
     *
     * @param $post W_Content  the BlogPost to change, or null for a new one
     */
    private function save($post) {
        $button = self::pressedButton();
        list($data, $errors) = self::read($button === 'draft');
        if ($errors || $button === 'edit') {
            $this->showForm($post, array('post_when' => 'now'), $button === 'edit' ? array() : $errors);
            return;
        }
        if ($button === 'preview') {
            $this->forwardTo('showProper', 'blog', array(array(
                    'allowComments' => false,
                    'commentInfo' => array(),
                    'form' => new XNC_Form(),
                    'formAction' => $this->formAction($post),
                    'isPreview' => true,
                    'pageSize' => self::COMMENTS_PER_PAGE,
                    'post' => $post ? BlogPost::update($post, $data) : BlogPost::createWith($data), // not saved
                    'postContributorName' => $this->_user->screenName,
                    'tags' => array())));
            return;
        }
        $archive = BlogArchive::instance();
        if ($archive->my->buildStatus == BlogArchive::NOT_STARTED) {
            $archive->my->buildStatus = BlogArchive::COMPLETE;
            $archive->save();
        }
        $user = User::load($this->_user);
        $isNew = ! $post;
        $wasPublished = $post && $post->my->publishStatus == 'publish';
        if ($wasPublished) { Profiles_BlogArchiveHelper::removePostFromArchiveIfEligible($user, $post, false); }
        $post = $isNew ? BlogPost::createWith($data) : BlogPost::update($post, $data);
        if ($isNew && ! empty($_POST['featureOnMain']) && XG_PromotionHelper::currentUserCanPromote($post)) { XG_PromotionHelper::promote($post); }
        XG_TagHelper::updateTagsAndSave($post, is_string($_POST['tags'] ?? null) ? $_POST['tags'] : ''); // saves the post as well
        // Authors who want to know about comments follow their posts from the start
        if ($isNew && $user->my->emailActivityPref !== 'none') { Index_NotificationHelper::startFollowing($post); }
        Profiles_BlogArchiveHelper::addPostToArchiveIfEligible($user, $post);
        $user->save();
        if ($post->my->publishStatus == 'publish' && ! $wasPublished) {
            Profiles_BlogPostingHelper::logActivity($post);
            Profiles_BlogPostingHelper::sendPings($post);
            if ($isNew && ! empty($_POST['featureOnMain'])) { XG_PromotionHelper::addActivityLogItem(XG_ActivityHelper::SUBCATEGORY_BLOG_POST, $post); }
        }
        $this->redirectTo('show', 'blog', array('id' => $post->id));
    }

    /** The page of a post. */
    public function action_show() {
        $post = $this->requestedPost();
        XG_CommentHelper::stopFollowingIfRequested($post);
        $isOwn = XG_SecurityHelper::userIsContributor($this->_user, $post);
        $isFriend = $this->_user->isLoggedIn() && Profiles_UserHelper::getFriendStatusFor($post->contributorName, $this->_user) == 'friend';
        $begin = (max(1, (int) ($_GET['page'] ?? 1)) - 1) * self::COMMENTS_PER_PAGE;
        // Comments that await approval are only shown to the author of the post
        $commentInfo = Comment::getCommentsFor($post->id, $begin, $begin + self::COMMENTS_PER_PAGE, $isOwn ? null : 'Y');
        // Load the people who appear on the page at once
        $names = array($post->contributorName);
        foreach ($commentInfo['comments'] as $comment) { $names[] = $comment->contributorName; }
        XG_Cache::profiles($names);
        $this->forwardTo('showProper', 'blog', array(array(
                'allowComments' => Profiles_CommentHelper::canCurrentUserSeeAddCommentSection($post, $isFriend),
                'commentInfo' => $commentInfo,
                'form' => $post->my->publishStatus == 'draft' ? new XNC_Form(self::formDefaults($post)) : null,
                'formAction' => $this->formAction($post),
                'isPreview' => false,
                'pageSize' => self::COMMENTS_PER_PAGE,
                'post' => $post,
                'previousPost' => BlogPost::adjacentPost('<', $post),
                'nextPost' => BlogPost::adjacentPost('>', $post),
                'postContributorName' => $post->contributorName,
                'tags' => XG_TagHelper::getTagNamesForObject($post))));
    }

    /**
     * Displays the detail page for a blog post.
     *
     * @param $args array
     *         allowComments - whether the current user can see the comment form
     *         commentInfo - array of comments to display, keyed by 'comments' and 'numComments'
     *         form - XNC_Form with the values that the "This is a preview" form at the top of the page passes on; null if there is no such form
     *         formAction - address for this form
     *         isPreview - whether we will be displaying a preview of the post
     *         pageSize - the number of comments per page
     *         post - the BlogPost
     *         previousPost - the previous BlogPost by the same user, visible to the current user
     *         nextPost - the next BlogPost by the same user, visible to the current user
     *         postContributorName - screen name of the post author
     *         tags - the blog post's most popular tag names
     */
    public function action_showProper($args) {
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_PrivacyHelper.php');
        XG_App::includeFileOnce('/lib/XG_CommentHelper.php');
        foreach ($args as $key => $value) { $this->{$key} = $value; }
        $this->hiddenVariables = self::FIELDS;
        // Set the meta description and keywords and page title (BAZ-1025)
        XG_App::includeFileOnce('/lib/XG_MetatagHelper.php');
        $this->metaDescription = $this->post->description;
        $this->metaKeywords = implode(', ', (array) $this->tags);
        $this->userIsOwner = $this->_user->screenName == $this->postContributorName;
        $this->profile = XG_Cache::profiles($this->postContributorName);
        $this->pageTitle = (mb_strlen($this->post->title) ? '' : xg_text('BLOG_POST_BY_X', xg_username($this->profile)) . ': ') . BlogPost::getTextTitle($this->post);
        $this->pageOwner = User::load($this->postContributorName);
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_FeedHelper.php');
        $this->feedUrl = Profiles_FeedHelper::feedUrl($this->_buildUrl('blog','feed',array('user' => $this->postContributorName, 'xn_auth' => 'no')));
        XG_App::includeFileOnce('/lib/XG_TagHelper.php');
        // get tags for user if they're admin/NC or contributor
        if (XG_SecurityHelper::userIsAdminOrContributor($this->_user, $this->post)) {
            $this->currentUserTagString = XG_TagHelper::implode(XG_TagHelper::getTagNamesForObjectAndUser($this->post, $this->_user->screenName));
        }
        self::selectAppropriateTab($this->userIsOwner);
    }

    /** All posts, or those of a person, with a tag, or of a month. */
    public function action_list() {
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_BlogArchiveHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_BlogListHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_UserHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_FeedHelper.php');
        XG_App::includeFileOnce('/lib/XG_PromotionHelper.php');
        XG_App::includeFileOnce('/lib/XG_MetatagHelper.php');
        if ($_GET['my']) {
            XG_SecurityHelper::redirectToSignInPageIfSignedOut(XG_HttpHelper::currentUrl());
            return $this->redirectTo(XG_HttpHelper::addParameters(XG_HttpHelper::currentUrl(), array('my' => null, 'user' => XN_Profile::current()->screenName)));
        }
        $this->prepareListAction(new Profiles_BlogListHelper());
        if ($this->posts['numPosts'] && ! $this->posts['posts']) {
            // An old link, or posts have been deleted
            return $this->redirectTo(XG_HttpHelper::addParameter(XG_HttpHelper::currentUrl(), 'page', (int) ceil($this->posts['numPosts'] / $this->pageSize)));
        }
        // Load all of the post owner profiles into the cache
        $profilesToLoad = array();
        foreach ($this->posts['posts'] as $post) { $profilesToLoad[$post->contributorName] = $post->contributorName; }
        $loadedProfiles = XG_Cache::profiles($profilesToLoad);
        self::selectAppropriateTab($this->userIsOwner);
        $this->render($this->templateName);
    }

    /**
     * Initializes the data for the list action.
     *
     * @param $helper Profiles_BlogListHelper  facade for services used by the list action
     */
    protected function prepareListAction($helper) {
        if (isset($_GET['user']) && isset($_GET['tag'])) {
            $this->_widget->includeFileOnce('/lib/helpers/Profiles_BlogListModeForTagAndUser.php');
            $mode = new Profiles_BlogListModeForTagAndUser($helper, $this->_user);
        } elseif (isset($_GET['q'])) {
            $this->_widget->includeFileOnce('/lib/helpers/Profiles_BlogListModeForSearch.php');
            $mode = new Profiles_BlogListModeForSearch($helper);
        } elseif (isset($_GET['user'])) {
            $this->_widget->includeFileOnce('/lib/helpers/Profiles_BlogListModeForUser.php');
            $mode = new Profiles_BlogListModeForUser($helper, $this->_user);
        } elseif (isset($_GET['tag'])) {
            $this->_widget->includeFileOnce('/lib/helpers/Profiles_BlogListModeForTag.php');
            $mode = new Profiles_BlogListModeForTag($helper);
        } elseif ($_GET['promoted']) {
            $this->_widget->includeFileOnce('/lib/helpers/Profiles_BlogListModeForFeatured.php');
            $mode = new Profiles_BlogListModeForFeatured($helper);
        } else {
            $this->_widget->includeFileOnce('/lib/helpers/Profiles_BlogListModeForAll.php');
            $mode = new Profiles_BlogListModeForAll($helper);
            $this->showFeaturedBlock = true;
        }
        $this->feedUrl = $mode->getFeedUrl();
        $this->user = $mode->getUser();
        $this->profile = $mode->getProfile();
        $this->tags = $mode->getTags();
        $filters = $mode->getFilters();
        // Query recent posts before setting $filters['my->publishTime']  [Jon Aquino 2008-02-04]
        $this->recentPosts = $helper->findBlogPosts($filters, 0, 7);
        $this->popularPosts = $helper->findBlogPosts(array_merge((array) $filters, array('my.popularityCount' => array('<>', null))), 0, 7, 'my.popularityCount', 'desc');
        if ($this->showFeaturedBlock) {
            $this->featuredPosts = $helper->findBlogPosts(array_merge((array) $filters, array('promoted' => true)), 0, 7);
        }
        if (isset($_GET['year']) && isset($_GET['month']) &&
                ($year = (integer) $_GET['year']) && ($month = (integer) $_GET['month']) &&
                ($year >= 1) && ($month >=1) && ($month <=12)) {
            $monthStartStamp = xg_mktime(0, 0, 0, $month, 1, $year);
            $nextMonth = $month + 1;
            if ($nextMonth == 13) {
                $nextMonth = 1; $nextMonthYear = $year + 1;
            } else {
                $nextMonthYear = $year;
            }
            // Beware of leap seconds! :)
            $monthEndStamp = xg_mktime(0, 0, 0, $nextMonth, 1, $nextMonthYear) - 1;
            $filters['my->publishTime'] = array(
                    array('>=', gmdate('Y-m-d\TH:i:s\Z', $monthStartStamp), XN_Attribute::DATE),
                    array('<=', gmdate('Y-m-d\TH:i:s\Z', $monthEndStamp), XN_Attribute::DATE));
            $monthNames = self::getMonths();
            $this->titleHtml = $mode->getTitleHtmlForDate($monthNames[$month], $year);
        } else {
            if ($mode->shouldHideFuturePosts()) { $filters['my->publishTime'] = array('<=', gmdate('Y-m-d\TH:i:s\Z'), XN_Attribute::DATE); } // BAZ-6271 [Jon Aquino 2008-02-27]
            $this->titleHtml = $mode->getTitleHtml();
        }
        $this->noPostsMessage = $mode->getNoPostsMessage();
        $this->noPostsMessageHasAddLink = $mode->doesNoPostsMessageHaveAddLink();
        $this->latestBlogPostsTitle = $mode->getLatestBlogPostsTitle();
        $this->mostPopularBlogPostsTitle = $mode->getMostPopularBlogPostsTitle();
        $this->monthlyArchivesTitle = $mode->getMonthlyArchivesTitle();
        $this->metaDescription = $mode->getMetaDescription();
        $this->archive = $mode->getArchive();

        $this->pageSize = self::PAGE_SIZE;
        $begin = (max(1, (int) ($_GET['page'] ?? 1)) - 1) * $this->pageSize;
        $this->posts = $helper->findBlogPosts($filters, $begin, $begin + $this->pageSize, $mode->getOrderAttribute(isset($_GET['month'])), 'desc');

        $this->pageTitle = $mode->getPageTitle();
        $this->templateName = $mode->getTemplateName($this->posts['numPosts']);
        $this->userIsOwner = $this->user && $this->user->title == $this->_user->screenName;
        $this->promoted = $_GET['promoted'];
    }

    public function action_feed() {
        // BAZ-215: In a private site, only allow feed retrieval if the URL
        // has the correct key in it
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_FeedHelper.php');
        if (! Profiles_FeedHelper::validKeyProvided()) {
            header('HTTP/1.0 403 Forbidden');
            exit;
        }
        header('Content-Type: application/atom+xml');
        $this->setCaching(array('profiles-blog-feed-' . md5(XG_HttpHelper::currentUrl())), 1800);
        try {
            $filters = array();
            if (isset($_GET['user'])) {
                $filters['contributorName'] = $_GET['user'];
                $this->user = User::load($_GET['user']);
                $this->profile = XN_Profile::load($_GET['user']);
                $this->title = xg_text('XS_POSTS', ucfirst(xg_username($this->profile)));
                $this->_widget->includeFileOnce('/lib/helpers/Profiles_CacheHelper.php');
            } elseif (isset($_GET['promoted']) && ($_GET['promoted'] == 1)) {
                $this->title = xg_text('FEATURED_BLOG_POSTS');
                $filters['promoted'] = true;
            } elseif (isset($_GET['tag'])) {
                $this->title = xg_text('ALL_BLOG_POSTS_TAGGED_X',$_GET['tag']);
                $filters['tag->value'] = array('eic', $_GET['tag']);
            } else {
                $this->title = xg_text('EVERYONES_POSTS');
            }
            // Bypass the default visibility filtering and just retrieve
            // posts that are visible to everyone
            $filters['ignoreVisibility'] = true;
            $filters['my->visibility'] = 'all';
            $filters['my->publishTime'] = array('<=', gmdate('Y-m-d\TH:i:s\Z'), XN_Attribute::DATE);
            $filters['my->publishStatus'] = 'publish';
        } catch (Exception $e) {
            error_log("Feed error: " . $e->getMessage());
            $this->redirectTo('list');
            return;
        }
        try {
            $this->postInfo = BlogPost::find($filters, 0, 30);
            // If it's a feed of everyone's posts, load the profile objects from the cache
            if (! $this->profile) {
                $profiles = array();
                foreach ($this->postInfo['posts'] as $post) { $profiles[$post->contributorName] = $post->contributorName; }
                $this->profiles = XG_Cache::profiles($profiles);
            }
        } catch (Exception $e) {
            error_log("Feed error: " . $e->getMessage());
            $this->redirectTo('list');
            return;
        }
    }

    /**
     * Manage posts
     */
    public function action_managePosts() {
        XG_App::enforceMembership('blog', 'managePosts');
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->forwardTo('managePostsDelete', 'blog');
            return;
        }
        $this->pageSize = 20;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $begin = ($page - 1) * $this->pageSize;
        // Drafts are at the top of the list, then come the other posts
        $own = array('contributorName' => $this->_user->screenName);
        $drafts = BlogPost::find($own + array('my->publishStatus' => 'draft'), $begin, $begin + $this->pageSize);
        $others = BlogPost::find($own + array('my->publishStatus' => array('<>', 'draft')), max(0, $begin - $drafts['numPosts']), max(1, $begin + $this->pageSize - $drafts['numPosts']), 'my->publishTime', 'desc');
        $this->numPosts = $drafts['numPosts'] + $others['numPosts'];
        $lastPage = max(1, (int) ceil($this->numPosts / $this->pageSize));
        if ($page > $lastPage) {
            // Its posts have just been deleted
            $this->redirectTo('managePosts', 'blog', array('page' => $lastPage));
            return;
        }
        $this->posts = array_slice(array_merge($drafts['posts'], $others['posts']), 0, $this->pageSize);
        self::selectAppropriateTab(true);
    }
    /** Deletes the posts whose boxes are checked, together with their comments. */
    public function action_managePostsDelete() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_App::enforceMembership('blog', 'managePosts');
        $user = User::load($this->_user);
        foreach (self::checkedIds() as $id) {
            try { $post = BlogPost::findById('BlogPost', $id); } catch (Exception $e) { continue; } // deleted in the meantime
            if ($post && XG_SecurityHelper::userIsContributor($this->_user, $post)) {
                Profiles_BlogArchiveHelper::removePostFromArchiveIfEligible($user, $post);
                BlogPost::remove($post);
            }
        }
        $user->save();
        $this->redirectTo('managePosts', 'blog', array('page' => max(1, (int) ($_GET['page'] ?? 1))));
    }

    /** Returns the IDs whose boxes are checked in a table of posts or comments. */
    private static function checkedIds() {
        return array_filter(is_array($_POST['id'] ?? null) ? $_POST['id'] : array(), 'is_string');
    }
    public function action_manageComments() {
        XG_App::enforceMembership('blog', 'manageComments');
        $this->pageSize = 20;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $begin = ($page - 1) * $this->pageSize;
        $commentInfo = Comment::getCommentsForContentBy($this->_user, $begin, $begin + $this->pageSize, null, 'createdDate', 'desc', array('my->attachedToType' => 'BlogPost'));
        $this->comments = $commentInfo['comments'];
        $this->numComments = $commentInfo['numComments'];
        $lastPage = max(1, (int) ceil($this->numComments / $this->pageSize));
        if ($page > $lastPage) {
            // Its comments have just been deleted
            $this->redirectTo('manageComments', 'blog', array('page' => $lastPage));
            return;
        }
        $this->countCommentsToApprove();
        $names = $ids = array();
        foreach ($this->comments as $comment) {
            $names[$comment->contributorName] = $comment->contributorName;
            $ids[$comment->my->attachedTo] = $comment->my->attachedTo;
        }
        $this->commentContributors = $names ? XG_Cache::profiles($names) : array();
        $this->posts = $ids ? XG_Cache::content($ids) : array();
        self::selectAppropriateTab(true);
    }

    /** Corrects the number of comments that the current user has to approve. It is shown on the main page. */
    private function countCommentsToApprove() {
        $user = User::load($this->_user->screenName);
        $before = (int) $user->my->commentsToApprove;
        Profiles_CommentHelper::updateCommentsToApprove($user);
        if ($before !== (int) $user->my->commentsToApprove) { $user->save(); }
    }
    /**
     * Approves or deletes the comments whose boxes are checked.
     *
     * Expected POST variables:
     *     id - array of IDs of Comment objects
     *     comment_action - approve or delete
     */
    public function action_manageCommentsSubmit() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_App::enforceMembership('blog', 'manageComments');
        foreach (self::checkedIds() as $id) {
            try { $comment = Comment::load($id); } catch (Exception $e) { continue; } // deleted in the meantime
            // Only comments on the member's own posts. Administrators delete others on the pages of the posts.
            if (! $comment || $comment->my->attachedToType !== 'BlogPost' || $comment->my->attachedToAuthor !== $this->_user->screenName) { continue; }
            if ($_POST['comment_action'] === 'delete') {
                Comment::remove($comment);
            } elseif ($_POST['comment_action'] === 'approve' && $comment->my->approved == 'N') {
                Comment::approve($comment);
                $post = self::getAttachedTo($comment->my->attachedToType, $comment->my->attachedTo);
                if ($post->my->visibility == 'all') {
                    XG_ActivityHelper::logActivityIfEnabled(XG_ActivityHelper::CATEGORY_NEW_COMMENT, XG_ActivityHelper::SUBCATEGORY_BLOG, $comment->contributorName, array($comment, $post));
                }
            }
        }
        $this->countCommentsToApprove();
        $this->redirectTo('manageComments', 'blog', array('page' => max(1, (int) ($_GET['page'] ?? 1))));
    }
    /** For when you need some months. Don't we all, really? */
    /* @todo: this really belongs in a more general lang/constants place */

    public static function getMonths() {
        return array(1 => xg_text('JANUARY'), xg_text('FEBRUARY'), xg_text('MARCH'), xg_text('APRIL'), xg_text('MAY'), xg_text('JUNE'), xg_text('JULY'), xg_text('AUGUST'), xg_text('SEPTEMBER'), xg_text('OCTOBER'), xg_text('NOVEMBER'), xg_text('DECEMBER'));
    }

    public function action_publishInFuture($maxToPublish = 25, $fromBot = false) {
        if (! $fromBot) { return; }
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_BlogPostingHelper.php');
        /* Don't worry about looping if there are > 100 queued posts; they'll get caught
         * by the next bot run */
        Profiles_BlogPostingHelper::task_publishPosts($maxToPublish, true);
    }

    private static function getAttachedTo($attachedToType, $attachedTo) {
        if ($attachedToType == 'BlogPost') {
           $postInfo = BlogPost::find(array('id' => $attachedTo));
           if (xg_count($postInfo['posts'][0]) != 1) {
               throw new Exception("Couldn't find the post to attach the comment to");
           }
           return $postInfo['posts'][0];
        } else if ($attachedToType == 'User') {
           $user = User::load($attachedTo);
           if (! $user) {
               throw new Exception("Couldn't find the user to attach the comment to");
           }
           return $user;
        }
    }

    /**
     * Sets the tags for the given object for the current user.
     *
     * Expected GET parameters:
     *     xn_out  Should always be "json"
     */
    public function action_tag() {
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_HtmlHelper.php');
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST (1253843659)'); }
        XG_HttpHelper::trimGetAndPostValues();
        $post = $this->requestedPost();
        // only the contributor can tag (BAZ-7607) [ywh 2008-05-14]
        if (! XG_SecurityHelper::userIsAdminOrContributor($this->_user, $post)) { throw new Exception('Not allowed (1893727826)'); }
        XG_App::includeFileOnce('/lib/XG_TagHelper.php');
        XG_TagHelper::updateTagsAndSave($post, $_POST['tags']);
        $this->html = Profiles_HtmlHelper::tagHtmlForDetailPage(XG_TagHelper::getTagNamesForObject($post));
    }

    /**
     * Increments the view count for the specified blog post.
     *
     * Expected GET parameters:
     *     - xn_out - should always be "json"
     *     - id - content ID of the BlogPost
     */
    public function action_incrementViewCount() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST (1065400137)'); }
        XG_PageViewHelper::incrementViewCount($this->requestedPost());
    }

    /**
     * Selects the appropriate tab to display for Blog actions, based on whether a Blog tab exists and whether the user is the blog owner
     *
     * @param $assumeOwner boolean; whether the current function is one where we assume the user is the blog owner
     */
    private function selectAppropriateTab($userIsOwner) {
        XG_App::includeFileOnce('/lib/XG_TabLayout.php');
        $tabLayout = XG_TabLayout::loadOrCreate(false); // null as long as the owner has not changed the tabs
        $hasTab = $tabLayout ? $tabLayout->hasTab('blogs') && $tabLayout->getTab('blogs')->isVisibleToUser(XN_Profile::current())
                : (bool) W_Cache::getWidget('profiles')->config['showBlogsTab'];
        $this->tab = $hasTab ? 'blogs' : ($userIsOwner ? 'profile' : 'members');
    }
}
