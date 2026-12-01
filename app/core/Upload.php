<?php
declare(strict_types=1);

/**
 * FR-05, NFR-04. File uploads, which are the usual way a web application is
 * turned into a means of running somebody else's code on the server.
 *
 * Three rules are enforced. The type is decided by inspecting the contents
 * through the fileinfo extension, never by trusting the extension or the
 * type the browser declared, because both are supplied by the client. Files
 * are renamed to a generated value on storage, so a name ending in .php
 * cannot be requested. And they are written above the document root, so no
 * URL reaches them at all; they are served only through a PHP route that
 * repeats the entitlement check used for the ticket.
 */
final class Upload
{
    /** @var string[] absolute paths written during this request */
    private static array $written = [];

    /**
     * Normalise PHP's awkward multi-file array into one entry per file.
     *
     * @return array<int, array{name:string, tmp:string, size:int}>
     */
    public static function collect(string $field): array
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
            return [];
        }

        $out = [];
        foreach ($_FILES[$field]['name'] as $i => $name) {
            if (($_FILES[$field]['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($_FILES[$field]['error'][$i] !== UPLOAD_ERR_OK) {
                throw new RuntimeException(
                    'The file "' . $name . '" did not upload completely. Try again.'
                );
            }
            $out[] = [
                'name' => (string) $name,
                'tmp'  => (string) $_FILES[$field]['tmp_name'][$i],
                'size' => (int) $_FILES[$field]['size'][$i],
            ];
        }
        return $out;
    }

    /**
     * Validate one file and move it into storage. Returns the metadata the
     * attachments relation needs.
     *
     * @return array{stored:string, mime:string, size:int}
     */
    public static function store(array $file): array
    {
        $max = (int) Config::get('upload_max_bytes');
        if ($file['size'] > $max) {
            throw new RuntimeException(sprintf(
                'The file "%s" is %s. The limit is %s, so compress it or '
                . 'attach a clearer photograph instead.',
                $file['name'], self::human($file['size']), self::human($max)
            ));
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($file['tmp']);
        $allowed = Config::get('upload_allowed');

        if (!isset($allowed[$mime])) {
            throw new RuntimeException(sprintf(
                'The file "%s" is a %s file. Attach a PDF or an image '
                . '(JPG, PNG or WEBP) instead.',
                $file['name'], $mime
            ));
        }

        $stored = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $dest   = STORAGE_PATH . '/attachments/' . $stored;

        $moved = is_uploaded_file($file['tmp'])
            ? move_uploaded_file($file['tmp'], $dest)
            : rename($file['tmp'], $dest);     // the test harness path

        if (!$moved) {
            throw new RuntimeException('The attachment could not be saved.');
        }

        self::$written[] = $dest;
        return ['stored' => $stored, 'mime' => $mime, 'size' => $file['size']];
    }

    /**
     * Remove anything written during a request that then failed, so a rolled
     * back ticket does not leave an orphaned file behind (Section 4.3.9).
     */
    public static function discard(): void
    {
        foreach (self::$written as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        self::$written = [];
    }

    public static function human(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024) . ' KB';
        }
        return $bytes . ' bytes';
    }
}
