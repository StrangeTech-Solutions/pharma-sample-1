<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Services\PharmacySnapshot;
use Illuminate\Support\Facades\Storage;

class Backup
{
    public function files()
    {
        $disk = Storage::disk('local');
        abort_if(is_link($disk->path('backups')), 500);

        return collect($disk->files('backups'))->reject(fn ($path) => is_link($disk->path($path)))->map(fn ($p) => basename($p))->filter(fn ($p) => preg_match('/^[0-9]{14}-[a-f0-9]{12}$/D', $p))->sortDesc();
    }

    public function index()
    {
        return view('backup', ['files' => $this->files()]);
    }

    public function download($id)
    {
        abort_unless($this->files()->containsStrict($id), 404);

        return Storage::disk('local')->download("backups/$id", $id, ['Cache-Control' => 'private, no-store', 'Content-Type' => 'application/octet-stream']);
    }

    public function save(PharmacySnapshot $snapshot, $id)
    {
        $disk = Storage::disk('local');
        abort_if(is_link($disk->path('backups')), 500);
        if ($id === 'create') {
            $id = date('YmdHis').'-'.bin2hex(random_bytes(6));
            $tmp = "backups/.$id.part";
            try {
                $bytes = $snapshot->capture();
                if (! $disk->put($tmp, $bytes, 'private') || hash_file('sha256', $disk->path($tmp)) !== hash('sha256', $bytes)
                    || $disk->exists("backups/$id") || ! $disk->move($tmp, "backups/$id")) {
                    throw new \RuntimeException;
                }
            } catch (\Throwable) {
                $disk->delete($tmp);

                return back()->withErrors('Backup failed. Check linked uploads, compliance records, storage space and permissions. No snapshot was saved.');
            }
            Entry::audit("Created backup $id");

            return back()->with('notice', 'Encrypted backup saved with compliance records and linked uploads.');
        }

        request()->validate(['confirm' => 'required|in:RESTORE', 'current_password' => 'required|current_password', 'restore_public' => 'sometimes|boolean']);
        abort_unless($this->files()->containsStrict($id), 404);
        try {
            $legacy = $snapshot->restore($disk->get("backups/$id"), $id, request()->boolean('restore_public'));
        } catch (\Throwable) {
            return back()->withErrors('Restore cancelled. Check backup integrity, matching users, audit history, legacy uploads and private storage permissions.');
        }

        return back()->with('notice', $legacy
            ? 'Legacy pharmacy records restored. Separate compliance data was not in this backup. Previous editions archived and public lists suspended.'
            : 'Pharmacy records, compliance history and uploads restored. Review all disclosure settings before reopening.');
    }
}
