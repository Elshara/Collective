<?php

/**
 * Shows the owner what the e-mails of the network look like, and sends examples.
 *
 * All names in the examples are those of the current user, and all content is made up, so nothing that members
 * have written for others appears here.
 */
class Admin_MessageHelper {

    const TEXT = "Lorem ipsum dolor sit amet, consectetur adipisici elit.\n\nSed eiusmod tempor incidunt ut labore et dolore magna aliqua: <b>1 & 2</b>.";

    /**
     * Returns the names of the e-mails: the name of the template, followed by a colon and the variant if there are several.
     *
     * @return array  e.g., "welcome" and "share:photo"
     */
    public static function getAllTypes() {
        return array_keys(self::senders(array()));
    }

    /**
     * Returns an e-mail without sending it.
     *
     * @param $type string  see getAllTypes()
     * @param $options array  sparse (whether to pretend that the network is new), custom_msg (whether the sender has written something)
     * @return array  subject, headers, text_body and html_body
     */
    public static function render($type, array $options = array()) {
        XG_Message::$storeInsteadOfSend = true;
        try {
            self::sendMessage($type, $options);
            if (! XG_Message::$storedMessages) { throw new Exception("No message: $type"); }
            return XG_Message::$storedMessages[0];
        } finally {
            XG_Message::$storeInsteadOfSend = false;
            XG_Message::$storedMessages = array();
        }
    }

    /**
     * Sends an example to the current user.
     *
     * @param $type string  see getAllTypes()
     * @param $options array  see render()
     */
    public static function sendMessage($type, array $options = array()) {
        XG_App::includeFileOnce('/lib/XG_Message.php');
        EventWidget::init();
        $senders = self::senders($options);
        if (! isset($senders[$type])) { throw new Exception("Unknown message: $type"); }
        XG_Message::$testing = true;
        XG_Message::$allowCaching = false;
        XG_MessageHelper::$forceSparse = $options['sparse'] ?? null;
        try {
            $senders[$type]();
        } finally {
            XG_Message::$testing = false;
            XG_Message::$allowCaching = true;
            XG_MessageHelper::$forceSparse = null;
        }
    }

    /** Returns a function for each type that sends the e-mail. */
    private static function senders(array $options) {
        $me = XN_Profile::current();
        $name = $me->screenName;
        $body = ($options['custom_msg'] ?? true) ? self::TEXT : '';
        $home = xg_absolute_url('/');
        $network = XN_Application::load()->name;
        $photo = self::sample('Photo');
        $video = self::sample('Video');
        $topic = self::sample('Topic');
        $post = self::sample('BlogPost');
        $comment = self::sample('Comment');
        $group = self::sample('Group', array('url' => 'example', 'memberCount' => 12));
        $event = self::sample('Event', array('startDate' => gmdate('Y-m-d\T19:30:00', time() + 86400), 'endDate' => gmdate('Y-m-d\T22:00:00', time() + 86400), 'location' => 'Lorem Ipsum', 'organizedBy' => $name));
        $notify = static function ($event, array $values) use ($name) { XG_Message_Notification::create($event, $values)->send($name); };
        $activity = static function ($text, $content, array $values = array()) use ($notify, $network, $me, $comment, $home) {
            $values += array('activity' => xg_text($text, xg_username($me), $content->title, $network), 'viewActivity' => xg_text('TO_VIEW_THE_NEW_COMMENT_VISIT'), 'content' => $content, 'comment' => $comment, 'url' => $home, 'unfollowLink' => $home);
            $notify(isset($values['type']) ? XG_Message_Notification::EVENT_FOLLOW_ACTIVITY : XG_Message_Notification::EVENT_ACTIVITY, $values);
        };
        $share = static function ($kind, $label) use ($body, $home, $name, $network) {
            $message = new XG_Message_Invitation_Share(xg_text('CHECK_OUT_TITLE_ON_APPNAME', $label, $network), $body, array('share_url' => $home, 'share_title' => $label, 'share_type' => $label, 'share_raw_type' => $kind, 'share_raw_description' => self::TEXT, 'share_content_author' => $kind === 'url' ? null : $name));
            $message->send($name, $name);
        };
        $invite = array('subject' => xg_text('COME_JOIN_ME_ON_X', $network), 'body' => $body, 'url' => $home);
        return array(
                'welcome' => static function () use ($notify, $me) { $notify(XG_Message_Notification::EVENT_WELCOME, array('profile' => $me)); },
                'accepted' => static function () use ($notify, $me) { $notify(XG_Message_Notification::EVENT_PENDING_ACCEPTED, array('profile' => $me)); },
                'user-message' => static function () use ($notify, $me, $body) { $notify(XG_Message_Notification::EVENT_USER_MESSAGE, array('profile' => $me, 'body' => $body)); },
                'friend-request' => static function () use ($notify, $me, $body) { $notify(XG_Message_Notification::EVENT_FRIEND_REQUEST, array('profile' => $me, 'body' => $body)); },
                'friend-accepted' => static function () use ($notify, $me) { $notify(XG_Message_Notification::EVENT_FRIEND_ACCEPTED, array('profile' => $me)); },
                'invitation' => static function () use ($invite, $name) { (new XG_Message_Invitation($invite))->send($name, $name); },
                'invitee-join' => static function () use ($notify, $me) { $notify(XG_Message_Notification::EVENT_JOIN, array('joiner' => $me)); },
                'group-invitation' => static function () use ($invite, $name, $group) { (new XG_Message_Group_Invitation($invite))->send($name, $name, $group); },
                'group-welcome' => static function () use ($notify, $me, $group) { $notify(XG_Message_Notification::EVENT_GROUP_WELCOME, array('profile' => $me, 'group' => $group)); },
                'group-broadcast' => static function () use ($me, $name, $body, $group) { (new XG_Message_Group_Broadcast($group->title, $body, $me, $group))->send($name); },
                'new-group-activity:topic' => static function () use ($name, $topic, $group, $home) { (new XG_Message_New_Group_Activity())->send($name, $topic, $group, $home, $home); },
                'new-group-activity:comment' => static function () use ($name, $comment, $group, $home) { (new XG_Message_New_Group_Activity())->send($name, $comment, $group, $home, $home); },
                'new-group-activity:member' => static function () use ($name, $group, $home) { (new XG_Message_New_Group_Activity())->send($name, self::sample('GroupMembership'), $group, $home, $home); },
                'event-invitation' => static function () use ($invite, $name, $event) { (new XG_Message_Event_Invitation($invite))->send($name, $name, $event); },
                'event-broadcast' => static function () use ($me, $name, $body, $event) { (new XG_Message_Event_Broadcast($event->title, $body, $me, $event))->send($name); },
                'share:photo' => static function () use ($share) { $share('photo', xg_text('PHOTO')); },
                'share:album' => static function () use ($share) { $share('album', xg_text('ALBUM')); },
                'share:video' => static function () use ($share) { $share('video', xg_text('VIDEO')); },
                'share:topic' => static function () use ($share) { $share('topic', xg_text('DISCUSSION')); },
                'share:post' => static function () use ($share) { $share('post', xg_text('BLOG_POST')); },
                'share:user' => static function () use ($share, $me) { $share('user', xg_username($me)); },
                'share:url' => static function () use ($share) { $share('url', xg_text('GROUP')); },
                'new-topic' => static function () use ($name, $topic, $home) { (new XG_Message_New_Topic())->send($name, $topic, $home, $home); },
                'notify-activity:photo' => static function () use ($activity, $photo) { $activity('USER_COMMENTED_ON_YOUR_OBJECT_TITLE_ON_X', $photo, array('activity' => xg_text('USER_COMMENTED_ON_YOUR_OBJECT_TITLE_ON_X', xg_username(XN_Profile::current()), xg_text('PHOTO'), $photo->title, XN_Application::load()->name), 'thumb' => self::picture())); },
                'notify-activity:profile' => static function () use ($activity, $network, $me) { $activity('X_ADDED_A_COMMENT_TO_YOUR_PAGE_ON_Y', User::load($me), array('activity' => xg_text('X_ADDED_A_COMMENT_TO_YOUR_PAGE_ON_Y', xg_username($me), $network))); },
                'notify-follow-activity:topic' => static function () use ($activity, $topic) { $activity('USER_REPLIED_TO_DISCUSSION_TITLE_ON_APPNAME', $topic, array('type' => xg_text('DISCUSSION'), 'viewActivity' => xg_text('TO_VIEW_THE_NEW_REPLY_VISIT'))); },
                'notify-follow-activity:post' => static function () use ($activity, $post) { $activity('X_ADDED_A_COMMENT_TO_THE_BLOG_POST_Y_ON_Z', $post, array('type' => 'blog post')); },
                'notify-moderate:photo' => static function () use ($notify, $photo, $home) { $notify(XG_Message_Notification::EVENT_MODERATION_NEW, array('content' => $photo, 'moderationUrl' => $home, 'thumb' => self::picture())); },
                'notify-moderate:comment' => static function () use ($notify, $comment, $home) { $notify(XG_Message_Notification::EVENT_MODERATION_NEW, array('content' => $comment, 'moderationUrl' => $home)); },
                'notify-moderate-decision' => static function () use ($notify, $video) { $notify(XG_Message_Notification::EVENT_MODERATION_DECISION, array('content' => $video, 'thumb' => self::picture())); },
                'notify-moderate-member' => static function () use ($notify, $me) { $notify(XG_Message_Notification::EVENT_MODERATION_MEMBER, array('joiner' => $me)); },
                'request-invitation' => static function () use ($me, $body) { XG_Message_Request_Invitation::create(array('body' => $body))->send($me); },
                'request-group-invitation' => static function () use ($me, $body, $group) { XG_Message_Request_Group_Invitation::create()->send($group, xg_username($me), $me->screenName, $body); },
                'broadcast' => static function () use ($me, $name, $body, $network) { (new XG_Message_Broadcast($network, $body, $me))->send($name); },
                'feedback' => static function () use ($me, $body, $network) { XG_Message_Feedback::create(array('body' => $body, 'heading' => xg_text('X_PROVIDED_THE_FOLLOWING_FEEDBACK_ON_Y', xg_username($me), $network)))->send($me->screenName); },
                'report-this' => static function () use ($me, $body, $home) { XG_Message_ReportThis::create(array('category' => xg_text('SPAM'), 'body' => $body, 'url' => $home))->send($me->screenName); },
                'from-banned' => static function () use ($me, $body) { XG_Message_From_Banned::create(array('body' => $body))->send($me); },
                'osapp-notification' => static function () use ($notify, $me, $body, $home) { $notify(XG_Message_Notification::EVENT_OSAPP_NOTIFICATION, array('profile' => $me, 'body' => $body, 'osAppTitle' => 'Lorem Ipsum', 'viewOSAppUrl' => $home)); },
                'changed-email-address:old' => static function () use ($me, $home) { (new XG_Message_ChangedEmailAddress())->send($me->email, $home); },
                'changed-email-address:new' => static function () use ($me) { (new XG_Message_ChangedEmailAddress())->send($me->email); });
    }

    /** Returns made-up content that is not stored. */
    private static function sample($type, array $attributes = array()) {
        $texts = array('Photo' => 'PHOTO', 'Video' => 'VIDEO', 'Topic' => 'DISCUSSION', 'BlogPost' => 'BLOG_POST', 'Group' => 'GROUP', 'Event' => 'EVENT');
        $content = W_Content::create($type);
        $content->title = isset($texts[$type]) ? xg_text($texts[$type]) : '';
        $content->description = 'Lorem ipsum dolor sit amet, consectetur <em>adipisici</em> elit, sed eiusmod tempor incidunt ut labore et dolore magna aliqua.';
        foreach ($attributes as $name => $value) { $content->my->$name = $value; }
        return $content;
    }

    private static function picture() {
        return xg_absolute_url(xg_cdn(W_Cache::getWidget('groups')->buildResourceUrl('gfx/avatar-group.svg')));
    }
}
