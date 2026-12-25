<?php

XG_App::includeFileOnce('/lib/XG_Message.php');

class Video_MessagingHelper {

    public static $testing = FALSE;
    public static $testMessageRecipients = array();

    public static function videoApproved($video) {
        self::sendWasModeratedNotification($video);
    }

    public static function videoRejected($video) {
        self::sendWasModeratedNotification($video);
    }

    public static function commentCreated($comment, $video) {
        if ($comment->contributorName == $video->contributorName) {
            return;
        }
        $app = XN_Application::load();
        W_Cache::current('W_Widget')->includeFileOnce('/lib/helpers/Video_VideoHelper.php');
        $thumbUrl = Video_VideoHelper::previewFrameUrl($video);
        $opts = array('viewActivity' => xg_text('TO_VIEW_THE_NEW_COMMENT_VISIT'),
                      'activity' => mb_strlen($video->title) ? xg_text('USER_COMMENTED_ON_YOUR_OBJECT_TITLE_ON_X',xg_username(XN_Profile::current()),
                                $video->type, $video->title, $app->name)
                                : xg_text('USER_COMMENTED_ON_YOUR_OBJECT_ON_X',xg_username(XN_Profile::current()),
                                $video->type, $app->name),
                      'content' => $video,
                      'comment' => $comment,
                      'reason' => xg_text('SOMEBODY_COMMENTED_VIDEO_ADDED_TO_X',$app->name),
                      'url' => W_Cache::current('W_Widget')->buildUrl('video', 'show', array('id' => $video->id)),
                      'thumb' => $thumbUrl);
        XG_Message_Notification::create(XG_Message_Notification::EVENT_ACTIVITY, $opts)->send($video->contributorName);
    }

    public static function videoAwaitingApproval($video, $contributorName) {
        self::sendModerateNotification($video, self::buildUrl('video', 'listForApproval'));
    }

    private static function buildUrl($controller, $action, $qs = NULL) {
        if (self::$testing) { return 'test'; }
        return W_Cache::current('W_Widget')->buildUrl($controller, $action, $qs);
    }

    /**
     * Sends a message about a new content object that needs to be moderated,
     * to the site owner and administrators.
     *
     * @param $content XN_Content|W_Content The new content object
     * @param $moderationUrl string URL of the moderation page where the object can be approved or deleted
     */
    public static function sendModerateNotification($content, $moderationUrl) {
        $app = XN_Application::load();
        W_Cache::getWidget('video')->includeFileOnce('/lib/helpers/Video_VideoHelper.php');
        $thumbUrl = Video_VideoHelper::previewFrameUrl($content);
        $opts = array('content' => $content,
                      'moderationUrl' => $moderationUrl,
                      'thumb' => $thumbUrl,
                      'reason' => xg_text('SOMEBODY_UPLOADED_VIDEO_TO_X', $app->name));
        XG_Message_Notification::create(XG_Message_Notification::EVENT_MODERATION_NEW, $opts)
                ->send($app->ownerName, TRUE /* sendToAdmins */);
    }

    /**
     * Sends a message about whether a content object has been approved or will be deleted,
     * to the person who created it.
     *
     * @param $content XN_Content|W_Content The content object that has been approved or will be deleted
     */
    public static function sendWasModeratedNotification($content) {
        if ($content->my->approved == 'N') { return; } // BAZ-3017 [Jon Aquino 2007-05-21]
        W_Cache::getWidget('video')->includeFileOnce('/lib/helpers/Video_VideoHelper.php');
        $thumbUrl = Video_VideoHelper::previewFrameUrl($content);
        $opts = array('content' => $content,
                      'thumb' => $thumbUrl);
        XG_Message_Notification::create(XG_Message_Notification::EVENT_MODERATION_DECISION, $opts)->send($content->contributorName);
    }

}