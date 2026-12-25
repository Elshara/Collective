<?php

/**
 * Useful functions for working with files and uploads.
 */
class XG_FileHelper {

    /** Types of pictures that members can upload and that every browser can show. */
    public static $imageTypes = array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif', 'image/bmp');

    /**
     * Creates (and saves) an UploadedFile content object.
     *
     * @param $postVariableName string  The name of the file field containing the uploaded file.
     * @param $forcePrivate boolean optional Force the content object to be private? Defaults to false
     * @return array  The UploadedFile content object, the filename (without path), the file size (in bytes), and the file's MIME type.
     */
    public static function createUploadedFileObject($postVariableName, $forcePrivate = false) {
        $file = XN_Content::create('UploadedFile');
        $file->isPrivate = $forcePrivate || XG_App::appIsPrivate();
        $file->my->mozzle = W_Cache::current('W_Widget')->dir;
        $file->set('data', $_POST[$postVariableName], XN_Attribute::UPLOADEDFILE);
        $file->save();
        return array($file, self::basename($_POST[$postVariableName]), $_POST[$postVariableName . ':size'], $_POST[$postVariableName . ':type']);
    }


    /**
     * Determine whether an uploaded POST object is a valid image type
     *
     * @param string $postVariableName  The name of the file field containing the uploaded file.
     * @param array $additionalMimeTypes an array of valid image types; optional.  If not supplied, a commone set will be used.
     * @return boolean  Whether the $_POST object is a valid image type
     */
    public static function isValidImageType($postVariableName, $validTypes = null) {
        if (! is_array($validTypes)) { $validTypes = self::$imageTypes; }
        if ($_POST[$postVariableName] && $_POST[$postVariableName . ':status'] != 0) {
            return false;
        }
        if ($_POST[$postVariableName] && ! in_array($_POST[$postVariableName . ':type'], (array) $validTypes)) {
            return false;
        }
        return true;
    }

    /**
     * Returns a form field for a picture: the present picture, the button for choosing another one and, on request, a box for removing it.
     * Works without scripts; page.js shows the chosen picture right away. The server receives the file as $name, and "remove" as {$name}_action.
     *
     * @param $name string  name and ID of the field
     * @param $url string  address of the present picture, or null
     * @param $isRemovable boolean  whether to offer to remove the picture
     * @return string  HTML
     */
    public static function pictureField($name, $url = null, $isRemovable = false) {
        // HEIC is missing on purpose, because iPhones turn their photos into JPEG files then
        $types = implode(',', array_diff(self::$imageTypes, array('image/bmp')));
        return '<span class="xg_picture_field"><img ' . ($url ? 'src="' . xnhtmlentities($url) . '"' : 'hidden') . ' alt="" width="64" height="64" />'
                . '<span><input type="file" class="file" id="' . $name . '" name="' . $name . '" accept="' . $types . '" />'
                . ($isRemovable ? '<label><input type="checkbox" class="checkbox" name="' . $name . '_action" value="remove" />' . xg_html('REMOVE') . '</label>' : '')
                . '</span></span>';
    }

    /**
     * Removes the path from the given filename. Works for both Windows- and Unix-style paths.
     *
     * @param $filename string  A filename, which may be qualified with a path.
     * @return string  The filename with path removed.
     */
    public static function basename($filename) {
        $filename = basename($filename);
        $lastBackslash = mb_strrpos($filename, '\\');
        if (($lastBackslash !== false) && ($lastBackslash < (mb_strlen($filename) -1 ))) {
            $filename = mb_substr($filename, $lastBackslash + 1);
        }
        return $filename;
    }

    /**
     * Returns a description of the error indicated by the given status number.
     *
     * @param $status integer  The status number of the upload error.
     * @return string  An error message.
     * @see "Handling Uploaded Files", http://documentation.ning.com/post.php?Post:slug=FileUpload
     */
    public static function uploadErrorMessage($status) {
        if ($status == 1) { return xg_text('FILE_EXCEEDED_MAXIMUM_SIZE'); }
        if ($status == 2) { return xg_text('FILE_EXCEEDED_MAXIMUM_SIZE'); }
        if ($status == 3) { return xg_text('PART_OF_FILE_WAS_UPLOADED'); }
        if ($status == 4) { return xg_text('NO_FILE_WAS_UPLOADED'); }
        return xg_text('PROBLEM_OCCURRED_DURING_UPLOAD');
    }

    /**
     * Returns the address of a copy of a picture that fits in the given size and keeps its shape.
     * Pictures on other websites are returned unchanged.
     *
     * @param $imageUrl string  the address of the picture
     * @param $maxWidth integer  the largest width in pixels, or null
     * @param $maxHeight integer  the largest height in pixels, or null
     * @return string  the address of the copy
     */
    public static function setImageUrlDimensions($imageUrl, $maxWidth = null, $maxHeight = null) {
        if (strpos(Collective_Request::ownAddress($imageUrl), '/files/') === false) { return $imageUrl; }
        return XG_HttpHelper::addParameters($imageUrl, array('width' => $maxWidth, 'height' => $maxHeight, 'crop' => null));
    }

    /**
     * Writes a string to a file, just like file_put_contents(), but also saves rolling backups
     * to /xn_private/xn_volatile/backups. For example, foo.txt will have backups named
     * foo.txt.1, foo.txt.2, foo.txt.3.
     *
     * @param $filename string  the path of the file to save
     * @param $data string  the data to put into the file
     * @param $rollingBackupCount int  the number of backups to keep
     */
    public static function filePutContentsWithBackup($filename, $data, $rollingBackupCount = 5) {
        file_put_contents($filename, $data);
        @mkdir(Collective_Config::volatilePath('backups'), 0755, true);
        $oldestFile = '';
        $oldestFileTime = null;
        for ($i = 1; $i <= $rollingBackupCount; $i++) {
            $backupFilename = Collective_Config::volatilePath('backups/') . basename($filename) . '.' . $i;
            if (file_exists($backupFilename)) {
                if (is_null($oldestFileTime) || filemtime($backupFilename) < $oldestFileTime) {
                    $oldestFile = $backupFilename;
                    $oldestFileTime = filemtime($backupFilename);
                }
            } else {
                file_put_contents($backupFilename, $data);
                return;
            }
        }
        file_put_contents($oldestFile, $data);
    }

    /**
     * Remove old files that match certain naming and metadata conditions
     *
     * @param $matchPattern string|array As a string, this parameter is treated as
     *   a glob pattern to find eligible files. As an array, the 'glob' element
     *   is used to find eligible files, and the 'regex' element is used to further
     *   narrow the list of eligible files
     * @param $conditions optional array of conditions that qualify which files to remove
     *     max-count: integer number of maximum files to leave (oldest are removed)
     *     max-age: remove files more than this many seconds old
     *     min-count: whatever else is going on, ensure that at least this many files are left
     *   If no conditions are specified, all files that $matchPattern finds are removed
     * @return array of filenames that were removed
     */
    public static function fileCleanup($matchPattern, $conditions = null) {
        /* Step 1: glob to find eligible files */
        if (is_array($matchPattern)) {
            if (isset($matchPattern['glob'])) {
                $files = glob($matchPattern['glob']);
            } else {
                throw new XN_IllegalArgumentException("No 'glob' element specified to XG_FileHelper::fileCleanup()");
            }
            /* If a regex was specified, use it for further filtering */
            if (isset($matchPattern['regex'])) {
                $files = preg_grep($matchPattern['regex'], $files);
            }
        }
        else {
            $files = glob($matchPattern);
        }
        /* Step 2: use the $conditions to determine what to remove */
        /* If no conditions are specified, remove everything that matched Step 1 */
        if (is_null($conditions) || (is_array($conditions) && (xg_count($conditions) == 0))) {
            $toRemove = $files;
        }
        else if (is_array($conditions)) {
            /* For conditions this function currently understands (max-count, max-age),
             * we need mtime for all the files. If the list of conditions changes/expands,
             * we may need to gather full stat information for the files
             */
            $files = array_combine((array) $files, array_map('filemtime', (array) $files));
            /* Sort the files are sorted newest first */
            arsort($files);

            /* A temporary array where we can store the files to remove as keys. This
             * helps with overlaps between the different conditions */
            $tmp = array();

            /* If there are more files on the list than we want to keep, add all of the
             * files older than the ones we want to keep to the remove list */
            if (isset($conditions['max-count'])) {
                if (xg_count($files) > $conditions['max-count']) {
                    $extras =array_slice((array) $files, $conditions['max-count'], xg_count($files), true);
                    foreach ($extras as $file => $mtime) {
                        $tmp[$file] = $mtime;
                    }
                }
            }

            /* If there are files older than the max age on the list, add them to the
             * remove list */
            if (isset($conditions['max-age'])) {
                $minMtime = time() - $conditions['max-age'];
                foreach ($files as $file => $mtime) {
                    if ($mtime < $minMtime) {
                        $tmp[$file] = $mtime;
                    }
                }
            }

            /* Put tmp in a predictable order (newest first) */
            arsort($tmp);

           /* Make sure we don't remove too many files -- this should go
             * after all other conditions so that anything that would be
             * put into $tmp is already there */
            if (isset($conditions['min-count'])) {
                /* If no other conditions were specified, then include all of $files in $tmp */
                if (xg_count($conditions) == 1) {
                    $tmp = $files;
                    arsort($tmp);
                }
                $remainingFileCount = xg_count($files) - xg_count($tmp);
                /* Too few files? Add some back */
                if ($remainingFileCount < $conditions['min-count']) {
                    $toKeepFileCount = $conditions['min-count'] - $remainingFileCount;
                    /* Remove the first $toKeepFileCount entries (the newest) from $tmp */
                    $tmp = array_slice((array) $tmp, $toKeepFileCount, xg_count($tmp), true);
                }
            }

            /* Construct the list of files to remove */
            $toRemove = array_keys((array) $tmp);
        }

        /* Step 3: Actually remove the specified files */
        foreach ($toRemove as $file) {
            unlink($file);
        }
        return $toRemove;
    }

    /**
     * Deletes the directory, its subdirectories, and their files.
     *
     * @param $dir string  the directory path
     */
    public static function deltree($dir) {
        // Based on code by davedx@gmail.com, http://php.net/manual/en/function.rmdir.php  [Jon Aquino 2008-04-19]
        if (! is_dir($dir)) { throw new Exception('Not a directory (576150705)'); }
        foreach(glob($dir.'/*') as $child) {
            if (is_dir($child) && !is_link($child)) {
                self::deltree($child);
            } else {
                unlink($child);
            }
        }
        rmdir($dir);
    }
}
