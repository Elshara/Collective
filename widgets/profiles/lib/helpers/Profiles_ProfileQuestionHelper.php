<?php

class Profiles_ProfileQuestionHelper {

    /** Returns the questions of the network; see fromForm() */
    public static function getQuestions(W_Widget $w) {
        return xg_unserialize(urldecode((string) $w->config['profileQuestions'])) ?: array();
    }

    /** Returns the types of questions: name => label */
    public static function types() {
        return array('text' => xg_text('ONE_LINE_ANSWER'), 'textarea' => xg_text('LONGER_ANSWER'), 'select' => xg_text('MULTIPLE_CHOICE'),
                'date' => xg_text('DATE'), 'url' => xg_text('WEBSITE_ADDRESS'));
    }

    /**
     * Reads the questions that an administrator entered. Entries without a title are left out.
     *
     * @param $rows array  entries with the keys of a question
     * @return array  the questions, and an error message or null
     */
    public static function fromForm($rows) {
        $questions = array();
        $error = null;
        foreach ($rows as $row) {
            $question = array('question_title' => mb_substr(trim(strip_tags((string) ($row['question_title'] ?? ''))), 0, 200), 'answer_type' => (string) ($row['answer_type'] ?? ''));
            if ($question['question_title'] === '') { continue; }
            if (! isset(self::types()[$question['answer_type']])) { $question['answer_type'] = 'text'; }
            if (ctype_digit((string) ($row['questionCounter'] ?? ''))) { $question['questionCounter'] = (string) $row['questionCounter']; }
            foreach (array('required', 'private') as $name) { if (! empty($row[$name])) { $question[$name] = 'on'; } }
            if ($question['answer_type'] === 'select') {
                $choices = array_unique(array_filter(array_map('trim', explode(',', strip_tags((string) ($row['answer_choices'] ?? '')))), 'strlen'));
                $question['answer_choices'] = implode(',', $choices);
                if (! empty($row['answer_multiple'])) { $question['answer_multiple'] = 'on'; }
                if (! $choices) { $error = $error ?: xg_text('PLEASE_ENTER_CHOICES_FOR', $question['question_title']); }
            }
            $questions[] = $question;
        }
        return array($questions, $error);
    }

    /**
     * Saves the questions. New questions, and questions whose answers must be stored in another way, get a new number,
     * so that answers to an old question are never shown for a new one.
     */
    public static function save(W_Widget $widget, $questions) {
        $existing = array();
        foreach (self::getQuestions($widget) as $question) { $existing[$question['questionCounter']] = $question; }
        $counter = self::maxCounter($existing);
        foreach ($questions as $i => $question) {
            $old = $existing[$question['questionCounter'] ?? ''] ?? null;
            if ($old && self::areQuestionsCompatible($question, $old)) { continue; }
            unset($question['questionCounter']);
            $questions[$i]['questionCounter'] = self::updateUserShapeForQuestion($question, $widget, $counter);
            $counter = max($counter, $questions[$i]['questionCounter']);
        }
        $widget->config['profileQuestions'] = urlencode(serialize(array_values($questions)));
        $widget->saveConfig();
    }

    public static function areQuestionsCompatible($q1, $q2) {
        //  Only date and non-date questions have incompatible answers!
        if ($q1['answer_type'] == 'date') {
            return ($q2['answer_type'] == 'date');
        }
        else {
            return ($q2['answer_type'] !== 'date');
        }
    }

    public static function attributeNameForQuestion($question, $widget) {
        return XG_App::widgetAttributeName($widget, 'answer_q' . $question['questionCounter']);
    }

    /**
     * Make sure that the User shape is ready to save this question -- its type
     * in the shape should be acceptable
     *
     * @param $question array
     * @param W_Widget widget for attribute name construction
     * @param $minCounter integer  minimum value to use for the question counter
     */
    public static function updateUserShapeForQuestion($question, $widget, $minCounter) {
        $shape = XN_Shape::load('User');
        $attributeName = 'my.' . self::attributeNameForQuestion($question, $widget);
        $attributeNameBase = preg_replace('@\d+$@u','', $attributeName);
        $attributeNameRegex = '@^' . preg_quote($attributeNameBase,'@') . '(\d+)$@u';
        /* The attribute exists, make sure the type matches */
        /* IF
         * The attribute doesn't exist in the shape
         * OR
         * The shape attribute is "date", but the question is not
         * OR
         * The shape attribute is not date but the question is
         * THEN
         * we need to find a new counter for this question
         */
         // TODO: The date logic duplicates areQuestionsCompatible. Consolidate. [Jon Aquino 2008-04-05]
         // TODO: Try to eliminate the "if", as the caller already does a similar check. Test. [Jon Aquino 2008-04-05]
         if ((! isset($shape->attributes[$attributeName])) ||
             (($shape->attributes[$attributeName]->type == 'date') && ($question['answer_type'] != 'date')) ||
             (($shape->attributes[$attributeName]->type != 'date') && ($question['answer_type'] == 'date'))
             ) {
            $counter = $minCounter;
            foreach ($shape->attributes as $name => $attr) {
                if (preg_match($attributeNameRegex, $name, $matches) && ($matches[1] > $counter)) {
                    $counter = $matches[1];
                }
            }
            $attributeType = ($question['answer_type'] == 'date') ? XN_Attribute::DATE : XN_Attribute::STRING;
            /* The new counter should be one bigger */
            $counter++;
            $attempt = 0;
            $success = false;
            while ((! $success) && ($attempt < 5)) {
                try {
                    $attempt++;
                    $existingShapeVersion = $shape->version;
                    $shape->setAttribute($attributeNameBase . $counter, $attributeType);
                    /* create() throws an exception if the attribute already exists, so if
                     * it succeeds, we can be sure that this attribute creation didn't step
                     * on the toes of any simultaneous attribute creation */
                    $shape->attributes[$attributeNameBase.$counter]->create();
                    $success = true;
                } catch (Exception $e) {
                    /* If the shape save failed, then someone is already using this attribute with an
                     * incompatible type, so let's try a new attribute and try again */
                     $shape->deleteAttribute($attributeNameBase . $counter);
                     $counter++;
                }
            }
            if ($success) {
                return $counter;
            } else {
                throw new Exception("Couldn't update shape for profile question $attributeNameBase$counter = $attributeType");
            }
        }
        // TODO: Should we not return something if we get here? [Jon Aquino 2008-04-05]
    }

    /**
     * Returns the highest questionCounter in the given list of questions.
     *
     * @param $questions array  questions stored in profiles/widget-configuration.xml
     * @return integer  the max value for questionCounter
     */
    public static function maxCounter($questions) {
        $maxCounter = 0;
        foreach ($questions as $question) {
            $maxCounter = max($maxCounter, $question['questionCounter']);
        }
        return $maxCounter;
    }
}
