<?php
/**
 * Stores uploaded files, and makes smaller copies of pictures.
 *
 * A file is kept at files/<2 characters>/<token>/<name>, where the web server can send it without
 * starting PHP. The token cannot be guessed, so a file is as private as the page that links to it.
 * Only harmless types keep their extension; everything else is stored as .bin and sent as a download.
 *
 * Copies of a picture are requested as files/.../name.jpg?width=100&height=100&crop=1:1. The first
 * request makes the copy; from then on pages link to the finished copy (see Collective_Output).
 */
final class Collective_Files {

    /** Extension => type sent by the server. The first extension listed for a type is the one used. */
    const TYPES = array(
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif', 'ico' => 'image/x-icon',
        'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg', 'mov' => 'video/quicktime',
        'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'ogg' => 'audio/ogg', 'oga' => 'audio/ogg', 'opus' => 'audio/ogg', 'wav' => 'audio/wav', 'flac' => 'audio/flac', 'weba' => 'audio/webm',
        'css' => 'text/css', 'txt' => 'text/plain', 'csv' => 'text/csv', 'ics' => 'text/calendar', 'pdf' => 'application/pdf',
        'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'odt' => 'application/vnd.oasis.opendocument.text', 'ods' => 'application/vnd.oasis.opendocument.spreadsheet', 'odp' => 'application/vnd.oasis.opendocument.presentation',
        'rtf' => 'application/rtf', 'epub' => 'application/epub+zip', 'zip' => 'application/zip');

    /** Uploads of this request: value of the form field => entry of $_FILES. */
    private static $uploads = array();

    public static function root(): string {
        return getenv('COLLECTIVE_FILES') ?: NF_APP_BASE . '/files';
    }

    // Uploads --------------------------------------------------------------------------------------

    /**
     * Remembers an upload under the value its form field gets.
     *
     * @return string  the original name of the file, made unique with a folder name if several were sent under the same name
     */
    public static function registerUpload(array $file): string {
        $name = trim(preg_replace('/[\x00-\x1f\x7f]+/', '', str_replace('\\', '/', $file['name'])));
        $value = $name;
        for ($i = 2; isset(self::$uploads[$value]); $i++) { $value = "$i/$name"; }
        self::$uploads[$value] = $file;
        return $value;
    }

    /** Returns the entry of $_FILES for the value of a form field, or null if nothing was uploaded under that name. */
    public static function upload(?string $value): ?array {
        $file = self::$uploads[(string) $value] ?? null;
        return $file && $file['error'] === UPLOAD_ERR_OK && (! empty($file['isInParts']) || is_uploaded_file($file['tmp_name']) || PHP_SAPI === 'cli') ? $file : null;
    }

    // Storing --------------------------------------------------------------------------------------

    /**
     * Stores a file.
     *
     * @param string $source  path of the file to copy
     * @param string $name  its original name
     * @param string|null $type  its type if known; otherwise it is found out from the contents
     * @return array{token: string, name: string, type: string, size: int, width: int, height: int}
     */
    public static function store(string $source, string $name, ?string $type = null): array {
        $detected = self::detectType($source, $name);
        // Trust the contents over what the sender claims, except for text, which looks the same for many types
        if ($type === null || strncmp($detected, 'text/', 5) !== 0 || ! in_array($type, array('text/css', 'text/csv', 'text/calendar'), true)) { $type = $detected; }
        $token = Collective_Crypto::token(16);
        $name = self::safeName($name, $type);
        $directory = self::directory($token);
        self::makeDirectory($directory);
        $path = "$directory/$name";
        // A file that was sent in parts gets a second name instead of being copied, which would take as much space again
        $isOwn = strncmp($source, self::temporaryDirectory() . '/', strlen(self::temporaryDirectory()) + 1) === 0 && function_exists('link');
        if (! ($isOwn && @link($source, $path)) && ! @copy($source, $path)) { throw new Exception('Could not store the file in ' . dirname($directory)); }
        @chmod($path, 0644);
        $width = $height = 0;
        if (strncmp($type, 'image/', 6) === 0) {
            Collective_Images::normalize($path, $type);
            list($width, $height) = @getimagesize($path) ?: array(0, 0);
        }
        // LiteSpeed refuses to send a part of a file that has just been written, but players ask for parts, and at once
        @touch($path, time() - 5);
        clearstatcache(true, $path);
        return array('token' => $token, 'name' => $name, 'type' => $type, 'size' => (int) filesize($path), 'width' => (int) $width, 'height' => (int) $height);
    }

    /** Stores data that is not in a file yet. See store(). */
    public static function storeData(string $data, string $name, ?string $type = null): array {
        $temporary = tempnam(self::temporaryDirectory(), 'up');
        try {
            if (file_put_contents($temporary, $data) !== strlen($data)) { throw new Exception('The disk is full'); }
            return self::store($temporary, $name, $type);
        } finally {
            @unlink($temporary);
        }
    }

    /** Deletes a stored file and its copies. */
    public static function delete(string $token): void {
        $directory = self::directory($token);
        if (! is_dir($directory)) { return; }
        foreach (scandir($directory) as $entry) {
            if ($entry !== '.' && $entry !== '..') { @unlink("$directory/$entry"); }
        }
        @rmdir($directory);
    }

    public static function url(string $token, string $name): string {
        return Collective_Request::origin() . '/files/' . substr($token, 0, 2) . "/$token/" . rawurlencode($name);
    }

    public static function path(string $token, string $name): string {
        return self::directory($token) . '/' . basename($name);
    }

    private static function directory(string $token): string {
        if (! preg_match('/^[A-Za-z0-9_-]{20,64}$/', $token)) { throw new Exception('Invalid file'); }
        return self::root() . '/' . substr($token, 0, 2) . "/$token";
    }

    public static function temporaryDirectory(): string {
        $directory = Collective_Config::privatePath('tmp');
        self::makeDirectory($directory);
        return $directory;
    }

    public static function makeDirectory(string $directory): void {
        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new Exception("Could not create the folder $directory. Make the folder that contains it writable.");
        }
    }

    /** Returns a file name that is safe in addresses and on disk, and that still says what the file is about. */
    public static function safeName(string $name, string $type): string {
        $name = preg_replace('@^.*/@', '', str_replace('\\', '/', $name));
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $stem = Collective_Text::slug(pathinfo($name, PATHINFO_FILENAME), 80);
        if ((self::TYPES[$extension] ?? null) !== $type) { $extension = array_search($type, self::TYPES, true) ?: 'bin'; }
        return ($stem === '' ? 'file' : $stem) . '.' . $extension;
    }

    /** Finds out the type of a file from its contents and, where that is not enough, its name. */
    public static function detectType(string $path, string $name = ''): string {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $start = (string) @file_get_contents($path, false, null, 0, 64);
        $image = @getimagesize($path);
        if ($image) { return image_type_to_mime_type($image[2]) === 'image/vnd.microsoft.icon' ? 'image/x-icon' : image_type_to_mime_type($image[2]); }
        if (substr($start, 4, 4) === 'ftyp') {
            $brand = substr($start, 8, 4);
            if ($brand === 'avif' || $brand === 'avis') { return 'image/avif'; }
            if (in_array($brand, array('heic', 'heix', 'mif1', 'msf1', 'hevc'), true)) { return 'image/heic'; }
            if ($brand === 'qt  ') { return 'video/quicktime'; }
            return $brand === 'M4A ' || $extension === 'm4a' ? 'audio/mp4' : 'video/mp4';
        }
        if (strncmp($start, "\x1a\x45\xdf\xa3", 4) === 0) { return $extension === 'weba' ? 'audio/webm' : 'video/webm'; }
        if (strncmp($start, 'OggS', 4) === 0) { return $extension === 'ogv' ? 'video/ogg' : 'audio/ogg'; }
        if (strncmp($start, 'ID3', 3) === 0 || ($extension === 'mp3' && preg_match('/^\xff[\xe0-\xff]/', $start))) { return 'audio/mpeg'; }
        if (strncmp($start, 'RIFF', 4) === 0 && substr($start, 8, 4) === 'WAVE') { return 'audio/wav'; }
        if (strncmp($start, 'fLaC', 4) === 0) { return 'audio/flac'; }
        if (strncmp($start, '%PDF-', 5) === 0) { return 'application/pdf'; }
        $known = self::TYPES[$extension] ?? null;
        $isZip = strncmp($start, "PK\3\4", 4) === 0;
        $isOldOffice = strncmp($start, "\xd0\xcf\x11\xe0", 4) === 0;
        $isBinary = strpos($start, "\0") !== false;
        if ($isZip) { return $known && preg_match('/officedocument|opendocument|epub/', $known) ? $known : 'application/zip'; }
        if ($isOldOffice) { return in_array($extension, array('doc', 'xls', 'ppt'), true) ? $known : 'application/octet-stream'; }
        if (! $isBinary && $known && preg_match('@^text/|/rtf$@', $known)) { return $known; }
        return 'application/octet-stream';
    }

    // Reading --------------------------------------------------------------------------------------

    /**
     * Reads a file of this network, given its address, without going through the web server.
     *
     * @return array{type: string, data: string}|null  null if the address leads elsewhere or the file is missing
     */
    public static function read(?string $url): ?array {
        $url = (string) $url;
        $origin = Collective_Request::origin();
        if (preg_match('@^https?://@i', $url)) {
            if (strncasecmp(preg_replace('@^https?://@i', '', $url), preg_replace('@^https?://@', '', $origin) . '/', strlen(preg_replace('@^https?://@', '', $origin)) + 1) !== 0) { return null; }
        } elseif ($url === '' || $url[0] !== '/') {
            return null;
        }
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $isUpload = (bool) preg_match('@^/files/([A-Za-z0-9_-]{2})/(\1[A-Za-z0-9_-]{18,62})/([^/]+)$@', $path, $match);
        if ($isUpload) {
            $file = self::path($match[2], $match[3]);
        } else {
            $file = (string) realpath(NF_APP_BASE . $path);
            $folder = (string) realpath(NF_APP_BASE . '/xn_resources'); // pictures of the edition of 2008
            if ($folder === '' || strncmp($file, "$folder/", strlen($folder) + 1) !== 0) { return null; }
        }
        if (! is_file($file)) { return null; }
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $type = $extension === 'svg' ? 'image/svg+xml' : (self::TYPES[$extension] ?? null);
        if ($type === null) { return null; }
        if ($isUpload && strncmp($type, 'image/', 6) === 0 && $query && ($copy = Collective_Images::copyFor($file, $query))) {
            $file = $copy;
            $type = self::TYPES[pathinfo($copy, PATHINFO_EXTENSION)];
        }
        return array('type' => $type, 'data' => (string) file_get_contents($file));
    }

    // Sending --------------------------------------------------------------------------------------

    /**
     * Answers a request for an address below /files that the web server could not answer by itself.
     *
     * @param string $path  e.g., /files/ab/abc.../photo.jpg
     */
    public static function serve(string $path): void {
        if (preg_match('@^/files(/pulse/[0-9a-f]{32}\.txt)$@D', $path, $match) && is_file(self::root() . $match[1])) {
            // Tells open pages that something is new (collective/Pulse), so it is always fetched anew
            header('Content-Type: text/plain');
            header('Cache-Control: no-store');
            readfile(self::root() . $match[1]);
            return;
        }
        if (! preg_match('@^/files/([A-Za-z0-9_-]{2})/(\1[A-Za-z0-9_-]{18,62})/([^/]+)$@', $path, $match)) { self::notFound(); return; }
        $file = self::path($match[2], $match[3]);
        if (! is_file($file)) { self::notFound(); return; }
        $type = self::TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
        if (strncmp($type, 'image/', 6) === 0) {
            $copy = Collective_Images::copyFor($file, $_GET);
            if ($copy) {
                $file = $copy;
                $type = self::TYPES[pathinfo($copy, PATHINFO_EXTENSION)];
            }
        }
        self::send($file, $type);
    }

    /** Sends a file, or the part of it that the browser asks for, as players do when the viewer skips ahead. */
    public static function send(string $file, string $type): void {
        $size = filesize($file);
        $modified = filemtime($file);
        $tag = '"' . dechex($modified) . '-' . dechex($size) . '"';
        header('Content-Type: ' . $type . (strncmp($type, 'text/', 5) === 0 ? '; charset=utf-8' : ''));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=31536000, immutable');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $modified) . ' GMT');
        header('ETag: ' . $tag);
        header('Accept-Ranges: bytes');
        if (! preg_match('@^(image|video|audio)/|^text/(css|plain)$|/pdf$@', $type)) { header('Content-Disposition: attachment; filename="' . basename($file) . '"'); }
        if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $tag || (! isset($_SERVER['HTTP_IF_NONE_MATCH']) && strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '') >= $modified)) {
            http_response_code(304);
            return;
        }
        $first = 0;
        $last = $size - 1;
        $ifRange = $_SERVER['HTTP_IF_RANGE'] ?? '';
        if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $match) && ($match[1] !== '' || $match[2] !== '') && ($ifRange === '' || $ifRange === $tag)) {
            if ($match[1] === '') { $first = max(0, $size - (int) $match[2]); }
            else { $first = (int) $match[1]; if ($match[2] !== '') { $last = min($last, (int) $match[2]); } }
            if ($first > $last) {
                http_response_code(416);
                header("Content-Range: bytes */$size");
                return;
            }
            http_response_code(206);
            header("Content-Range: bytes $first-$last/$size");
        }
        header('Content-Length: ' . ($last - $first + 1));
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') { return; }
        while (ob_get_level()) { ob_end_clean(); }
        @set_time_limit(0);
        $handle = fopen($file, 'rb');
        fseek($handle, $first);
        for ($left = $last - $first + 1; $left > 0 && ! feof($handle) && ! connection_aborted(); $left -= strlen($data)) {
            $data = fread($handle, min(262144, $left));
            if ($data === false || $data === '') { break; }
            echo $data;
            flush();
        }
        fclose($handle);
    }

    /**
     * Starts an answer that the browser saves as a file. Afterwards, output the contents and call exit.
     *
     * @param string $name  name of the file
     */
    public static function startDownload(string $name, string $type): void {
        while (ob_get_level()) { ob_end_clean(); }
        header('Content-Type: ' . $type);
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w. -]+/', '_', Collective_Text::toPlainLetters($name)) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
    }

    private static function notFound(): void {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: max-age=60');
        header('X-Robots-Tag: noindex');
        echo 'Not found';
    }
}
