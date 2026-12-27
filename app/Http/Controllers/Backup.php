<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Backup
{
    public function files()
    {
        return collect(Storage::disk('local')->files('backups'))->map(fn ($p) => basename($p))->filter(fn ($p) => preg_match('/^[0-9]{14}-[a-f0-9]{12}$/D', $p))->sortDesc();
    }

    public function index()
    {
        return view('backup', ['files' => $this->files()]);
    }

    public function download($id)
    {
        abort_unless($this->files()->containsStrict($id), 404);

        return Storage::disk('local')->download("backups/$id");
    }

    private function validateSnapshot(array $data): void
    {
        if (array_keys($data) !== array_keys(Entry::FIELDS)) {
            throw new \UnexpectedValueException;
        }
        foreach ($data as $table => $rows) {
            if (! is_array($rows) || ! array_is_list($rows) || (in_array($table, Entry::SINGLE, true) && count($rows) !== 1)) {
                throw new \UnexpectedValueException;
            }
            $columns = Schema::getColumnListing($table);
            $fields = Entry::fields($table);
            foreach ($rows as $row) {
                if (! is_array($row) || array_diff($columns, array_keys($row)) || array_diff(array_keys($row), $columns)
                    || ! is_int($row['id']) || $row['id'] < 1) {
                    throw new \UnexpectedValueException;
                }
                foreach ($row as $value) {
                    if (! is_null($value) && ! is_scalar($value)) {
                        throw new \UnexpectedValueException;
                    }
                }
                foreach ($fields as $key => [$type,$required]) {
                    if ($required && $row[$key] === null) {
                        throw new \UnexpectedValueException;
                    }
                    if ($type === 'money' && $row[$key] !== null && ! preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D', (string) $row[$key])) {
                        throw new \UnexpectedValueException;
                    }
                }
            }
        }
    }

    public function save($id)
    {
        $tables = array_keys(Entry::FIELDS);
        $disk = Storage::disk('local');
        if ($id === 'create') {
            $data = DB::transaction(fn () => collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->get()])->all());
            $id = date('YmdHis').'-'.bin2hex(random_bytes(6));
            abort_unless($disk->put("backups/$id", encrypt(json_encode($data, JSON_THROW_ON_ERROR))), 500);
            Entry::audit("Created backup $id");
        } else {
            request()->validate(['confirm' => 'required|in:RESTORE', 'current_password' => 'required|current_password']);
            abort_unless($this->files()->containsStrict($id), 404);
            try {
                $data = json_decode(decrypt($disk->get("backups/$id")), true, 512, JSON_THROW_ON_ERROR);
                $this->validateSnapshot($data);
                DB::transaction(function () use ($tables, $data, $id) {
                    foreach (array_reverse($tables) as $t) {
                        DB::table($t)->delete();
                    }
                    foreach ($tables as $t) {
                        foreach (array_chunk($data[$t], 100) as $chunk) {
                            DB::table($t)->insert($chunk);
                        }
                    }
                    Entry::audit("Restored $id");
                });
            } catch (\Throwable) {
                return back()->withErrors('Invalid or incompatible backup. Restore cancelled.');
            }
        }

        return back()->with('notice', 'Backup operation complete');
    }
}
