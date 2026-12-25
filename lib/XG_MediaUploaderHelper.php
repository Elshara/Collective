<?php

/**
 * Useful functions for working with the Media Uploader.
 */
class XG_MediaUploaderHelper {

    /**
     * Returns the name of the action to use for new photos, videos, and music.
     *
     * @return string  new or newWithUploader
     */
    public static function action() {
        return W_Cache::getWidget('main')->config['hideBulkUploader'] == 'yes' ? 'new' : 'newWithUploader';
    }

    /**
     * Returns the size of the largest file that can be added, in megabytes.
     */
    public static function largestFileInMegabytes() {
        return (int) floor(Collective_Uploads::largestFile() / 1048576);
    }

    /**
     * Returns the attribute for a form with file fields or for an xg-uploader. Also adds the script and what it needs to know to the page.
     */
    public static function settings() {
        XG_HtmlLayoutHelper::addScript('/xn_resources/widgets/shared/js/uploads.js');
        XG_HtmlLayoutHelper::addData('xg_upload_data', array(
                'address' => Collective_Uploads::ADDRESS,
                'part' => Collective_Uploads::partSize(),
                'largest' => Collective_Uploads::largestFile(),
                'texts' => array(
                        'waiting' => xg_text('WAITING_TO_UPLOAD'), 'uploading' => xg_text('UPLOADING'), 'sent' => xg_text('UPLOADED'), 'adding' => xg_text('ADDING'), 'added' => xg_text('ADDED'),
                        'finishing' => xg_text('ADDING_WHEN_UPLOADED'), 'failed' => xg_text('UPLOAD_DID_NOT_WORK'), 'tooLarge' => xg_text('FILE_LARGER_THAN_N_MB', self::largestFileInMegabytes()),
                        'diskFull' => xg_text('NO_SPACE_LEFT_FOR_FILE'), 'signedOut' => xg_text('YOU_MUST_BE_SIGNED'), 'wrongType' => xg_text('FILE_TYPE_NOT_SUPPORTED'),
                        'cannotPlay' => xg_text('VIDEO_CANNOT_BE_PLAYED_HERE'), 'tooMany' => xg_text('CANNOT_ADD_MORE_ITEMS'))));
        return ' data-upload';
    }

    /**
     * Returns the value of the "accept" attribute of a file field.
     *
     * Phones convert pictures and videos to one of the listed types if necessary.
     *
     * @param $type string  photos, videos, or music
     */
    public static function acceptedTypes($type) {
        $types = array(
                'photos' => 'image/jpeg,image/png,image/gif,image/webp,image/avif',
                'videos' => 'video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.m4v,.webm,.ogv,.mov',
                'music' => 'audio/mpeg,audio/mp4,audio/aac,audio/ogg,audio/flac,audio/wav,audio/webm,.mp3,.m4a,.aac,.ogg,.oga,.opus,.flac,.wav,.weba');
        return $types[$type];
    }

    /**
     * Sets the HTTP status code and terminates the output.
     *
     * @param $approvalPending boolean  whether the uploaded content must be approved by an administrator
     */
    public static function exitWithSuccess($approvalPending) {
        header($approvalPending ? 'HTTP/1.1 202 Accepted' : 'HTTP/1.1 201 Created');
        exit;
    }

    /**
     * Sets the HTTP status code, outputs error XML, and terminates the script.
     *
     * @param $errorCode string  error code, e.g., 'media-uploader:2'
     * @param $details string  additional information about the problem
     */
    public static function exitWithError($errorCode, $details = '') {
        switch ($errorCode) {
            case 'media-uploader:1':
                header('HTTP/1.1 400 Bad Request');
                $description = 'An upload error occurred.';
                break;
            case 'media-uploader:2':
                header('HTTP/1.1 403 Forbidden');
                $description = 'User is not allowed to add content of this type.';
                break;
            case 'media-uploader:3':
                header('HTTP/1.1 403 Forbidden');
                $description = 'User is not a member of the network.';
                break;
            case 'media-uploader:4':
                header('HTTP/1.1 405 Method Not Allowed');
                header("Allow: POST");
                $description = 'Not a POST.';
                break;
            case 'media-uploader:5':
                header('HTTP/1.1 415 Unsupported Media Type');
                $description = 'Unsupported format.';
                break;
            case 'media-uploader:6':
                header('HTTP/1.1 500 Internal Server Error');
                $description = 'An exception occurred.';
                break;
            default:
                header('HTTP/1.1 500 Internal Server Error');
                $description = 'Unknown error code.';
                break;
        }
        header('Content-Type: text/xml');
        echo '<errors><error code="' . xg_xmlentities($errorCode) . '">' . xg_xmlentities(trim($description . ' ' . $details)) . '</error></errors>';
        exit;
    }

}
