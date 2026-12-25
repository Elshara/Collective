<?php

/**
 * Text boxes with buttons for bold text, links, pictures and lists (see editor.js).
 *
 * Without scripts they are ordinary text boxes in which people can use simple HTML.
 */
class XG_EditorHelper {

    /**
     * Returns the attributes for a <textarea> that is to become an editor.
     *
     * @param $options array
     *         isPage: whether the text is a page or an article: with headings, alignment and lines (default: false)
     *         isHtml: whether the text is stored as HTML. By default line breaks count, as in xg_nl2br()
     *         withFiles: whether files other than pictures can be added to the text (default: false)
     *         maxLength: the largest number of characters
     * @return string  HTML that starts with a space
     */
    public static function attributes($options = array()) {
        XG_HtmlLayoutHelper::addData('xg_editor_data', self::data());
        XG_HtmlLayoutHelper::addScript('/xn_resources/widgets/shared/js/editor.js');
        return ' data-editor="' . xnhtmlentities(json_encode((object) array_filter($options))) . '"';
    }

    /** What the script needs to know for all editors of a page. */
    private static function data() {
        return array(
            'upload' => W_Cache::getWidget('main')->buildUrl('content', 'upload', array('xn_out' => 'json')),
            'parts' => array('address' => Collective_Uploads::ADDRESS, 'part' => Collective_Uploads::partSize(), 'largest' => Collective_Uploads::largestFile()),
            'sender' => xg_cdn('/xn_resources/widgets/shared/js/uploads.js'),
            'texts' => array(
                'tools' => xg_text('EDITOR_TOOLS'), 'bold' => xg_text('BOLD'), 'italic' => xg_text('ITALIC'), 'strike' => xg_text('STRIKETHROUGH'), 'heading' => xg_text('HEADING'), 'subheading' => xg_text('SUBHEADING'),
                'link' => xg_text('ADD_LINK'), 'image' => xg_text('ADD_PICTURE'), 'embed' => xg_text('EMBED_VIDEO_OR_CODE'), 'file' => xg_text('UPLOAD_A_FILE'), 'bullets' => xg_text('BULLETED_LIST'), 'numbers' => xg_text('NUMBERED_LIST'),
                'quote' => xg_text('QUOTATION'), 'left' => xg_text('ALIGN_LEFT'), 'center' => xg_text('ALIGN_CENTER'), 'right' => xg_text('ALIGN_RIGHT'), 'line' => xg_text('INSERT_HR'), 'clear' => xg_text('REMOVE_FORMATTING'), 'source' => xg_text('EDIT_AS_HTML'),
                'address' => xg_text('ADDRESS_OF_PAGE'), 'pictureFile' => xg_text('PICTURE_FROM_THIS_DEVICE'), 'pictureAddress' => xg_text('OR_ADDRESS_OF_PICTURE'), 'description' => xg_text('DESCRIBE_PICTURE_FOR_PEOPLE_AND_SEARCH_ENGINES'),
                'embedCode' => xg_text('ADDRESS_OF_VIDEO_OR_HTML_CODE'), 'embedded' => xg_text('EMBEDDED_CONTENT'), 'size' => xg_text('PICTURE_SIZE'), 'small' => xg_text('SMALL'), 'medium' => xg_text('MEDIUM'), 'large' => xg_text('LARGE'), 'position' => xg_text('PICTURE_POSITION'), 'inText' => xg_text('PICTURE_WITHIN_TEXT'),
                'ok' => xg_text('OK'), 'cancel' => xg_text('CANCEL'), 'remove' => xg_text('REMOVE'), 'uploading' => xg_text('UPLOADING'), 'failed' => xg_text('UPLOAD_DID_NOT_WORK'),
                'tooLarge' => xg_text('FILE_LARGER_THAN_N_MB', XG_MediaUploaderHelper::largestFileInMegabytes()), 'tooLong' => xg_text('TEXT_TOO_LONG', '{length}', '{maximum}')));
    }
}
