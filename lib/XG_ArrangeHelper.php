<?php

/**
 * Forms for arranging the boxes of a page: by dragging, or with a menu on each box, which also works without scripts.
 *
 * The form sends items[] (key and ID of each box, from top to bottom), places[] (the place of each of them), and move if
 * scripts do not run: the number of the box that is to change places with its neighbour, and the direction, e.g., 4:-1
 */
class XG_ArrangeHelper {

    /**
     * Returns the boxes at one place of the page.
     *
     * @param $place string  name of the place, e.g., left
     * @param $places array  the places of the page: name => label
     * @param $boxes array  list of array(key, id, title, about, icon: see xg_icon(), places: where the box fits, feature: name of
     *         the widget that can be switched off, or empty, isRepeatable, isFixed: whether it must be somewhere on the page)
     * @param $number integer  number of the first box; will be increased
     * @return string  HTML
     */
    public static function place($place, $places, $boxes, &$number) {
        $html = '<section class="is-' . $place . '"><h3>' . xnhtmlentities($places[$place]) . '</h3><ul data-sortable="modules" data-place="' . $place . '">';
        foreach ($boxes as $box) {
            $options = '';
            foreach ($places as $value => $label) {
                if (in_array($value, $box['places']) || ($value === 'none' && ! $box['isFixed'])) {
                    $options .= '<option value="' . $value . '"' . ($value === $place ? ' selected' : '') . '>' . xnhtmlentities($label) . '</option>';
                }
            }
            $html .= '<li' . ($box['feature'] ? ' data-feature="' . xnhtmlentities($box['feature']) . '"' : '') . ($box['isRepeatable'] ? ' data-repeatable' : '') . ' title="' . xnhtmlentities($box['about']) . '">'
                    . '<input type="hidden" name="items[]" value="' . xnhtmlentities($box['key'] . ':' . $box['id']) . '">' . xg_icon($box['icon']) . ' <b>' . xnhtmlentities($box['title']) . '</b>'
                    . '<details class="xg_menu"><summary aria-label="' . xg_html('MOVE_X', xnhtmlentities($box['title'])) . '">' . xg_icon('more') . '</summary><div>'
                    . '<label>' . xg_html('PLACE') . ' <select name="places[]">' . $options . '</select></label>'
                    . ($place === 'none' ? '' : '<button type="submit" name="move" value="' . $number . ':-1" data-move="-1">' . xg_icon('up') . ' ' . xg_html('MOVE_UP') . '</button>'
                            . '<button type="submit" name="move" value="' . $number . ':1" data-move="1">' . xg_icon('down') . ' ' . xg_html('MOVE_DOWN') . '</button>')
                    . "</div></details></li>\n";
            $number++;
        }
        return $html . "</ul></section>\n";
    }

    /**
     * Reads the form that was sent.
     *
     * @return array  items (key:id), and the place of each of them
     */
    public static function read() {
        $items = array_values(array_filter((array) ($_POST['items'] ?? array()), 'is_string'));
        $places = array_values(array_filter((array) ($_POST['places'] ?? array()), 'is_string'));
        if (! preg_match('/^(\d+):(-?1)$/', (string) ($_POST['move'] ?? ''), $match)) { return array($items, $places); }
        // The box changes places with the next one, or the previous one, at the same place
        list(, $i, $direction) = array_map('intval', $match);
        for ($j = $i + $direction; isset($items[$i], $items[$j]); $j += $direction) {
            if (($places[$j] ?? null) !== ($places[$i] ?? null)) { continue; }
            list($items[$i], $items[$j]) = array($items[$j], $items[$i]);
            break;
        }
        return array($items, $places);
    }
}
