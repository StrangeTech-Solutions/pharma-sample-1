<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Entry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Inventory
{
    public static function receive($data)
    {
        return DB::transaction(function () use ($data) {
            $batch = Batch::create($data);
            self::adjust($batch->id, $batch->purchased, 'Initial purchase', true);

            return $batch;
        });
    }

    public static function adjust($id, $change, $reason, $initial = false)
    {
        return DB::transaction(function () use ($id, $change, $reason, $initial) {
            $batch = Batch::lockForUpdate()->findOrFail($id);
            $balance = $batch->available + $change;
            if (! $change || $balance < 0 || $balance > 100000000 || (! $initial && $change > 0 && $batch->expires <= today()->toDateString())) {
                throw ValidationException::withMessages(['change' => 'Check quantity, remaining stock and expiry.']);
            }
            $batch->update(['available' => $balance]);
            Entry::rows('transactions')->create(['batch_id' => $id, 'change' => $change, 'balance' => $balance, 'reason' => $reason]);
            Entry::rows('medicines')->whereKey($batch->medicine_id)->update(['updated_at' => now()]);
        });
    }
}
