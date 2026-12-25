<?php
/**
 * Fetches other web pages, and turns binary data into content objects.
 */
class XN_REST {

    public static $TRACE = '';
    public static $SECURITY_TOKEN = '';
    public static $LOCAL_API_HOST_PORT = '';
    public static $APPCORE_IP = '';

    protected static $instance = null;
    private $lastCode = 0;
    private $lastHeaders = array();

    /** Returns the contents of an address. @throws XN_Exception  if it cannot be fetched */
    public static function get($url) {
        return static::getInstance()->doRequest('GET', $url);
    }

    public static function post($url, $body = null, $contentType = null, $additionalHeaders = null) {
        return static::getInstance()->doRequest('POST', $url, $body, $contentType, $additionalHeaders);
    }

    public static function put($url, $body = null, $contentType = null, $additionalHeaders = null) {
        return static::getInstance()->doRequest('PUT', $url, $body, $contentType, $additionalHeaders);
    }

    public static function getLastResponseCode() {
        return static::getInstance()->lastCode;
    }

    /** Returns the headers of the last answer, keyed by names such as Content-Type. */
    public static function getLastResponseHeaders() {
        return static::getInstance()->lastHeaders;
    }

    protected static function getInstance() {
        if (! self::$instance) { self::$instance = new XN_REST(); }
        return self::$instance;
    }

    /** Lets tests replace the object that makes the requests. */
    protected static function setInstance($instance) {
        self::$instance = $instance;
    }

    protected function doRequest($method, $url, &$body = null, $contentType = null, $additionalHeaders = null) {
        if (preg_match('@^/content\?@', $url)) { return $this->createContent($url, (string) $body, $contentType); }
        $file = Collective_Files::read($url);
        if ($file) {
            $this->lastCode = 200;
            $this->lastHeaders = array('Content-Type' => $file['type'], 'Content-Length' => (string) strlen($file['data']));
            return $file['data'];
        }
        $headers = (array) $additionalHeaders;
        if (is_array($body)) { $body = http_build_query($body); $contentType = $contentType ?: 'application/x-www-form-urlencoded'; }
        if ($contentType) { $headers['Content-Type'] = $contentType; }
        $response = Collective_Http::fetch($url, array('method' => $method, 'headers' => $headers, 'body' => $body));
        $this->lastCode = $response['status'];
        $this->lastHeaders = array();
        foreach ($response['headers'] as $name => $value) { $this->lastHeaders[ucwords($name, '-')] = $value; }
        if ($response['status'] < 200 || $response['status'] >= 300) { throw new XN_Exception("Could not fetch $url: " . ($response['error'] ?? "status {$response['status']}"), $response['status']); }
        return $response['body'];
    }

    /** Stores a content object of the given type that holds the data as its file. */
    private function createContent(string $url, string $data, ?string $contentType): string {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $parameters);
        $contentType = trim(strtok((string) $contentType, ';'));
        $content = XN_Content::create($parameters['type'] ?? 'UploadedFile', $parameters['title'] ?? null);
        $content->_attachFile(Collective_Files::storeData($data, strtolower($parameters['type'] ?? 'file') . '.' . (array_search($contentType, Collective_Files::TYPES, true) ?: 'bin'), $contentType ?: null));
        $content->save();
        $this->lastCode = 201;
        $this->lastHeaders = array('Content-Type' => 'application/atom+xml');
        return '<entry><id>' . $content->id . '</id></entry>';
    }
}
