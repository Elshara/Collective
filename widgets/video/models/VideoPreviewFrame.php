<?php

/**
 * Content object containing the binary data for the video's preview frame.
 */
class VideoPreviewFrame extends W_Model {

    /**
     * ID of the associated Video object. May be temporarily optional during
     * construction, but should be set ASAP.
     *
     * @var XN_Attribute::STRING optional
     */
    public $video;

    /**
     * System attribute marking whether to make the content available on the pivot and search results.
     *
     * @var XN_Attribute::STRING
     */
    public $isPrivate;

    /**
     * Which mozzle created this object? May be temporarily optional during
     * construction, but should be set ASAP.
     *
     * @var XN_Attribute::STRING optional
     */
    public $mozzle;


    /** xn-ignore-start 2365cb7691764f05894c2de6698b7da0 **/
/** You can put any additional property definitions
  * anywhere you want but other code (other variables,
  * methods, etc.) should go below here */


    public static function create($video, $postVariableName) {
        $previewFrame = W_Content::create('VideoPreviewFrame');
        $previewFrame->my->mozzle = W_Cache::current('W_Widget')->dir;
        $previewFrame->my->video = $video->id;
        $previewFrame->isPrivate = $video->isPrivate;
        $previewFrame->set('data', $_POST[$postVariableName], XN_Attribute::UPLOADEDFILE);
        return $previewFrame;
    }

    /**
     * Creates the picture of a video from data that have been fetched from another website.
     *
     * @param $video W_Content  the Video
     * @param $data string  contents of the image file
     * @param $title string  title of the video, for the name of the file
     */
    public static function createFromData($video, $data, $title) {
        $previewFrame = W_Content::create('VideoPreviewFrame');
        $previewFrame->my->mozzle = W_Cache::current('W_Widget')->dir;
        $previewFrame->isPrivate = $video->isPrivate;
        $name = Collective_Text::slug((string) $title);
        W_Content::unwrap($previewFrame)->_attachFile(Collective_Files::storeData($data, ($name === '' ? 'video' : $name) . '.jpg'));
        return $previewFrame;
    }

/** You can put any additional property definitions
  * anywhere you want but other code (other variables,
  * methods, etc.) should go above here */
/** xn-ignore-end 2365cb7691764f05894c2de6698b7da0 **/

}