<?php

/**
 * Useful functions for working with privacy.
 */
class XG_PrivacyHelper {

    /**
     * Types of content that everybody may find in a public network. Everything else, such as comments, messages,
     * invitations and the answers of members to profile questions, is always marked as private.
     */
    const PUBLIC_TYPES = array('ActivityLogItem', 'Album', 'AudioAttachment', 'BlogArchive', 'BlogPost', 'Category', 'Event', 'EventAttendee', 'EventCalendar',
            'Group', 'GroupIcon', 'ImageAttachment', 'Note', 'Page', 'PageLayout', 'Photo', 'Playlist', 'Topic', 'Track', 'UploadedFile', 'Video', 'VideoAttachment', 'VideoPreviewFrame');

    /** Attributes that keep content private in a public network: array(name => values) */
    const PRIVATE_VALUES = array('visibility' => array('friends', 'me', 'A'), 'approved' => array('N'), 'excludeFromPublicSearch' => array('Y'),
            'enableProfileUsage' => array('off')); // of songs that the uploader wants to keep to themselves

    /** Marks the existing content as private, or as public unless it has a stricter rule of its own. Search engines are only told about public content. */
    public static function setContentPrivacy($isPrivate) {
        Collective_Content::setPrivacy($isPrivate, self::PUBLIC_TYPES, self::PRIVATE_VALUES);
        XG_Cache::invalidate(XG_Cache::INVALIDATE_ALL);
    }
}
