<?php
/**
 * Cleans HTML that members have written, so that it cannot do anything but display something.
 *
 * It lets through only elements and attributes that are known to be harmless and writes everything else
 * anew: text is always escaped and every element is closed. Whatever a browser makes of the result, it
 * therefore finds no other elements than the ones listed here.
 */
final class Collective_Html {

    /** Elements and the attributes they may have, in addition to those in EVERYWHERE. */
    const ELEMENTS = array(
            'a' => array('href', 'target', 'rel', 'name'), 'abbr' => array(), 'acronym' => array(), 'address' => array(), 'article' => array(), 'aside' => array(),
            'audio' => array('src', 'controls', 'loop', 'preload'), 'b' => array(), 'bdi' => array(), 'bdo' => array(), 'big' => array(), 'blockquote' => array('cite'), 'br' => array('clear'),
            'caption' => array('align'), 'center' => array(), 'cite' => array(), 'code' => array(), 'col' => array('span', 'width', 'align', 'valign'), 'colgroup' => array('span', 'width', 'align', 'valign'),
            'dd' => array(), 'del' => array('cite', 'datetime'), 'details' => array('open'), 'dfn' => array(), 'div' => array('align'), 'dl' => array(), 'dt' => array(), 'em' => array(),
            'figcaption' => array(), 'figure' => array(), 'font' => array('color', 'face', 'size'), 'footer' => array(),
            'h1' => array('align'), 'h2' => array('align'), 'h3' => array('align'), 'h4' => array('align'), 'h5' => array('align'), 'h6' => array('align'), 'header' => array(), 'hr' => array('align', 'size', 'width', 'noshade'),
            'i' => array(), 'img' => array('src', 'alt', 'width', 'height', 'align', 'border', 'hspace', 'vspace'), 'ins' => array('cite', 'datetime'), 'kbd' => array(), 'li' => array('value', 'type'), 'mark' => array(),
            'ol' => array('start', 'type', 'reversed'), 'p' => array('align'), 'picture' => array(), 'pre' => array(), 'q' => array('cite'), 's' => array(), 'samp' => array(), 'section' => array(), 'small' => array(),
            'source' => array('src', 'type'), 'span' => array(), 'strike' => array(), 'strong' => array(), 'sub' => array(), 'summary' => array(), 'sup' => array(),
            'table' => array('align', 'bgcolor', 'border', 'cellpadding', 'cellspacing', 'width'), 'tbody' => array('align', 'valign'), 'td' => array('align', 'bgcolor', 'colspan', 'height', 'nowrap', 'rowspan', 'valign', 'width'),
            'tfoot' => array('align', 'valign'), 'th' => array('align', 'bgcolor', 'colspan', 'height', 'nowrap', 'rowspan', 'scope', 'valign', 'width'), 'thead' => array('align', 'valign'), 'time' => array('datetime'),
            'tr' => array('align', 'bgcolor', 'valign'), 'tt' => array(), 'u' => array(), 'ul' => array('type'), 'var' => array(), 'video' => array('src', 'poster', 'width', 'height', 'controls', 'loop', 'muted', 'preload'), 'wbr' => array());

    const EVERYWHERE = array('title', 'style', 'class', 'lang', 'dir');

    const EMPTY_ELEMENTS = array('br' => 1, 'col' => 1, 'hr' => 1, 'img' => 1, 'source' => 1, 'wbr' => 1);

    /** Elements whose content is not text for readers. It is dropped with them. */
    const DROPPED_WITH_CONTENT = array('script' => 1, 'style' => 1, 'iframe' => 1, 'noembed' => 1, 'noframes' => 1, 'noscript' => 1, 'textarea' => 1, 'title' => 1, 'xmp' => 1, 'svg' => 1, 'math' => 1, 'template' => 1, 'select' => 1, 'object' => 1, 'applet' => 1);

    /** Classes that the editor uses. Others could make text look like a part of the page, e.g., like the sign-in form. */
    const CLASSES = array('left' => 1, 'right' => 1, 'align-left' => 1, 'align-right' => 1, 'align-center' => 1, 'yui-img' => 1, 'collective_embed' => 1);

    /** Elements that end an open paragraph. */
    const BLOCKS = array('address' => 1, 'article' => 1, 'aside' => 1, 'blockquote' => 1, 'center' => 1, 'details' => 1, 'div' => 1, 'dl' => 1, 'figcaption' => 1, 'figure' => 1, 'footer' => 1,
            'h1' => 1, 'h2' => 1, 'h3' => 1, 'h4' => 1, 'h5' => 1, 'h6' => 1, 'header' => 1, 'hr' => 1, 'ol' => 1, 'p' => 1, 'pre' => 1, 'section' => 1, 'summary' => 1, 'table' => 1, 'ul' => 1);

    /** Opening one of these ends an open element of the listed kinds, but only up to one of the elements after them. */
    const ENDS = array(
            'li' => array(array('li'), array('ul', 'ol')), 'dt' => array(array('dt', 'dd'), array('dl')), 'dd' => array(array('dt', 'dd'), array('dl')),
            'tr' => array(array('tr', 'caption', 'colgroup'), array('table')), 'td' => array(array('td', 'th'), array('tr', 'table')), 'th' => array(array('td', 'th'), array('tr', 'table')),
            'thead' => array(array('thead', 'tbody', 'tfoot', 'caption', 'colgroup'), array('table')), 'tbody' => array(array('thead', 'tbody', 'tfoot', 'caption', 'colgroup'), array('table')),
            'tfoot' => array(array('thead', 'tbody', 'tfoot', 'caption', 'colgroup'), array('table')), 'a' => array(array('a'), array()));

    /** Elements that mean something only inside a table. */
    const TABLE_PARTS = array('caption' => 1, 'col' => 1, 'colgroup' => 1, 'tbody' => 1, 'td' => 1, 'tfoot' => 1, 'th' => 1, 'thead' => 1, 'tr' => 1);

    const DEEPEST_NESTING = 60;

    /** What a value in a style attribute may consist of: numbers, colors, keywords and font names. */
    const STYLE_VALUE = '/^(?:[\w\s.,%#"\'!+-]|\b(?:rgb|rgba|hsl|hsla)\([\d\s.,%\/deg]+\))*$/i';

    const STYLES = array('background-color' => 1, 'border' => 1, 'border-bottom' => 1, 'border-collapse' => 1, 'border-color' => 1, 'border-left' => 1, 'border-radius' => 1, 'border-right' => 1, 'border-spacing' => 1,
            'border-style' => 1, 'border-top' => 1, 'border-width' => 1, 'clear' => 1, 'color' => 1, 'direction' => 1, 'float' => 1, 'font' => 1, 'font-family' => 1, 'font-size' => 1, 'font-style' => 1, 'font-variant' => 1,
            'font-weight' => 1, 'height' => 1, 'letter-spacing' => 1, 'line-height' => 1, 'list-style' => 1, 'list-style-type' => 1, 'margin' => 1, 'margin-bottom' => 1, 'margin-left' => 1, 'margin-right' => 1,
            'margin-top' => 1, 'max-width' => 1, 'padding' => 1, 'padding-bottom' => 1, 'padding-left' => 1, 'padding-right' => 1, 'padding-top' => 1, 'text-align' => 1, 'text-decoration' => 1, 'text-indent' => 1,
            'text-transform' => 1, 'vertical-align' => 1, 'white-space' => 1, 'width' => 1, 'word-spacing' => 1);

    /**
     * Returns harmless HTML.
     *
     * @param bool $isTrusted  whether the author is an administrator, whose links count as recommendations of the network
     */
    public static function clean(?string $html, bool $isTrusted = false): string {
        $html = str_replace("\0", '', Collective_Text::clean($html));
        $length = strlen($html);
        $output = '';
        $open = array();
        $position = 0;
        while ($position < $length) {
            $start = strpos($html, '<', $position);
            if ($start === false) { $start = $length; }
            if ($start > $position) { $output .= self::text(substr($html, $position, $start - $position)); }
            if ($start === $length) { break; }
            $position = $start;
            // Comments, declarations, processing instructions
            if (preg_match('/\G<!--(?:-?>|.*?--!?>|.*$)/s', $html, $match, 0, $position) || preg_match('@\G<(?:[!?]|/[^a-z])[^>]*(?:>|$)@i', $html, $match, 0, $position)) {
                $position += strlen($match[0]);
                continue;
            }
            $tag = self::readTag($html, $position);
            if (! $tag) { $output .= '&lt;'; $position++; continue; }
            list($name, $isEnd, $attributes, $position) = $tag;
            if ($isEnd) {
                if (in_array($name, $open, true)) { $output .= self::close($open, $name); }
                continue;
            }
            if ($name === 'embed' || $name === 'iframe' || $name === 'object') {
                if ($name === 'embed') { $inner = ''; } else { list($inner, $position) = self::skip($html, $name, $position); }
                $embed = Collective_Embed::fromElement($name, $attributes, $inner);
                if ($embed && count($open) < self::DEEPEST_NESTING) { $output .= $embed->html(); }
                continue;
            }
            if (isset(self::DROPPED_WITH_CONTENT[$name])) { list(, $position) = self::skip($html, $name, $position); continue; }
            if (! isset(self::ELEMENTS[$name])) { continue; }
            if (isset(self::TABLE_PARTS[$name]) && ! in_array('table', $open, true)) { continue; }
            if (isset(self::BLOCKS[$name])) { $output .= self::closeUpTo($open, array('p'), array('td', 'th', 'caption', 'table')); }
            if (isset(self::ENDS[$name])) { $output .= self::closeUpTo($open, self::ENDS[$name][0], self::ENDS[$name][1]); }
            $attributes = self::attributes($name, $attributes, $isTrusted);
            if ($attributes === null) { continue; }
            if (isset(self::EMPTY_ELEMENTS[$name])) { $output .= '<' . $name . $attributes . '/>'; continue; }
            if (count($open) >= self::DEEPEST_NESTING) { continue; }
            $output .= '<' . $name . $attributes . '>';
            $open[] = $name;
        }
        while ($open) { $output .= '</' . array_pop($open) . '>'; }
        return $output;
    }

    /** Text between tags. Entities are decoded first, so that they are written in one way only. */
    private static function text(string $text): string {
        return str_replace("\xc2\xa0", '&#160;', htmlspecialchars(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }

    /**
     * Reads a tag the way browsers do.
     *
     * @return array|null  name, whether it is an end tag, attributes and the position after it; or null if this is not a complete tag
     */
    private static function readTag(string $html, int $position): ?array {
        if (! preg_match('@\G<(/?)([a-z][^\s/>]*)@i', $html, $match, 0, $position)) { return null; }
        $name = strtolower($match[2]);
        $position += strlen($match[0]);
        $length = strlen($html);
        $attributes = array();
        while (true) {
            $position += strspn($html, " \t\r\n\f/", $position);
            if ($position >= $length) { return null; }
            if ($html[$position] === '>') { return array($name, $match[1] !== '', $attributes, $position + 1); }
            $nameLength = 1 + strcspn($html, " \t\r\n\f/>=", $position + 1);
            $attribute = strtolower(substr($html, $position, $nameLength));
            $position += $nameLength;
            $afterSpace = $position + strspn($html, " \t\r\n\f", $position);
            $value = '';
            if ($afterSpace < $length && $html[$afterSpace] === '=') {
                $position = $afterSpace + 1;
                $position += strspn($html, " \t\r\n\f", $position);
                if ($position >= $length) { return null; }
                $quote = $html[$position];
                if ($quote === '"' || $quote === "'") {
                    $end = strpos($html, $quote, $position + 1);
                    if ($end === false) { return null; }
                    $value = substr($html, $position + 1, $end - $position - 1);
                    $position = $end + 1;
                } else {
                    $valueLength = strcspn($html, " \t\r\n\f>", $position);
                    $value = substr($html, $position, $valueLength);
                    $position += $valueLength;
                }
            }
            if (! isset($attributes[$attribute])) { $attributes[$attribute] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
        }
    }

    /** Returns the content of an element and the position after its end. */
    private static function skip(string $html, string $name, int $position): array {
        if (! preg_match('@</' . $name . '(?=[\s/>])[^>]*(?:>|$)@i', $html, $match, PREG_OFFSET_CAPTURE, $position)) { return array(substr($html, $position), strlen($html)); }
        return array(substr($html, $position, $match[0][1] - $position), $match[0][1] + strlen($match[0][0]));
    }

    /** Closes the innermost open element with the given name and everything in it. */
    private static function close(array &$open, string $name): string {
        $output = '';
        do {
            $last = array_pop($open);
            $output .= '</' . $last . '>';
        } while ($last !== $name);
        return $output;
    }

    /** Closes the innermost open element of the given kinds, unless one of the boundaries is in between. */
    private static function closeUpTo(array &$open, array $names, array $boundaries): string {
        for ($i = count($open) - 1; $i >= 0; $i--) {
            if (in_array($open[$i], $names, true)) {
                $output = '';
                while (count($open) > $i) { $output .= '</' . array_pop($open) . '>'; }
                return $output;
            }
            if (in_array($open[$i], $boundaries, true)) { break; }
        }
        return '';
    }

    /** Returns the attributes to write, or null to leave out the element. */
    private static function attributes(string $name, array $attributes, bool $isTrusted): ?string {
        $kept = array();
        foreach ($attributes as $attribute => $value) {
            if (! in_array($attribute, self::ELEMENTS[$name], true) && ! in_array($attribute, self::EVERYWHERE, true)) { continue; }
            switch ($attribute) {
                case 'href': $value = self::address($value, array('http', 'https', 'mailto', 'tel', 'ftp', 'webcal')); break;
                case 'src': case 'poster': case 'cite': $value = self::address($value, array('http', 'https')); break;
                case 'style': $value = self::style($value); break;
                case 'class': $value = implode(' ', array_filter(preg_split('/\s+/', $value), static fn ($class) => isset(self::CLASSES[$class]))); break;
                case 'target': $value = strtolower($value) === '_blank' ? '_blank' : ''; break;
                case 'name': $value = preg_match('/^[\w-]{1,60}$/', $value) ? $value : ''; break; // for links within a text
                case 'width': case 'height': case 'border': case 'size': case 'hspace': case 'vspace': $value = preg_match('/^\s*(\d{1,4}%?)/', $value, $match) ? $match[1] : ''; break;
                case 'open': case 'controls': case 'loop': case 'muted': case 'noshade': case 'nowrap': case 'reversed': $value = $attribute; break;
                case 'rel': $value = ''; break; // see below
                default: $value = preg_match('/[<>\\\\]|:\/\//', $value) && $attribute !== 'alt' && $attribute !== 'title' ? '' : $value;
            }
            if ($value !== '' || $attribute === 'alt') { $kept[$attribute] = $value; }
        }
        if ($name === 'img') {
            if (! isset($kept['src'])) { return null; }
            $kept += array('alt' => '', 'loading' => 'lazy');
        } elseif ($name === 'source') {
            if (! isset($kept['src'])) { return null; }
        } elseif ($name === 'video' || $name === 'audio') {
            $kept['controls'] = 'controls';
            $kept['preload'] = 'metadata';
        } elseif ($name === 'a' && isset($kept['href'])) {
            $relation = array();
            if (! $isTrusted && self::isForeign($kept['href'])) { array_push($relation, 'nofollow', 'ugc'); } // tells search engines that a member, not the network, recommends the page
            if (isset($kept['target'])) { $relation[] = 'noopener'; }
            if ($relation) { $kept['rel'] = implode(' ', $relation); }
        }
        $html = '';
        foreach ($kept as $attribute => $value) { $html .= ' ' . $attribute . '="' . htmlspecialchars($value, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8') . '"'; }
        return $html;
    }

    /** Whether an address belongs to another website. */
    public static function isForeign(string $url): bool {
        if (! preg_match('@^(?:https?:)?//([^/?#:]+)@i', $url, $match)) { return false; }
        return strtolower($match[1]) !== preg_replace('/:\d+$/', '', Collective_Request::host());
    }

    /**
     * Returns the address if it has one of the given schemes or none, otherwise ''.
     *
     * Browsers skip spaces, line ends and control characters in the scheme, so they do not count here either.
     */
    public static function address(string $url, array $schemes): string {
        $url = trim(preg_replace('/[\x00-\x1f\x7f]+/', '', $url));
        if (preg_match('@^([^/?#]*?):@', $url, $match) && ! in_array(strtolower(preg_replace('/\s+/u', '', $match[1])), $schemes, true)) { return ''; }
        return str_replace(' ', '%20', $url);
    }

    /** Keeps the harmless parts of a style attribute: nothing that loads something or moves over other parts of the page. */
    private static function style(string $style): string {
        $kept = array();
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) < 2) { continue; }
            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            if (! isset(self::STYLES[$property]) || $value === '' || strlen($value) > 200 || ! preg_match(self::STYLE_VALUE, $value)) { continue; }
            if (strncmp($property, 'margin', 6) === 0 && strpos($value, '-') !== false) { continue; }
            $kept[] = $property . ':' . $value;
        }
        return implode(';', $kept);
    }
}
