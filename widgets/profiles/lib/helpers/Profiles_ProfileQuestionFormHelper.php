<?php
/**
 * The answers of members to the questions of the network.
 *
 * The field of a question is question_N, or question_N[] if several answers can be chosen. Answers are stored as text:
 * chosen answers on a line each, dates as YYYY-MM-DDT00:00:00Z, and what members write themselves as cleaned HTML.
 *
 * @see Profiles_ProfileQuestionHelper
 */
class Profiles_ProfileQuestionFormHelper {

    /** The longest answers, in characters */
    const MAX_LENGTH = array('text' => 500, 'textarea' => 20000, 'url' => 500);

    /** Returns the name of the field for a question. */
    public static function fieldName($question) {
        return 'question_' . $question['questionCounter'];
    }

    /** Returns the answers from which members choose. */
    public static function choices($question) {
        return array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($question['answer_choices'] ?? ''))), 'strlen')));
    }

    /**
     * Reads the answer to a question from the form that was sent.
     *
     * @return array  the answer as it is stored, empty if there is none, and an HTML error message or null
     */
    private static function answer($question) {
        $value = $_POST[self::fieldName($question)] ?? '';
        $title = xnhtmlentities($question['question_title']);
        $type = $question['answer_type'];
        $isRequired = ! empty($question['required']);
        if ($type === 'select') {
            $chosen = array_map('trim', array_filter((array) $value, 'is_string'));
            $answer = implode("\n", array_slice(array_intersect(self::choices($question), $chosen), 0, empty($question['answer_multiple']) ? 1 : null));
            return array($answer, $answer === '' && $isRequired ? xg_html('PLEASE_SELECT_OPTION_FOR_X', $title) : null);
        }
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') { return array('', $isRequired ? xg_html($type === 'date' ? 'PLEASE_PROVIDE_DATE_FOR_X' : 'PLEASE_ENTER_SOMETHING_FOR_X', $title) : null); }
        if ($type === 'date') {
            $isDate = preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $value, $match) && checkdate((int) $match[2], (int) $match[3], (int) $match[1]);
            return $isDate ? array($value . 'T00:00:00Z', null) : array('', xg_html('PLEASE_PROVIDE_VALID_DATE_FOR_X', $title));
        }
        $maxLength = self::MAX_LENGTH[$type] ?? self::MAX_LENGTH['text'];
        if (mb_strlen($value) > $maxLength) { return array('', xg_html('ANSWER_MUST_BE_SHORTER', $title, $maxLength)); }
        if ($type === 'url') {
            $url = XG_HttpHelper::website($value);
            return array($url, $url === '' ? xg_html('PLEASE_ENTER_VALID_WEBSITE_FOR_X', $title) : null);
        }
        return array(xg_scrub($value), null);
    }

    /**
     * Checks the answers in the form that was sent.
     *
     * @return array  HTML error messages, by field name
     */
    public static function validateForm() {
        $errors = array();
        foreach (Profiles_ProfileQuestionHelper::getQuestions(W_Cache::getWidget('profiles')) as $question) {
            list(, $error) = self::answer($question);
            if ($error !== null) { $errors[self::fieldName($question)] = $error; }
        }
        return $errors;
    }

    /**
     * Puts the answers from the form that was sent into the User object. Does not save it.
     *
     * @param $user XN_Content|W_Content  the User object to update
     */
    public static function write($user) {
        $user->isPrivate = true;
        $widget = W_Cache::getWidget('profiles');
        foreach (Profiles_ProfileQuestionHelper::getQuestions($widget) as $question) {
            $name = Profiles_ProfileQuestionHelper::attributeNameForQuestion($question, $widget);
            list($answer) = self::answer($question);
            if ($answer === '') {
                $user->my->remove($name);
            } elseif ($question['answer_type'] === 'date') {
                $user->my->set($name, $answer, XN_Attribute::DATE);
            } else {
                $user->my->{$name} = $answer;
            }
        }
    }

    /** Returns the present answers of a member as values for the fields: field name => text, or list of chosen answers */
    public static function fieldValues($user) {
        $values = array();
        $widget = W_Cache::getWidget('profiles');
        foreach ($user ? Profiles_ProfileQuestionHelper::getQuestions($widget) : array() as $question) {
            $answer = (string) $user->my->{Profiles_ProfileQuestionHelper::attributeNameForQuestion($question, $widget)};
            switch ($question['answer_type']) {
                case 'select': $value = explode("\n", $answer); break;
                case 'date': $value = substr($answer, 0, 10); break;
                case 'url': $value = $answer; break;
                default: $value = html_entity_decode($answer, ENT_QUOTES | ENT_HTML5, 'UTF-8'); // it is cleaned again when the form is saved
            }
            $values[self::fieldName($question)] = $value;
        }
        return $values;
    }

    /**
     * Returns the answers of a member, ready to be shown.
     *
     * @param $user XN_Content|W_Content  the User object
     * @param $canSeePrivate boolean  whether to include the answers that are only for the administrators and the member
     * @return array  list of array(question, answer: both HTML, private: boolean)
     */
    public static function read($user, $canSeePrivate) {
        $answers = array();
        $widget = W_Cache::getWidget('profiles');
        foreach ($user ? Profiles_ProfileQuestionHelper::getQuestions($widget) : array() as $question) {
            $isPrivate = ! empty($question['private']);
            if ($isPrivate && ! $canSeePrivate) { continue; }
            $answer = (string) $user->my->{Profiles_ProfileQuestionHelper::attributeNameForQuestion($question, $widget)};
            $link = $question['answer_type'] === 'url' ? XG_HttpHelper::websiteLink($answer) : '';
            if ($question['answer_type'] === 'date' && preg_match('/^(\d{4})-(\d\d)-(\d\d)/', $answer, $match)) {
                $answer = xnhtmlentities(xg_date(xg_text('F_J_Y'), xg_mktime(12, 0, 0, $match[2], $match[3], $match[1])));
            } elseif ($link !== '') {
                $answer = $link;
            } elseif ($question['answer_type'] === 'select') {
                $answer = xnhtmlentities(str_replace("\n", ', ', $answer));
            }
            if ($answer !== '') { $answers[] = array('question' => xnhtmlentities($question['question_title']), 'answer' => $answer, 'private' => $isPrivate); }
        }
        return $answers;
    }
}
