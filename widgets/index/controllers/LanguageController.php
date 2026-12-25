<?php

/**
 * The pages on which the owner and the administrators change the texts of the network, or translate them.
 */
class Index_LanguageController extends W_Controller {

    protected function _before() {
        XG_SecurityHelper::redirectIfNotAdmin();
        $this->locale = is_string($_GET['locale'] ?? null) && XG_LanguageHelper::name($_GET['locale']) !== null ? $_GET['locale'] : XG_LOCALE;
        $this->localeName = XG_LanguageHelper::name($this->locale);
    }

    /** The address of the editor until version 4. */
    public function action_list() {
        $this->redirectTo('edit');
    }

    /**
     * Displays the texts of a language, or saves them.
     *
     * Expected GET variables:
     *     locale - the language; if missing, the one of the network
     *     q - words to look for (optional)
     *     filter - "all" (default), "missing", or "changed"
     *     page - number of the page
     *
     * Expected POST variables:
     *     texts - list with key and text
     */
    public function action_edit() {
        $this->search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $this->filter = isset(Index_LanguageHelper::FILTERS[$_GET['filter'] ?? '']) ? $_GET['filter'] : 'all';
        $this->errors = $this->submitted = array();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach (is_array($_POST['texts'] ?? null) ? $_POST['texts'] : array() as $row) {
                if (is_string($row['key'] ?? null) && is_string($row['text'] ?? null)) { $this->submitted[$row['key']] = $row['text']; }
            }
            $this->errors = Index_LanguageHelper::save($this->locale, $this->submitted);
            if (! $this->errors) {
                // Texts that are no longer missing disappear from the list of missing ones, so the next ones are on the same page
                $this->redirectTo('edit', 'language', array_filter(array('locale' => $this->locale, 'q' => $this->search, 'filter' => $this->filter === 'all' ? '' : $this->filter,
                        'page' => $this->filter === 'missing' ? '' : ($_GET['page'] ?? ''), 'saved' => 1)));
                return;
            }
        }
        $entries = Index_LanguageHelper::entries($this->locale);
        list($this->missingCount, $this->percentComplete) = Index_LanguageHelper::progress($entries);
        $found = $this->errors ? array_intersect_key($entries, $this->submitted) : Index_LanguageHelper::find($entries, $this->search, $this->filter);
        $this->total = count($found);
        $this->entries = $this->errors ? $found : array_slice($found, XG_PaginationHelper::computeStart($_GET['page'] ?? 1, Index_LanguageHelper::PAGE_SIZE), Index_LanguageHelper::PAGE_SIZE, true);
        $this->hasChanges = (bool) XG_LanguageHelper::customTexts($this->locale);
    }

    /** Makes a language the one of the network. */
    public function action_use() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_LanguageHelper::setCurrentLocale($this->locale);
        $this->redirectTo('edit', 'language', array('locale' => $this->locale));
    }

    /**
     * Displays the form for adding a language, or adds it.
     *
     * Expected POST variables:
     *     name - its name, e.g., Türkçe
     *     code - its code, e.g., tr
     *     baseLocale - the language for missing texts
     */
    public function action_new() {
        $this->values = array('name' => '', 'code' => '', 'baseLocale' => 'en_US');
        $this->error = null;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return; }
        foreach ($this->values as $name => $value) { if (is_string($_POST[$name] ?? null)) { $this->values[$name] = trim(Collective_Text::clean($_POST[$name])); } }
        extract($this->values);
        $code = str_replace('_', '-', $code);
        $simple = static function ($name) { return mb_strtolower(preg_replace('/\s/u', '', $name)); };
        if ($name === '') {
            $this->error = xg_text('ENTER_NAME_FOR_TRANSLATION');
        } elseif (in_array($simple($name), array_map($simple, XG_LanguageHelper::localesAndNames()), true)) {
            $this->error = xg_text('LANGUAGE_NAME_TAKEN');
        } elseif (! preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/i', $code)) {
            $this->error = xg_text('LANGUAGE_CODE_NOT_VALID');
        } else {
            $locale = XG_LanguageHelper::addCustomLocale(mb_substr($name, 0, Index_LanguageHelper::MAX_LANGUAGE_NAME_LENGTH), $baseLocale, $code);
            $this->redirectTo('edit', 'language', array('locale' => $locale));
        }
    }

    /** Sends the texts of a language as a table for spreadsheet programs. */
    public function action_export() {
        $table = Collective_Table::write(Index_LanguageHelper::table($this->locale));
        Collective_Files::startDownload('texts-' . XG_LanguageHelper::code($this->locale) . '.csv', 'text/csv; charset=utf-8');
        echo $table;
        exit;
    }

    /**
     * Saves the texts of a table that was made with action_export().
     *
     * Expected POST variables:
     *     file - the table
     */
    public function action_import() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        $status = (int) ($_POST['file:status'] ?? 4);
        $this->error = $status ? XG_FileHelper::uploadErrorMessage($status) : null;
        $this->errors = array();
        if ($this->error === null) {
            list($this->count, $this->errors) = Index_LanguageHelper::import($this->locale, XN_Request::uploadedFileContents($_POST['file']));
            if (! $this->count) { $this->error = xg_text('NOT_A_TABLE_OF_TEXTS'); }
        }
        if (! $this->error && ! $this->errors) { $this->redirectTo('edit', 'language', array('locale' => $this->locale, 'saved' => 1)); }
    }

    /** Forgets all changes of a language. */
    public function action_reset() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_LanguageHelper::saveCustomTexts($this->locale, array());
        $this->redirectTo('edit', 'language', array('locale' => $this->locale, 'saved' => 1));
    }

    /** Deletes a language that has been added. */
    public function action_delete() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_LanguageHelper::removeCustomLocale($this->locale);
        $this->redirectTo('edit', 'language', array('saved' => 1));
    }
}
