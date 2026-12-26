<?php
namespace Collective;

/**
 * Sends the finished file to the browser. A download that was interrupted goes on where it has stopped.
 */
return function (Export $export): void {
    $size = (int) $export->size;
    $tag = '"' . substr(md5("$export->id $export->finished $size"), 0, 20) . '"';
    $format = Formats::find((string) $export->format);
    [$first, $last] = [0, $size - 1];
    $ifRange = $_SERVER['HTTP_IF_RANGE'] ?? '';
    if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $match) && ($match[1] !== '' || $match[2] !== '') && ($ifRange === '' || $ifRange === $tag)) {
        if ($match[1] === '') { $first = max(0, $size - (int) $match[2]); } else { $first = (int) $match[1]; if ($match[2] !== '') { $last = min($last, (int) $match[2]); } }
        if ($first > $last) { http_response_code(416); header("Content-Range: bytes */$size"); return; }
        http_response_code(206);
        header("Content-Range: bytes $first-$last/$size");
    }
    while (ob_get_level()) { ob_end_clean(); }
    @ini_set('zlib.output_compression', 'Off');
    @set_time_limit(0);
    header('Content-Type: ' . ($format->type ?? 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w.-]+/', '-', (string) $export->called) . '"');
    header('Content-Length: ' . ($last - $first + 1));
    header('Accept-Ranges: bytes');
    header("ETag: $tag");
    header('Cache-Control: private, no-cache');
    header('X-Accel-Buffering: no');
    header('X-Robots-Tag: noindex');
    header('X-Content-Type-Options: nosniff');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') { return; }
    foreach ($export->pieces($first, $last) as $piece) {
        echo $piece;
        flush();
        if (connection_aborted()) { return; }
    }
};
