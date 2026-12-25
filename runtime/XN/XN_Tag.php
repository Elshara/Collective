<?php
/**
 * A keyword that a member has given to a content object.
 */
class XN_Tag {

    public $name;
    public $ownerName;
    public $contentId;
    public $createdDate;

    public function __construct($name, $ownerName = null, $contentId = null, $createdDate = null) {
        $this->name = $name;
        $this->ownerName = $ownerName;
        $this->contentId = $contentId;
        $this->createdDate = $createdDate;
    }

    public function __toString() {
        return (string) $this->name;
    }

    /**
     * Splits what a member typed into tags: red, "dark blue" green gives red, dark blue and green.
     *
     * If the text contains a comma or semicolon outside quotation marks, only those separate tags, so that
     * "new york, paris" is two tags; otherwise spaces do.
     */
    public static function parseTagString($text) {
        $text = trim(preg_replace('/\s+/u', ' ', strtr((string) $text, array('“' => '"', '”' => '"'))));
        if ($text === '') { return array(); }
        $hasCommas = (bool) preg_match('/[,;]/', preg_replace('/"[^"]*"/', '', $text));
        preg_match_all($hasCommas ? '/"([^"]*)"|([^,;"]+)/u' : '/"([^"]*)"|([^\s"]+)/u', $text, $matches, PREG_SET_ORDER);
        $tags = array();
        foreach ($matches as $match) {
            $tag = trim($match[1] !== '' ? $match[1] : ($match[2] ?? ''));
            if ($tag !== '' && ! isset($tags[mb_strtolower($tag)])) { $tags[mb_strtolower($tag)] = $tag; }
        }
        return array_values($tags);
    }

    /** Returns the names of the given XN_Tag objects. */
    public static function tagNamesFromTags($tags) {
        $names = array();
        foreach ((array) $tags as $tag) { $names[] = is_object($tag) ? $tag->name : $tag; }
        return $names;
    }

    /** Adds tags by the current user to an object. */
    public static function addTags($object, $tagString) {
        $owner = XN_Profile::current()->screenName;
        $id = Collective_Content::toNumber(is_object($object) ? $object->id : $object);
        if (! $owner || ! $id) { throw new XN_Exception('Only signed-in members can tag stored objects'); }
        foreach (self::parseTagString($tagString) as $tag) {
            $tag = mb_substr($tag, 0, 120);
            Collective_Db::insertIgnore('content_tag', array('content_id' => $id, 'owner' => $owner, 'name' => $tag, 'raw_name' => $tag, 'created' => time()));
        }
        Collective_Search::reindexObject($id);
    }

    /** Removes tags that the current user gave to an object. */
    public static function deleteTags($object, $tagString) {
        $owner = XN_Profile::current()->screenName;
        $id = Collective_Content::toNumber(is_object($object) ? $object->id : $object);
        foreach (self::parseTagString($tagString) as $tag) {
            Collective_Db::exec('DELETE FROM {content_tag} WHERE content_id = ? AND owner = ? AND name = ?', array($id, $owner, mb_substr($tag, 0, 120)));
        }
        Collective_Search::reindexObject($id);
    }
}
