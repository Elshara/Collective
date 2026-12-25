<?php
/**
 * Receives large files in parts.
 *
 * Shared hosts often accept only a few megabytes per request, which is less than a photo from a phone needs. So
 * uploads.js sends a file in several requests, which are put together here. The form then names the finished file
 * (uploaded[field] = key) instead of containing it. See Collective_Request::prepareUploads().
 */
final class Collective_Uploads {

    const ADDRESS = '/xn/upload';

    /** Unfinished uploads are kept for a day, so that they can be continued after a break of the connection. */
    const LIFETIME = 86400;

    /** Returns the size of the largest file that members may upload, in bytes. */
    public static function largestFile(): int {
        return max(1, (int) Collective_Config::get('max_upload_mb', 512)) * 1048576;
    }

    /** Returns the size of the largest request that the host accepts, in bytes. */
    public static function largestRequest(): int {
        $limits = array();
        foreach (array('post_max_size', 'upload_max_filesize') as $name) {
            $limit = Collective_Images::bytes((string) ini_get($name));
            if ($limit > 0) { $limits[] = $limit; }
        }
        return $limits ? min($limits) : 1073741824;
    }

    /** Returns the size of the parts to send, in bytes. */
    public static function partSize(): int {
        return max(65536, min(4194304, (int) (self::largestRequest() * 0.9)));
    }

    /**
     * Answers a request that brings a part of a file, as the body of a POST. Parameters in the address:
     * upload - the key of the file, empty for its first part; offset - where the part belongs; total - size of the file.
     *
     * @return bool  whether the path is the one for parts
     */
    public static function serve(string $path): bool {
        if ($path !== self::ADDRESS) { return false; }
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); self::answer(405, array('error' => 'Not a POST')); return true; }
        $member = Collective_Session::screenName();
        if ($member === null) { self::answer(401, array('error' => 'signed-out')); return true; }
        $number = static fn ($name) => isset($_GET[$name]) && is_string($_GET[$name]) && preg_match('/^\d{1,15}$/D', $_GET[$name]) ? (int) $_GET[$name] : 0;
        $offset = $number('offset');
        $total = $number('total');
        if ($total > self::largestFile()) { self::answer(413, array('error' => 'too-large', 'largest' => self::largestFile())); return true; }
        $key = isset($_GET['upload']) && is_string($_GET['upload']) ? $_GET['upload'] : '';
        if ($key === '') {
            self::cleanUp($member, $total);
            $free = function_exists('disk_free_space') ? @disk_free_space(Collective_Files::temporaryDirectory()) : false;
            if ($free !== false && $free > 0 && $free < $total + 20971520) { self::answer(507, array('error' => 'disk-full')); return true; }
            $key = self::owner($member) . Collective_Crypto::token(18);
            touch(self::path($key));
        }
        // The key starts with a mark of the member, so nobody can add to somebody else's file
        if (! self::isKey($key) || strncmp($key, self::owner($member), 8) !== 0 || ! is_file(self::path($key))) { self::answer(404, array('error' => 'unknown')); return true; }
        list($status, $size) = self::append(self::path($key), $offset, $total);
        self::answer($status, array('upload' => $key, 'size' => $size));
        return true;
    }

    /** Adds the body of the request to a file. @return array  status of the answer, and the present size of the file */
    private static function append(string $path, int $offset, int $total): array {
        $target = fopen($path, 'cb');
        if (! $target || ! flock($target, LOCK_EX)) { return array(503, 0); }
        try {
            clearstatcache(true, $path);
            $size = (int) fstat($target)['size'];
            // The part was sent before, or one before it is missing. The answer tells where to go on.
            if ($offset !== $size) { return array(409, $size); }
            fseek($target, $size);
            $source = fopen('php://input', 'rb');
            // Refuse more than was announced, because the free space was checked for that much
            $copied = stream_copy_to_stream($source, $target, max(0, $total - $size) + 1);
            fclose($source);
            if ($copied === false || $size + $copied > $total) {
                ftruncate($target, $size);
                return array($copied === false ? 507 : 413, $size);
            }
            // A part that was cut off is kept; the sender goes on from there
            return array(200, $size + $copied);
        } finally {
            fflush($target);
            flock($target, LOCK_UN);
            fclose($target);
        }
    }

    /**
     * Returns a finished file as an entry of $_FILES, or null if there is none with the key. It is deleted when the request ends.
     *
     * @param string $name  the name that the file had on the member's device
     */
    public static function take(string $key, string $name): ?array {
        if (! self::isKey($key) || ! is_file(self::path($key))) { return null; }
        $path = self::path($key);
        register_shutdown_function(static function () use ($path) { @unlink($path); });
        return array('name' => $name, 'type' => '', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($path), 'isInParts' => true);
    }

    private static function isKey(string $key): bool {
        return (bool) preg_match('/^[0-9a-f]{8}[A-Za-z0-9_-]{20,40}$/D', $key);
    }

    private static function owner(string $member): string {
        return substr(hash_hmac('sha256', $member, Collective_Config::key('uploads')), 0, 8);
    }

    private static function path(string $key): string {
        return Collective_Files::temporaryDirectory() . '/part-' . $key;
    }

    /** Deletes files that were never used, and the member's oldest ones if they take up too much space. */
    private static function cleanUp(string $member, int $needed): void {
        $own = array();
        foreach (glob(Collective_Files::temporaryDirectory() . '/part-*') ?: array() as $path) {
            $time = (int) @filemtime($path);
            if ($time < time() - self::LIFETIME) { @unlink($path); }
            elseif (strncmp(basename($path), 'part-' . self::owner($member), 13) === 0) { $own[$path] = $time; }
        }
        arsort($own);
        $budget = 2 * self::largestFile() - $needed;
        foreach (array_keys($own) as $number => $path) {
            $budget -= (int) @filesize($path);
            if ($budget < 0 || $number >= 50) { @unlink($path); }
        }
    }

    private static function answer(int $status, array $data): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        echo json_encode($data);
    }
}
