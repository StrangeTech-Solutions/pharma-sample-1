<?php

namespace App\Services;

use App\Models\Entry;
use Illuminate\Support\Facades\Storage;
use UnexpectedValueException;

final class SnapshotFiles
{
    private array $created = [];

    // Both the manifest and the destination are derived from known columns.
    private function references(array $data): iterable
    {
        foreach (Entry::FIELDS as $table => $_) {
            foreach (Entry::fields($table) as $field => [$type]) {
                if (! in_array($type, ['file', 'image'], true)) {
                    continue;
                }
                foreach ($data[$table] as $row) {
                    if ($row[$field] !== null) {
                        yield [$row[$field], $type];
                    }
                }
            }
        }
        foreach ($data['inspections'] ?? [] as $row) {
            yield [$row['path'], 'inspection'];
        }
    }

    private function checkPath(string $path, string $type): void
    {
        $directory = $type === 'inspection' ? 'inspections' : 'uploads';
        $extension = $type === 'image' ? '(?:png|jpe?g|webp)' : 'pdf';
        $disk = Storage::disk('local');
        if (! preg_match("~\\A$directory/[A-Za-z0-9]{40}\\.$extension\\z~", $path)
            || is_link($disk->path($directory)) || is_link($disk->path($path))) {
            throw new UnexpectedValueException;
        }
    }

    private function validate(string $path, string $type, string $bytes): void
    {
        $max = $type === 'image' ? 2097152 : 4194304;
        if ($bytes === '' || strlen($bytes) > $max) {
            throw new UnexpectedValueException;
        }
        if ($type === 'image') {
            $info = @getimagesizefromstring($bytes);
            $ext = pathinfo($path, PATHINFO_EXTENSION);
            if (! $info || $info[0] > 4000 || $info[1] > 4000 || $info['mime'] !== 'image/'.($ext === 'jpg' ? 'jpeg' : $ext)) {
                throw new UnexpectedValueException;
            }
        } elseif ((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) !== 'application/pdf') {
            throw new UnexpectedValueException;
        } elseif ($type === 'inspection') {
            Compliance::validateInspectionPdf($bytes);
        }
    }

    public function capture(array $data): array
    {
        $files = [];
        $disk = Storage::disk('local');
        foreach ($this->references($data) as [$path, $type]) {
            $this->checkPath($path, $type);
            if (! isset($files[$path])) {
                $bytes = $disk->get($path);
                $this->validate($path, $type, $bytes);
                $files[$path] = ['sha256' => hash('sha256', $bytes), 'content' => base64_encode($bytes)];
            }
        }

        return $files;
    }

    public function verify(array $data, array $files): void
    {
        $seen = [];
        foreach ($this->references($data) as [$path, $type]) {
            $this->checkPath($path, $type);
            $file = $files[$path] ?? null;
            if (! is_array($file) || array_keys($file) !== ['sha256', 'content'] || ! is_string($file['content'])) {
                throw new UnexpectedValueException;
            }
            $bytes = base64_decode($file['content'], true);
            if ($bytes === false || ! hash_equals(hash('sha256', $bytes), $file['sha256'])) {
                throw new UnexpectedValueException;
            }
            $this->validate($path, $type, $bytes);
            $seen[$path] = true;
        }
        if (count($seen) !== count($files)) {
            throw new UnexpectedValueException;
        }
    }

    // Never overwrite a live upload. Only new files can need cleanup on rollback.
    public function stage(array &$data, array $files): void
    {
        $disk = Storage::disk('local');
        $renamed = [];
        foreach ($files as $path => $file) {
            $target = $path;
            if ($disk->exists($path)) {
                if (hash_file('sha256', $disk->path($path)) === $file['sha256']) {
                    continue;
                }
                $target = dirname($path).'/'.bin2hex(random_bytes(20)).'.'.pathinfo($path, PATHINFO_EXTENSION);
                $renamed[$path] = $target;
            }
            $disk->makeDirectory(dirname($target));
            $absolute = $disk->path($target);
            $handle = fopen($absolute, 'xb');
            if (! $handle) {
                throw new UnexpectedValueException;
            }
            $this->created[] = $target;
            try {
                $bytes = base64_decode($file['content'], true);
                if (! chmod($absolute, 0600) || fwrite($handle, $bytes) !== strlen($bytes) || ! fflush($handle)) {
                    throw new UnexpectedValueException;
                }
            } finally {
                fclose($handle);
            }
            if (hash_file('sha256', $absolute) !== $file['sha256']) {
                throw new UnexpectedValueException;
            }
        }
        if ($renamed) {
            foreach ([...array_keys(Entry::FIELDS), 'inspections'] as $table) {
                $fields = $table === 'inspections' ? ['path' => ['file']] : Entry::fields($table);
                foreach ($fields as $field => [$type]) {
                    if (in_array($type, ['file', 'image'], true)) {
                        foreach ($data[$table] as $index => $row) {
                            $data[$table][$index][$field] = $renamed[$row[$field]] ?? $row[$field];
                        }
                    }
                }
            }
        }
    }

    public function rollback(): void
    {
        foreach ($this->created as $path) {
            if (! Storage::disk('local')->delete($path)) {
                logger()->error('Unable to remove a staged private upload after failed restore.');
            }
        }
    }
}
