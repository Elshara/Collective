<?php
/**
 * Prepares pictures: turns phone photos upright, removes the place where they were taken, limits their
 * size, and makes the smaller copies that pages show.
 */
final class Collective_Images {

    /** Longest side that is kept. Larger originals only cost disk space, which is limited on shared hosting. */
    const MAX_SIDE = 2560;
    /** How many different copies of one picture may exist, so that nobody can fill the disk by asking for every size. */
    const MAX_COPIES = 60;
    const QUALITY = 84;

    /**
     * Makes an uploaded picture upright and not too large, and removes the camera's notes from it, which
     * often include the member's location.
     */
    public static function normalize(string $path, string $type): void {
        $size = @getimagesize($path);
        if (! $size || ! in_array($type, array('image/jpeg', 'image/png', 'image/webp'), true)) { return; }
        list($width, $height) = $size;
        $turn = $type === 'image/jpeg' ? self::orientation($path) : 1;
        $limit = (int) Collective_Config::get('max_image_side', self::MAX_SIDE);
        $tooLarge = max($width, $height) > $limit;
        if (! $tooLarge && $turn === 1 && ! ($type === 'image/jpeg' && self::hasNotes($path))) { return; }
        $image = self::read($path, $type, $width, $height);
        if (! $image) {
            if ($type === 'image/jpeg') { self::stripNotes($path); } // not enough memory to decode it: at least protect the member's privacy
            return;
        }
        $image = self::turn($image, $turn);
        if ($tooLarge) {
            $scale = $limit / max(imagesx($image), imagesy($image));
            $image = self::resample($image, 0, 0, imagesx($image), imagesy($image), max(1, (int) round(imagesx($image) * $scale)), max(1, (int) round(imagesy($image) * $scale)), $type !== 'image/jpeg');
        }
        self::write($image, $path, $type, 90);
    }

    /**
     * Returns the path of a copy of the picture with the size that an address asks for.
     *
     * @param string $path  the original
     * @param array $query  width, height: the size it must fit in; crop: "1:1" cuts it to that shape; size: both sides of a square
     * @return string|null  null if the original should be used
     */
    public static function copyFor(string $path, array $query): ?string {
        $request = self::parse($query);
        if (! $request) { return null; }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $target = self::copyPath($path, $request);
        if (is_file($target)) { return $target; }
        $size = @getimagesize($path);
        if (! $size || ! isset(Collective_Files::TYPES[$extension])) { return null; }
        list($width, $height) = $size;
        list($x, $y, $partWidth, $partHeight, $newWidth, $newHeight) = self::fit($width, $height, $request);
        if ($newWidth >= $width && $newHeight >= $height && $partWidth === $width && $partHeight === $height) { return null; }
        $copies = glob(dirname($path) . '/_*');
        if (count($copies) >= self::MAX_COPIES) { return $copies[array_rand($copies)]; }
        $type = Collective_Files::TYPES[$extension];
        $image = self::read($path, $type, $width, $height);
        if (! $image) { return null; }
        $copyType = Collective_Files::TYPES[pathinfo($target, PATHINFO_EXTENSION)];
        $copy = self::resample($image, $x, $y, $partWidth, $partHeight, $newWidth, $newHeight, $copyType !== 'image/jpeg');
        return self::write($copy, $target, $copyType, self::QUALITY) ? $target : null;
    }

    /** Returns the name that a copy has or would have: _300x200c1x1_photo.webp. */
    public static function copyPath(string $path, array $request): string {
        $name = basename($path);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        // WebP is about a third smaller than JPEG and PNG; animations and programs that cannot read it keep their format
        $new = ! $request['plain'] && $extension !== 'gif' && self::canWrite('webp') ? 'webp' : ($extension === 'avif' || $extension === 'ico' ? 'png' : $extension);
        return dirname($path) . '/_' . $request['width'] . 'x' . $request['height'] . ($request['crop'] ? 'c' . $request['crop'][0] . 'x' . $request['crop'][1] : '')
                . '_' . pathinfo($name, PATHINFO_FILENAME) . '.' . $new;
    }

    /**
     * Reads the wanted size from the parameters of an address.
     *
     * @return array|null  width, height (0 = any), crop (null or two numbers), plain (whether to keep the format); null if no size is given
     */
    public static function parse(array $query): ?array {
        $number = static function ($name) use ($query) {
            $value = $query[$name] ?? null;
            $value = is_scalar($value) ? (int) $value : 0;
            if ($value <= 0) { return 0; }
            // Beyond thumbnails, a few pixels more or less do not matter, but fewer distinct sizes do
            return min(self::MAX_SIDE, $value <= 200 ? $value : (int) (ceil($value / 20) * 20));
        };
        $width = $number('width');
        $height = $number('height');
        if (! $width && ! $height) { $width = $height = $number('size'); }
        if (! $width && ! $height) { return null; }
        $crop = null;
        if (is_string($query['crop'] ?? null) && preg_match('/^(\d{1,3}):(\d{1,3})$/', $query['crop'], $match) && $match[1] > 0 && $match[2] > 0) { $crop = array((int) $match[1], (int) $match[2]); }
        return array('width' => $width, 'height' => $height, 'crop' => $crop, 'plain' => ($query['format'] ?? '') === 'original');
    }

    /** Works out which part of the picture to use and how large the copy becomes. A copy is never larger than the original. */
    private static function fit(int $width, int $height, array $request): array {
        $x = $y = 0;
        $partWidth = $width;
        $partHeight = $height;
        if ($request['crop']) {
            $ratio = $request['crop'][0] / $request['crop'][1];
            if ($width / $height > $ratio) { $partWidth = max(1, (int) round($height * $ratio)); $x = intdiv($width - $partWidth, 2); }
            else { $partHeight = max(1, (int) round($width / $ratio)); $y = (int) (($height - $partHeight) / 3); } // people's faces are usually in the upper part
        }
        $scale = 1.0;
        if ($request['width']) { $scale = min($scale, $request['width'] / $partWidth); }
        if ($request['height']) { $scale = min($scale, $request['height'] / $partHeight); }
        return array($x, $y, $partWidth, $partHeight, max(1, (int) round($partWidth * $scale)), max(1, (int) round($partHeight * $scale)));
    }

    public static function available(): bool {
        return function_exists('imagecreatetruecolor');
    }

    public static function canWrite(string $format): bool {
        static $known = array();
        if (! isset($known[$format])) {
            $known[$format] = function_exists('image' . ($format === 'jpg' ? 'jpeg' : $format)) && (gd_info()[array('webp' => 'WebP Support', 'avif' => 'AVIF Support', 'png' => 'PNG Support', 'jpg' => 'JPEG Support', 'gif' => 'GIF Create Support')[$format]] ?? false);
        }
        return $known[$format];
    }

    /** Decodes a picture, unless that would need more memory than PHP may use. */
    private static function read(string $path, string $type, int $width, int $height) {
        $reader = array('image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/gif' => 'imagecreatefromgif', 'image/webp' => 'imagecreatefromwebp', 'image/avif' => 'imagecreatefromavif')[$type] ?? '';
        if (! function_exists($reader) || ! self::reserveMemory((int) ($width * $height * 5.2) + 8000000)) { return null; }
        $image = @$reader($path);
        if (! $image) { return null; }
        if (! imageistruecolor($image)) { imagepalettetotruecolor($image); }
        return $image;
    }

    private static function reserveMemory(int $needed): bool {
        $limit = self::bytes((string) ini_get('memory_limit'));
        if ($limit <= 0) { return true; }
        $free = $limit - memory_get_usage(true);
        if ($free >= $needed) { return true; }
        @ini_set('memory_limit', (string) min(1073741824, $limit + $needed));
        return self::bytes((string) ini_get('memory_limit')) - memory_get_usage(true) >= $needed;
    }

    /** Converts "128M" into a number. */
    public static function bytes(string $text): int {
        $number = (float) $text;
        switch (strtolower(substr(trim($text), -1))) {
            case 'g': $number *= 1024; // fall through
            case 'm': $number *= 1024; // fall through
            case 'k': $number *= 1024;
        }
        return (int) $number;
    }

    private static function resample($image, int $x, int $y, int $partWidth, int $partHeight, int $newWidth, int $newHeight, bool $transparent) {
        $copy = imagecreatetruecolor($newWidth, $newHeight);
        if ($transparent) {
            imagealphablending($copy, false);
            imagesavealpha($copy, true);
            imagefill($copy, 0, 0, imagecolorallocatealpha($copy, 255, 255, 255, 127));
        } else {
            imagefill($copy, 0, 0, imagecolorallocate($copy, 255, 255, 255));
        }
        imagecopyresampled($copy, $image, 0, 0, $x, $y, $newWidth, $newHeight, $partWidth, $partHeight);
        return $copy;
    }

    /** Writes under a temporary name first, so that no visitor ever gets half a picture. */
    private static function write($image, string $path, string $type, int $quality): bool {
        $temporary = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        switch ($type) {
            case 'image/jpeg': imageinterlace($image, true); $written = @imagejpeg($image, $temporary, $quality); break;
            case 'image/png':  imagesavealpha($image, true); $written = @imagepng($image, $temporary, 7); break;
            case 'image/gif':  $written = @imagegif($image, $temporary); break;
            case 'image/webp': imagesavealpha($image, true); $written = @imagewebp($image, $temporary, $quality); break;
            default: return false;
        }
        if (! $written || ! @filesize($temporary) || ! @rename($temporary, $path)) {
            @unlink($temporary);
            return false;
        }
        @chmod($path, 0644);
        return true;
    }

    private static function turn($image, int $orientation) {
        if (in_array($orientation, array(2, 4, 5, 7), true)) { imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL); }
        $degrees = array(3 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90)[$orientation] ?? 0;
        return $degrees ? imagerotate($image, $degrees, 0) : $image;
    }

    /** Whether a JPEG file contains notes by the camera. */
    private static function hasNotes(string $path): bool {
        return strpos((string) file_get_contents($path, false, null, 0, 131072), "Exif\0\0") !== false;
    }

    /** Reads how the camera was held, without needing PHP's exif extension. 1 = upright. */
    public static function orientation(string $path): int {
        $data = (string) file_get_contents($path, false, null, 0, 131072);
        $start = strpos($data, "Exif\0\0");
        if ($start === false) { return 1; }
        $tiff = substr($data, $start + 6);
        if (strlen($tiff) < 14) { return 1; }
        $little = substr($tiff, 0, 2) === 'II';
        $short = static fn ($at) => strlen($tiff) >= $at + 2 ? unpack($little ? 'v' : 'n', substr($tiff, $at, 2))[1] : 0;
        $long = static fn ($at) => strlen($tiff) >= $at + 4 ? unpack($little ? 'V' : 'N', substr($tiff, $at, 4))[1] : 0;
        $directory = $long(4);
        $entries = min(200, $short($directory));
        for ($i = 0; $i < $entries; $i++) {
            $entry = $directory + 2 + $i * 12;
            if ($short($entry) === 0x0112) {
                $value = $short($entry + 8);
                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }
        return 1;
    }

    /** Removes the camera's notes from a JPEG file without decoding the picture. */
    private static function stripNotes(string $path): void {
        $data = file_get_contents($path);
        if (strncmp($data, "\xff\xd8", 2) !== 0) { return; }
        $result = "\xff\xd8";
        $at = 2;
        while ($at + 4 <= strlen($data) && $data[$at] === "\xff") {
            $marker = ord($data[$at + 1]);
            if ($marker === 0xda) { break; } // the picture itself starts here
            $length = unpack('n', substr($data, $at + 2, 2))[1] + 2;
            if ($marker !== 0xe1 && $marker !== 0xed) { $result .= substr($data, $at, $length); }
            $at += $length;
        }
        file_put_contents($path, $result . substr($data, $at));
    }
}
