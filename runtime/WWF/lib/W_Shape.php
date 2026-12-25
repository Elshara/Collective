<?php
/**
 * What a model declares about its attributes. It is written in the comments above them:
 *
 *     * @var XN_Attribute::STRING optional      type
 *     * @rule length 1,200                      limits
 *     * @rule choice 1,1                        must be one of those in $visibility_choices
 *     * @feature indexing text                  can be searched
 */
class W_Shape {

    /** @var stdClass[]  each with name, type, isOptional, rules and features (arrays of objects with name and arg) */
    public $attrs = array();
    private $types = null;

    /** Reads a model from its file, as PHP can be set up to discard comments. */
    public static function fromFile($path) {
        $shape = new W_Shape();
        $code = preg_replace('/xn-ignore-start.*?xn-ignore-end/su', '', (string) file_get_contents($path));
        preg_match_all('@/\*\*((?:[^*]|\*(?!/))*)\*/\s*public\s+\$(\w+)@', $code, $matches, PREG_SET_ORDER);
        foreach ($matches as list(, $comment, $name)) {
            if (! preg_match('/\*\s*@var\s+(?:XN_Attribute::)?(\w+)([^\n]*)/', $comment, $match)) { continue; }
            $attribute = new stdClass();
            $attribute->name = $name;
            $attribute->type = defined('XN_Attribute::' . strtoupper($match[1])) ? constant('XN_Attribute::' . strtoupper($match[1])) : XN_Attribute::STRING;
            if ($match[1] === 'bool') { $attribute->type = XN_Attribute::BOOLEAN; }
            $attribute->isOptional = strpos($match[2], 'optional') !== false;
            $attribute->rules = self::annotations('rule', $comment);
            $attribute->features = self::annotations('feature', $comment);
            $shape->attrs[] = $attribute;
        }
        return $shape;
    }

    private static function annotations($kind, $comment) {
        $annotations = array();
        preg_match_all('/\*\s*@' . $kind . '\s+(\w+)[ \t]*([^\s]*)/', $comment, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $annotation = new stdClass();
            $annotation->name = $match[1];
            $annotation->arg = $match[2];
            $annotations[] = $annotation;
        }
        return $annotations;
    }

    /** Returns the types as name => type. */
    public function types() {
        if ($this->types === null) {
            $this->types = array();
            foreach ($this->attrs as $attribute) { $this->types[$attribute->name] = $attribute->type; }
        }
        return $this->types;
    }
}
