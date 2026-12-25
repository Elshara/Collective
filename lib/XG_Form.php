<?php
/**     $Id: class.php 3530 2006-08-15 14:48:07Z andrew $
 *
 *  SYNOPSIS:
 *
 *		$form = new XG_Form($defaults);
 *      echo $form->field('DESCRIPTION',array('text','name'));
 *      echo $form->field('SELECT_TITLE',array('select','name2', $values));
 *
 *  DESCRIPTION:
 *
 *      Just Another Cool Form Class.
 *
 **/
class XG_Form {
    protected $_values, $_errors;

    /**
     *  Constructor
     */
    public function  __construct(array $values = array(), array $errors = array()) {
        $this->_values	= $values;
        $this->_errors	= $errors;
    }

    //
    public function set($name,$value) { # void
        $this->_values[$name] = $value;
    }
    public function get($name) { # scalar
        return $this->_values[$name];
    }

    /**
     *  Sets the value of a date() field.
     *
     *  @param      $name	string	Prefix for the fields
     *  @param		$date	string	yyyy-mm-dd
     *  @return     void
     */
    public function setDate($name, $date) {
        $this->_values[$name . 'Date'] = $date;
    }

    /**
     *  Sets the value of a time() field.
     *
     *  @param      $name	string	Prefix for the fields
     *  @param		$time	string	hh:mm h=[0,23]
     *  @return     void
     */
    public function setTime($name, $time) {
        $this->_values[$name . 'Time'] = $time;
    }

//** Fields
    /**
     *  Returns the select control.
     *
	 *  @param		$name  	   string		Input name
     *  @param      $values    list|hash	Either hash with keys and values or just a list. It case of list the values and keys are match.
	 *  @param		$required  bool			Input is required
	 *  @param		$html      string		Extra HTML to add to the tag
     *  @return     string
     */
    public function select($name, array $values, $required = 0, $html = '') {
        $css = $required ? 'required' : '';
        $options = '';

        reset($values); $first = key($values);
        end($values); $last = key($values);

        $isList = ( $first == 0 && $last == count($values)-1 );
        $value = $this->_values[$name];
        foreach ($values as $k=>$v) {
            if ($isList) {
                $k = $v;
            }
            $options .= '<option value="'.$k.'"'.($k==$value ? ' selected="selected"':'').'>'.$v.'</option>';
        }
        return '<select id="'.$name.'" name="'.$name.'"' .
            ($css ? ' class="'.$css.'"' : '') .
            ($html ? ' ' . $html : '') .
            '>'.$options.'</select>';
    }

    /**
     *  Returns a field for a date. The browser shows a calendar for it, in the language of the person.
     *
     *  @param      $name   	string	Prefix for the name of the field
     *  @param		$html      string	Extra HTML to add to the tag
     *  @return     string
     */
    public function date($name, $html = '') {
        return '<input type="date" id="' . $name . '" name="' . $name . 'Date" value="' . xnhtmlentities($this->_values[$name . 'Date']) . '" placeholder="' . xg_html('YYYY_MM_DD') . '" ' . $html . ' />';
    }

    /**
     *  Returns a field for a time.
     *
     *  @param      $name      string		Prefix for the name of the field
     *  @param		$html      string		Extra HTML to add to the tag
     *  @return     string
     */
	public function time($name, $html = '') {
        return '<input type="time" name="' . $name . 'Time" value="' . xnhtmlentities($this->_values[$name . 'Time']) . '" placeholder="18:00" aria-label="' . xg_html('TIME') . '" ' . $html . ' />';
    }

    /**
     *  Returns the simple text field
     *
	 *  @param		$name  	   string		Input name
	 *  @param		$required  bool			Input is required
	 *  @param		$html      string		Extra HTML to add to the tag
     *  @return     string
     */
    public function text($name, $required = 0, $html = '') {
        return '<input type="text" id="' . $name . '" name="' . $name . '" class="textfield" value="' . xnhtmlentities((string) $this->_values[$name]) . '"' . ($required ? ' required' : '') . ($html ? ' ' . $html : '') . ' />';
    }

    /**
     *  Returns the hidden field
     *
	 *  @param		$name  	   string		Input name
     *  @return     string
     */
    public function hidden($name) {
        return '<input type="hidden" name="' . $name . '" value="' . xnhtmlentities((string) $this->_values[$name]) . '" />';
    }

    /**
     * 	@param		$value		string		Value for radio box
     *  @return     string
     */
    public function radio($name,$value) {
        return '<input class="radio" type="radio" name="'.$name.'" value="' . xnhtmlentities($value) . '"'.($value == $this->_values[$name]?' checked="checked"':'').'>';
    }

    /**
	 *  @param		$name  	   string		Input name
	 *  @param		$html      string		Extra HTML to add to the tag
     *  @return     string
     */
    public function checkbox($name, $html = '') {
        return '<input class="checkbox" type="checkbox" name="'.$name.'" value="1"'.($this->_values[$name]?' checked="checked"':'') . ($html?' '.$html:'') . '>';
    }

    /**
     *  Returns editor code.
     *
	 *  @param		$name  	   string		Input name
	 *  @param		$required  bool			Input is required
	 *  @param		$html      string		Extra HTML to add to the tag
     *  @return     string
     */
    public function editor($name, $required = 0, $html = '') {
        return '<textarea id="' . $name . '" name="' . $name . '" rows="8" cols="60"' . ($required ? ' required' : '') . ($html ? ' ' . $html : '') . XG_EditorHelper::attributes() . '>' . xnhtmlentities($this->_values[$name]) . '</textarea>';
    }

    /**
     *  Returns a field for choosing a picture. The value is the address of the present picture.
     *
     *  @param      $name       string      Input name
     *  @return     string
     */
    public function image($name) {
        return XG_FileHelper::pictureField($name, $this->_values[$name], (bool) $this->_values[$name]);
    }

    /**
     *  Returns a field with its label.
     *
     *  @param      $label      string	Language resource
     *  @param      $name       string  ID of the field
     *  @param      $fieldHtml  string  the field
     *  @param      $help       string  an explanation, as HTML
     *  @return     string
     */
    public function field($label, $name, $fieldHtml, $help = '') {
        $html = XG_FormHelper::field($name, xg_text($label), $fieldHtml, $help);
        return isset($this->_errors[$name]) ? str_replace('class="xg_field"', 'class="xg_field error"', $html) : $html;
    }

//** Static
    /**
     *  Returns the time that was entered with a date() and a time() field of the same name.
     *
     *  @param      $name   string              Prefix for the names of the fields
     *  @return     string(YYYY-MM-DD HH:MM)    empty if the entry is not a date or not a time
     */
    public static function parseTimestamp($name) {
        list($date, $time) = array($_POST[$name . 'Date'] ?? null, $_POST[$name . 'Time'] ?? null);
        if (! is_string($date) || ! preg_match('@^(\d{4})-(\d\d?)-(\d\d?)$@', trim($date), $d) || ! checkdate((int) $d[2], (int) $d[3], (int) $d[1])) { return ''; }
        if (! is_string($time) || ! preg_match('@^([01]?\d|2[0-3]):([0-5]\d)(:\d\d)?$@', trim($time), $t)) { return ''; }
        return sprintf('%04d-%02d-%02d %02d:%02d', $d[1], $d[2], $d[3], $t[1], $t[2]);
    }
}
