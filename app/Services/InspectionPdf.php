<?php

namespace App\Services;

use Symfony\Component\Process\Process;

final class InspectionPdf
{
    private const BLOCKED = ['/JavaScript', '/JS', '/Launch', '/EmbeddedFile', '/EmbeddedFiles', '/OpenAction', '/RichMedia', '/AA', '/XFA', '/SubmitForm', '/Encrypt'];

    public static function accepts(string $bytes): bool
    {
        if (strlen($bytes) > 4 * 1024 * 1024 || ! preg_match('/\A%PDF-[12]\.\d/', $bytes)
            || ! preg_match('/%%EOF\s*\z/', $bytes) || ! function_exists('proc_open')) {
            return false;
        }

        // qpdf needs seekable input. tmpfile is private and removed on close.
        $file = tmpfile();
        if (! $file) {
            return false;
        }
        try {
            if (fwrite($file, $bytes) !== strlen($bytes) || ! fflush($file)) {
                return false;
            }
            $tree = self::parse(stream_get_meta_data($file)['uri']);

            return ($tree['encrypt']['encrypted'] ?? true) === false && ! empty($tree['pages'])
                && ! empty($tree['qpdf'][1]['trailer']) && self::safeNames($tree['qpdf'][1]);
        } catch (\Throwable) {
            return false;
        } finally {
            fclose($file);
        }
    }

    private static function parse(string $path): array
    {
        // Linux hosting: cap the entire child address space, including object-stream inflation.
        $prefix = PHP_OS_FAMILY === 'Linux' ? ['/bin/sh', '-c', 'ulimit -v 65536 && exec "$@"', 'pdf-reader'] : [];
        $process = new Process([...$prefix, 'qpdf', '--global', '--parser-max-nesting=48',
            '--parser-max-container-size=10000', '--max-stream-filters=4', '--',
            '--suppress-recovery', '--decode-level=none', '--json=2', '--json-stream-data=none',
            '--json-key=encrypt', '--json-key=pages', '--json-key=qpdf', $path], timeout: 5);
        $json = '';
        try {
            $process->start();
            foreach ($process as $type => $chunk) {
                if ($type !== Process::OUT || strlen($json) + strlen($chunk) > 1048576) {
                    return [];
                }
                $json .= $chunk;
            }
            // Bound PHP array allocation even for very dense JSON.
            if (! $process->isSuccessful() || substr_count($json, ',') + substr_count($json, ':') > 30000) {
                return [];
            }

            return json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } finally {
            $process->stop(0);
        }
    }

    // JSON v2 emits canonical PDF names (including decoded #xx escapes) as /Name.
    // String literals carry u: or b: prefixes. Streams contribute dictionaries only.
    private static function safeNames(array $node): bool
    {
        foreach ($node as $key => $value) {
            if (in_array($key, self::BLOCKED, true) || in_array($value, self::BLOCKED, true)
                || (is_array($value) && ! self::safeNames($value))) {
                return false;
            }
        }

        return true;
    }
}
