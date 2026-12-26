<?php
/**
 * A small mail server for tests. It takes letters from whoever knows the password, and writes them into a file, one JSON
 * object per line. As with a real one, it takes a moment.
 *
 *     php test/site/letters.php PORT FILE PASSWORD
 */
if (PHP_SAPI !== 'cli') { exit; }
[, $port, $file, $password] = $argv;
$server = stream_socket_server("tcp://127.0.0.1:$port");
while ($guest = @stream_socket_accept($server, 120)) {
    stream_set_timeout($guest, 10);
    $say = static fn (string $line) => fwrite($guest, "$line\r\n");
    $say('220 letters.example is ready');
    $letter = ['to' => []];
    $isKnown = false;
    while (($line = fgets($guest)) !== false) {
        $line = rtrim($line, "\r\n");
        if (preg_match('/^EHLO /i', $line)) { $say('250-letters.example'); $say('250 AUTH PLAIN LOGIN'); }
        elseif (preg_match('/^AUTH PLAIN (.*)$/i', $line, $match)) { [, $user, $given] = explode("\0", base64_decode($match[1])) + ['', '', '']; $isKnown = $given === $password; $letter['user'] = $user; $say($isKnown ? '235 Welcome' : '535 Wrong user name or password'); }
        elseif (preg_match('/^QUIT/i', $line)) { $say('221 Good bye'); break; }
        elseif (! $isKnown) { $say('530 Please sign in'); }
        elseif (preg_match('/^MAIL FROM:<(.*?)>/i', $line, $match)) { $letter['from'] = $match[1]; $say('250 Yes'); }
        elseif (preg_match('/^RCPT TO:<(.*?)>/i', $line, $match)) { $letter['to'][] = $match[1]; $say('250 Yes'); }
        elseif (preg_match('/^DATA/i', $line)) {
            $say('354 Go on');
            for ($text = ''; ($line = fgets($guest)) !== false && rtrim($line, "\r\n") !== '.';) { $text .= preg_replace('/^\.\./', '.', $line); }
            file_put_contents($file, json_encode($letter + ['text' => $text], JSON_INVALID_UTF8_SUBSTITUTE) . "\n", FILE_APPEND | LOCK_EX);
            $letter['to'] = [];
            usleep(400000);
            $say('250 It is on its way');
        } else { $say('500 What?'); }
    }
    fclose($guest);
}
