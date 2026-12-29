<?php
/**
 * Gets the program from where it is developed, and puts it in its place: for install.php, which can be alone in its folder,
 * and for networks that keep up with the newest version. Nothing else of the program is used here, because there may be
 * nothing else yet.
 *
 * A source is "owner/name@branch" at GitHub, or the path of an archive (.tar.gz) for servers without a way out.
 */
final class Collective_Fetch {

    /** Where the program is developed, and the branch with its newest state. install.php names the same one. */
    const SOURCE = 'Elshara/Collective@claude/sleepy-brown-290l4w';

    /** What can be needed of the repository; the rest is not even unpacked. */
    const WANTED = '~^(?:(?:collective|runtime|docs|build|private)/.+|files/\.gitkeep|(?:index|install|cron|collective)\.php|(?:README|CHANGELOG)\.md)$~D';

    /** What the original of 2008 needs in addition. A folder that has it gets the newest state of it as well. */
    const ORIGINAL = '~^(?:(?:lib|widgets|instances|runtime|xn|xn_resources)/.+|xn_private/[^/]+\.xml)$~D';

    /** Returns the sign of the newest state, or '' if it cannot be found out now. */
    public static function newest(string $source = self::SOURCE): string {
        if (self::isArchive($source)) { return is_file($source) ? sha1_file($source) : ''; }
        list($name, $branch) = explode('@', $source, 2);
        try { $said = self::get("https://github.com/$name.git/info/refs?service=git-upload-pack"); } catch (RuntimeException $e) { return ''; }
        return preg_match('~([0-9a-f]{40}) refs/heads/' . preg_quote($branch, '~') . '$~m', $said, $match) ? $match[1] : '';
    }

    /**
     * Gets the newest state and puts it into a folder. Files that are the same stay untouched, and nothing changes unless all
     * of it has arrived and can be read by PHP. Returns the version, the sign of the state, and the files that are different.
     * With $isOriginal, the original of 2008 comes as well; without an answer, it does where it is already.
     */
    public static function bring(string $root, string $source = self::SOURCE, ?bool $isOriginal = null): array {
        $isOriginal = $isOriginal ?? is_file("$root/lib/index.php");
        @set_time_limit(300);
        @ignore_user_abort(true);
        $work = self::folder($root);
        try {
            $pack = "$work/program.tar.gz";
            if (self::isArchive($source)) { if (! @copy($source, $pack)) { throw new RuntimeException("The file $source cannot be read."); } }
            else { list($name, $branch) = explode('@', $source, 2); self::get("https://codeload.github.com/$name/tar.gz/refs/heads/$branch", $pack); }
            $state = self::unpack($pack, "$work/program", $isOriginal) ?: sha1_file($pack);
            if (! is_file("$work/program/build/contents.php")) { throw new RuntimeException('What has arrived is not the program.'); }
            $make = require "$work/program/build/contents.php";
            list($version, $contents) = $make();
            $changed = array();
            foreach ($contents as $file => $data) {
                if (is_file("$root/$file") && (str_starts_with($file, 'private/') || str_starts_with($file, 'files/') || hash_file('sha256', "$root/$file") === hash('sha256', $data))) { continue; }
                // A version with a mistake in it would take away the way back
                if (str_ends_with($file, '.php') && function_exists('token_get_all')) { try { token_get_all($data, TOKEN_PARSE); } catch (ParseError $e) { throw new RuntimeException("The newest version has a mistake in $file and cannot be used: " . $e->getMessage()); } }
                $changed[] = $file;
            }
            $older = $isOriginal ? self::original($work, $root, $contents) : array();
            // The list goes first: as long as it names another version than the one that runs, visitors are asked to wait
            usort($changed, static function ($a, $b) { $rank = array('collective/files.txt' => -1, 'runtime/bootstrap.php' => 1); return array($rank[$a] ?? 0, $a) <=> array($rank[$b] ?? 0, $b); });
            // Before it, what no list names: a setup that is interrupted here begins again
            foreach ($older as $file) { self::put("$root/$file", (string) file_get_contents("$work/program/$file")); }
            foreach ($changed as $file) { self::put("$root/$file", $contents[$file]); }
            self::put("$root/private/source.txt", "$source $state\n");
            if (function_exists('opcache_reset')) { @opcache_reset(); }
            return array('version' => $version, 'state' => $state, 'changed' => array_merge($older, $changed));
        } finally { self::clear($work); }
    }

    /** Returns where the program in a folder has come from: [source, sign of its state]; empty if nobody knows. */
    public static function origin(string $root): array {
        $file = "$root/private/source.txt";
        $said = is_file($file) ? explode(' ', trim((string) @file_get_contents($file))) : array();
        return count($said) === 2 ? $said : array('', '');
    }

    private static function isArchive(string $source): bool { return substr($source, -7) === '.tar.gz'; }

    /** Returns what an address answers, or keeps it in a file. What a host forbids one way, it often allows another way. */
    public static function get(string $url, ?string $path = null): string {
        $why = array();
        foreach (array('byCurl', 'byStream', 'bySocket') as $way) {
            $out = $path === null ? fopen('php://temp', 'w+') : fopen($path, 'w+');
            try { $problem = self::$way($url, $out); } catch (Throwable $e) { $problem = $e->getMessage(); }
            if ($problem === '' && ftell($out) > 0) {
                rewind($out);
                $said = $path === null ? (string) stream_get_contents($out) : '';
                fclose($out);
                return $said;
            }
            fclose($out);
            $why[] = substr($way, 2) . ': ' . ($problem ?: 'nothing came');
        }
        throw new RuntimeException(parse_url($url, PHP_URL_HOST) . ' could not be reached. ' . implode('; ', $why) . '.');
    }

    private static function byCurl(string $url, $out): string {
        $curl = function_exists('curl_init') ? @curl_init($url) : null;
        if (! $curl instanceof CurlHandle) { return 'the host does not allow it'; }
        curl_setopt_array($curl, array(CURLOPT_FILE => $out, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_TIMEOUT => 240, CURLOPT_FAILONERROR => true, CURLOPT_USERAGENT => 'Collective'));
        return curl_exec($curl) ? '' : (curl_error($curl) ?: 'no answer');
    }

    private static function byStream(string $url, $out): string {
        if (! ini_get('allow_url_fopen') || ! extension_loaded('openssl')) { return 'the host does not allow it'; }
        $in = @fopen($url, 'r', false, stream_context_create(array('http' => array('timeout' => 60, 'user_agent' => 'Collective'))));
        if (! is_resource($in)) { return error_get_last()['message'] ?? 'no answer'; }
        return stream_copy_to_stream($in, $out) ? '' : 'nothing came';
    }

    private static function bySocket(string $url, $out, int $turns = 5): string {
        $parts = parse_url($url);
        if (! function_exists('stream_socket_client') || ! extension_loaded('openssl') || ($parts['scheme'] ?? '') !== 'https' || $turns < 1) { return 'the host does not allow it'; }
        $in = @stream_socket_client('tls://' . $parts['host'] . ':' . ($parts['port'] ?? 443), $code, $problem, 15);
        if (! is_resource($in)) { return $problem ?: 'no connection'; }
        stream_set_timeout($in, 60);
        fwrite($in, 'GET ' . ($parts['path'] ?? '/') . (isset($parts['query']) ? "?$parts[query]" : '') . " HTTP/1.0\r\nHost: $parts[host]\r\nUser-Agent: Collective\r\nAccept: */*\r\nConnection: close\r\n\r\n");
        $status = trim((string) fgets($in));
        $next = '';
        while (($line = trim((string) fgets($in))) !== '') {
            if (stripos($line, 'location:') === 0) { $next = trim(substr($line, 9)); }
            if (preg_match('/^transfer-encoding:.*chunked/i', $line)) { stream_filter_append($in, 'dechunk', STREAM_FILTER_READ); }
        }
        if ($next !== '' && preg_match('~^HTTP/\S+ 30~', $status)) { return self::bySocket($next, $out, $turns - 1); }
        if (! preg_match('~^HTTP/\S+ 200~', $status)) { return $status ?: 'no answer'; }
        return stream_copy_to_stream($in, $out) ? '' : 'nothing came';
    }

    /** Returns the files of the original of 2008 that are different or not there yet. They are many, so they are read one by one. */
    private static function original(string $work, string $root, array $contents): array {
        if (! is_file("$work/program/lib/index.php")) { throw new RuntimeException('The original of 2008 is not in what has arrived.'); }
        $files = array();
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$work/program", FilesystemIterator::SKIP_DOTS)) as $path) {
            $file = strtr(substr((string) $path, strlen("$work/program") + 1), '\\', '/');
            if (isset($contents[$file]) || ! preg_match(self::ORIGINAL, $file)) { continue; }
            if (! is_file("$root/$file") || filesize("$root/$file") !== $path->getSize() || hash_file('sha256', "$root/$file") !== hash_file('sha256', (string) $path)) { $files[] = $file; }
        }
        sort($files);
        return $files;
    }

    /** Unpacks what is wanted. Returns the sign of the state if the archive names it. */
    private static function unpack(string $pack, string $folder, bool $isOriginal): string {
        $in = function_exists('gzopen') ? @gzopen($pack, 'rb') : false;
        if (! $in) { throw new RuntimeException('The archive cannot be opened: PHP needs the part “zlib” for that.'); }
        $read = static function (int $size, bool $isKept = true) use ($in): string {
            for ($data = ''; $size > 0; $size -= strlen($part)) {
                $part = gzread($in, min($size, 65536));
                if ($part === false || $part === '') { throw new RuntimeException('The archive has not arrived completely.'); }
                if ($isKept) { $data .= $part; }
            }
            return $data;
        };
        $state = $long = '';
        while (true) {
            $head = $read(512);
            if (trim($head, "\0") === '') { break; }
            $name = rtrim(substr($head, 0, 100), "\0");
            $before = substr($head, 257, 5) === 'ustar' ? rtrim(substr($head, 345, 155), "\0") : '';
            $size = (int) octdec(trim(substr($head, 124, 12), " \0"));
            $type = $head[156];
            $path = $long !== '' ? $long : ($before === '' ? $name : "$before/$name");
            $path = (string) substr((string) strstr($path, '/'), 1); // without the folder around everything
            $isFile = $type === '0' || $type === "\0";
            $isWanted = $isFile && (preg_match(self::WANTED, $path) || $isOriginal && preg_match(self::ORIGINAL, $path)) && ! in_array('..', explode('/', $path), true);
            $data = $read($size, $isWanted || ! $isFile);
            if ($size % 512) { $read(512 - $size % 512, false); }
            if ($type === 'g' && preg_match('/ comment=([0-9a-f]{40})/', $data, $match)) { $state = $match[1]; }
            $long = $type === 'L' ? rtrim($data, "\0") : ($type === 'x' && preg_match('/^\d+ path=(.+)$/m', $data, $match) ? $match[1] : '');
            if ($isWanted) { self::put("$folder/$path", $data); }
        }
        gzclose($in);
        return $state;
    }

    /** Writes a file so that nobody ever sees half of it. */
    private static function put(string $path, string $data): void {
        if (! is_dir(dirname($path)) && ! @mkdir(dirname($path), 0755, true) && ! is_dir(dirname($path))) { throw new RuntimeException('The folder ' . dirname($path) . ' cannot be made: PHP may not write there.'); }
        $new = $path . '.' . bin2hex(random_bytes(4)) . '.new';
        if (@file_put_contents($new, $data) !== strlen($data)) { @unlink($new); throw new RuntimeException("The file $path cannot be written. Is there enough room, and may PHP write there?"); }
        @chmod($new, 0644);
        if (! @rename($new, $path)) { @unlink($new); throw new RuntimeException("The file $path cannot be replaced: PHP may not write there."); }
    }

    /** Makes a folder for the time of the work. */
    private static function folder(string $root): string {
        foreach (array(sys_get_temp_dir(), "$root/private") as $place) {
            $folder = "$place/collective-" . bin2hex(random_bytes(8));
            if (@mkdir($folder, 0700, true)) { return $folder; }
        }
        throw new RuntimeException('PHP may not write files on this server, not even for a moment.');
    }

    private static function clear(string $folder): void {
        if (! is_dir($folder)) { return; }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $one) { $one->isDir() ? @rmdir((string) $one) : @unlink((string) $one); }
        @rmdir($folder);
    }
}
