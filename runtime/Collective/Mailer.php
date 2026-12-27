<?php
/**
 * Sends e-mail, through an SMTP account or PHP's mail().
 *
 * Mail is queued first: hosts limit how much an account may send per hour, and a failing mail server must
 * not make a page fail.
 */
final class Collective_Mailer {

    const MAX_ATTEMPTS = 6;
    /** Mail with at least this priority is sent even if the limit has been reached: somebody waits for it. */
    const URGENT = 9;

    /**
     * Queues an e-mail.
     *
     * @param string $to  an address, optionally with a name: "Jo Doe" <jo@example.com>. A screen name followed by @users is replaced by the member's address.
     * @param array $options  html, replyTo, fromName, unsubscribeUrl, priority (0 to 9), images (array of data, type and cid)
     */
    public static function send(string $to, string $subject, string $text, array $options = array()): bool {
        if (! self::queue($to, $subject, $text, $options)) { return false; }
        Collective_Jobs::noteWork();
        return true;
    }

    /** Puts an e-mail into the queue and returns its number, or 0 if the address is not valid. Nobody takes it out in the next $wait seconds. */
    private static function queue(string $to, string $subject, string $text, array $options = array(), int $wait = 0): int {
        list($name, $address) = self::parse($to);
        if (preg_match('/^(.+)@users$/', $address, $match)) {
            try { $address = (string) XN_Profile::load($match[1])->email; } catch (XN_Exception $e) { return 0; }
        }
        $address = self::normalizeAddress($address);
        if ($address === null) { return 0; }
        list($headers, $body) = self::compose($text, $options['html'] ?? '', $options['images'] ?? array());
        $headers += array('From' => self::format((string) ($options['fromName'] ?? Collective_Settings::get('app.name')), self::sender()),
                'Date' => date(DATE_RFC2822), 'Message-ID' => '<' . Collective_Crypto::token(18) . '@' . self::domain() . '>', 'Auto-Submitted' => 'auto-generated', 'X-Auto-Response-Suppress' => 'All');
        if (! empty($options['replyTo'])) {
            list($replyName, $replyAddress) = self::parse($options['replyTo']);
            if (self::normalizeAddress($replyAddress)) { $headers['Reply-To'] = self::format($replyName, self::normalizeAddress($replyAddress)); }
        }
        if (! empty($options['unsubscribeUrl'])) {
            $headers['List-Unsubscribe'] = '<' . str_replace(array("\r", "\n", '<', '>'), '', $options['unsubscribeUrl']) . '>';
            $headers['List-Unsubscribe-Post'] = 'List-Unsubscribe=One-Click'; // the page also accepts a request from the mail program (RFC 8058)
        }
        return (int) Collective_Db::insert('mail_queue', array('priority' => (int) ($options['priority'] ?? 5), 'recipient' => self::format($name, $address), 'subject' => trim(preg_replace('/\s+/u', ' ', $subject)),
                'headers' => json_encode($headers), 'body' => $body, 'run_after' => time() + $wait, 'created' => time()));
    }

    // Delivery -------------------------------------------------------------------------------------

    /**
     * Sends queued mail until the time or the hourly allowance is used up. Returns false if there would have been more to do
     * with more time.
     */
    public static function deliver(float $end): bool {
        Collective_Config::refresh(); // somebody may have entered another account for e-mail in the meantime
        $limit = (int) Collective_Config::get('mail.per_hour', 200);
        $sent = (int) Collective_Db::value('SELECT COUNT(*) FROM {mail_queue} WHERE sent > ?', array(time() - 3600));
        $smtp = null;
        $isOver = false;
        while (true) {
            $minimum = $sent < $limit ? 0 : self::URGENT;
            $now = time();
            $mail = Collective_Db::row('SELECT * FROM {mail_queue} WHERE sent = 0 AND priority >= ? AND run_after <= ? ORDER BY priority DESC, run_after, id LIMIT 1', array($minimum, $now));
            if (! $mail || ($isOver = microtime(true) >= $end)) { break; }
            // Postponing it first means that it is not sent twice if this process is stopped
            if (! Collective_Db::exec('UPDATE {mail_queue} SET run_after = ?, attempts = attempts + 1 WHERE id = ? AND attempts = ? AND sent = 0', array($now + 60 * 4 ** (int) $mail['attempts'], (int) $mail['id'], (int) $mail['attempts']))) { continue; }
            try {
                self::transmit($mail, $smtp);
                Collective_Db::update('mail_queue', array('sent' => time(), 'body' => null, 'last_error' => null), array('id' => (int) $mail['id']));
                $sent++;
            } catch (Throwable $e) {
                $smtp = null;
                $isFinal = $mail['attempts'] + 1 >= self::MAX_ATTEMPTS || $e->getCode() >= 500;
                error_log('An e-mail could not be sent' . ($isFinal ? '' : ' and will be tried again') . ': ' . $e->getMessage());
                Collective_Settings::set('mail.last_error', gmdate('Y-m-d H:i') . ' ' . $e->getMessage());
                Collective_Db::update('mail_queue', array('last_error' => mb_substr($e->getMessage(), 0, 1000)) + ($isFinal ? array('sent' => -1, 'body' => null) : array()), array('id' => (int) $mail['id']));
                if ($e->getCode() === Collective_Smtp::NO_CONNECTION) { break; } // the next one would fail as well
            }
        }
        if ($smtp) { $smtp->quit(); }
        return ! $isOver;
    }

    private static function transmit(array $mail, ?Collective_Smtp &$smtp): void {
        $headers = json_decode($mail['headers'], true);
        list($name, $address) = self::parse($mail['recipient']);
        $transport = Collective_Config::get('mail.transport', 'mail');
        if ($transport === 'log') { // for tests and local development
            file_put_contents(Collective_Config::get('mail.path', Collective_Config::privatePath('mail.log')), json_encode(array('to' => $mail['recipient'], 'subject' => $mail['subject'], 'headers' => $headers, 'body' => $mail['body']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
            return;
        }
        if ($transport === 'smtp') {
            if (! $smtp) { $smtp = new Collective_Smtp(Collective_Config::get('mail', array())); }
            $smtp->send(self::sender(), $address, self::lines(array('To' => $mail['recipient'], 'Subject' => self::encodeText($mail['subject'])) + $headers) . "\r\n\r\n" . $mail['body']);
            return;
        }
        if (! function_exists('mail')) { throw new Exception('The host has switched off mail(); enter an SMTP account in the settings', Collective_Smtp::NO_CONNECTION); }
        // PHP would try to start a program that is not there, and the shell would complain about it every time
        require_once NF_APP_BASE . '/collective/start.php';
        if (Collective\Mail::isMissing()) { throw new Exception('This host has no program for e-mail; enter an SMTP account in the settings', Collective_Smtp::NO_CONNECTION); }
        $arguments = array($mail['recipient'], self::encodeText($mail['subject']), $mail['body'], self::lines($headers));
        error_clear_last(); // or an older one would be given as the reason
        // With the network's own address as the sender, replies about undeliverable mail go there; some hosts forbid setting it
        if (! @mail(...array_merge($arguments, array('-f' . self::sender()))) && ! @mail(...$arguments)) {
            throw new Exception('mail() failed: ' . (error_get_last()['message'] ?? 'no reason given'));
        }
    }

    /**
     * Sends an e-mail at once instead of queueing it, so that the owner can see whether the settings are right.
     *
     * @return string|null  why it could not be handed to the mail server, or null
     */
    public static function sendNow(string $to, string $subject, string $text): ?string {
        // It is this process that sends it. Should it be stopped in the middle, others take over after a while
        $id = self::queue($to, $subject, $text, array('priority' => self::URGENT), 900);
        if (! $id) { return 'The address is not valid'; }
        $mail = Collective_Db::row('SELECT * FROM {mail_queue} WHERE id = ?', array($id));
        $smtp = $error = null;
        try {
            self::transmit($mail, $smtp);
            if ($smtp) { $smtp->quit(); }
        } catch (Throwable $e) { $error = $e->getMessage(); }
        Collective_Db::update('mail_queue', array('sent' => $error === null ? time() : -1, 'body' => null, 'last_error' => $error), array('id' => $id));
        return $error;
    }

    /** Returns how many e-mails with at most this priority are still waiting. */
    public static function waiting(int $priority = 9): int {
        return (int) Collective_Db::value('SELECT COUNT(*) FROM {mail_queue} WHERE sent = 0 AND priority <= ?', array($priority));
    }

    /** Forgets e-mails that were sent, or given up, two days ago. */
    public static function clean(): void {
        Collective_Db::exec('DELETE FROM {mail_queue} WHERE sent <> 0 AND created < ?', array(time() - 172800));
    }

    // Composing ------------------------------------------------------------------------------------

    /** Returns array(headers, body) for a text and its HTML version. */
    public static function compose(string $text, string $html = '', array $images = array()): array {
        if (trim($text) === '' && $html !== '') { $text = Collective_Text::fromHtml($html); }
        $part = static fn ($type, $data) => "Content-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode(preg_replace('/\r\n?|\n/', "\r\n", $data)));
        if ($html === '') {
            list($head, $body) = explode("\r\n\r\n", $part('text/plain', $text), 2);
            preg_match_all('/^([\w-]+): (.*)$/m', $head, $lines);
            return array(array('MIME-Version' => '1.0') + array_combine($lines[1], array_map('trim', $lines[2])), $body);
        }
        $boundary = '=_' . bin2hex(random_bytes(12));
        $body = "--$boundary\r\n" . $part('text/plain', $text) . "--$boundary\r\n" . $part('text/html', $html) . "--$boundary--\r\n";
        $type = "multipart/alternative; boundary=\"$boundary\"";
        if ($images) {
            $outer = '=_' . bin2hex(random_bytes(12));
            $body = "--$outer\r\nContent-Type: $type\r\n\r\n$body";
            foreach ($images as $image) {
                $body .= "--$outer\r\nContent-Type: {$image['type']}\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <{$image['cid']}>\r\nContent-Disposition: inline\r\n\r\n" . chunk_split(base64_encode($image['data']));
            }
            $body .= "--$outer--\r\n";
            $type = "multipart/related; boundary=\"$outer\"";
        }
        return array(array('MIME-Version' => '1.0', 'Content-Type' => $type), $body);
    }

    private static function lines(array $headers): string {
        $lines = array();
        foreach ($headers as $name => $value) { $lines[] = $name . ': ' . trim(preg_replace('/(?<!\r)\n(?![ \t])|\r(?!\n)|\r\n(?![ \t])/', ' ', (string) $value)); }
        return implode("\r\n", $lines);
    }

    /** Encodes text for a header line. */
    public static function encodeText(string $text): string {
        return preg_match('/^[\x20-\x7e]*$/', $text) ? $text : mb_encode_mimeheader($text, 'UTF-8', 'B', "\r\n");
    }

    /** Returns Name <address>, with the name in quotes or encoded if necessary. */
    public static function format(?string $name, string $address): string {
        $name = trim(preg_replace('/[\x00-\x1f\x7f]+/', ' ', (string) $name));
        if ($name === '') { return $address; }
        if (preg_match('/[^\x20-\x7e]/', $name)) { $name = self::encodeText($name); }
        elseif (preg_match('/[^\w !#$%&\'*+\/=?^`{|}~-]/', $name)) { $name = '"' . addcslashes($name, '"\\') . '"'; }
        return "$name <$address>";
    }

    /** Splits "Name" <address> into array(name, address). */
    public static function parse(string $text): array {
        if (! preg_match('/^(.*)<([^<>]+)>\s*$/su', trim($text), $match)) { return array('', trim($text)); }
        $name = trim($match[1]);
        if (preg_match('/^"(.*)"$/s', $name, $quoted)) { $name = stripslashes($quoted[1]); }
        return array(strpos($name, '=?') === false ? $name : mb_decode_mimeheader($name), trim($match[2]));
    }

    /** Returns an address as mail servers expect it, or null if it is not valid. */
    private static function normalizeAddress(string $address): ?string {
        $at = strrpos($address, '@');
        if ($at === false || preg_match('/[\x00-\x20\x7f<>]/', $address)) { return null; }
        $domain = substr($address, $at + 1);
        if (preg_match('/[^\x00-\x7f]/', $domain)) {
            $domain = function_exists('idn_to_ascii') ? idn_to_ascii($domain) : false;
            if (! $domain) { return null; }
        }
        $address = substr($address, 0, $at) . '@' . $domain;
        return filter_var($address, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE) ? $address : null;
    }

    /** The address that mail comes from. It must belong to the network's domain, or receivers take it for forged. */
    public static function sender(): string {
        return Collective_Config::get('mail.from') ?: 'noreply@' . self::domain();
    }

    private static function domain(): string {
        return preg_replace('/^www\.|:\d+$/', '', Collective_Request::host());
    }
}
