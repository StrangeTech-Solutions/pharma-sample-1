<?php

namespace App\Services;

use App\Models\Entry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Compliance
{
    const DOCUMENT_TYPES = ['Report', 'Notice', 'Correspondence'];

    const FOLLOW_UP = ['Pending', 'In progress', 'Closed'];

    const FLAGS = ['show_type', 'stock_public', 'stock_history', 'quantities', 'price_public', 'show_mrp', 'show_ptr', 'show_ptc'];

    const STATUSES = ['In Stock', 'Out of Stock', 'Not Listed', 'Not Available for Public Disclosure'];

    const PATHS = ['stock' => 'weekly-stock', 'price' => 'price-list'];

    public static function validateInspectionPdf(string $bytes): void
    {
        // Check the final revision's byte offset without interpreting any stream content.
        $start = strrpos($bytes, 'startxref');
        if (strlen($bytes) > 4 * 1024 * 1024 || ! preg_match('/\A%PDF-[12]\.\d[ \t]*[\r\n]/', $bytes)
            || $start === false || ! preg_match('/\Gstartxref\s+(\d+)\s+%%EOF\s*\z/', $bytes, $match, 0, $start)
            || ($offset = (int) $match[1]) >= $start
            || ! preg_match('/\G(?<=\s)(?:xref\s+\d+\s+\d+\s+\d{10}\s+\d{5}\s+[fn]\b|[1-9]\d*\s+\d+\s+obj\b\s*<<)/', $bytes, offset: $offset)) {
            throw ValidationException::withMessages(['document' => 'Choose a PDF with a valid header, cross-reference offset and end marker (maximum 4 MiB).']);
        }
    }

    public static function settings(bool $lock = false): object
    {
        $query = DB::table('compliance_settings')->where('id', 1);

        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    public static function audit(string $event, string $record, $before = null, $after = null): void
    {
        DB::table('compliance_events')->insert(['event' => $event, 'record' => $record, 'user_id' => auth()->id(),
            'details' => json_encode(compact('before', 'after'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'created_at' => now('UTC')]);
    }

    public static function changed(Entry $entry, array $before, bool $deleted = false): void
    {
        $table = $entry->getTable();
        if (! in_array($table, ['profile', 'pharmacists', 'licences', 'medicines', 'website', 'system', 'batches'], true)) {
            return;
        }
        $after = $deleted ? [] : $entry->getAttributes();
        $keys = array_unique([...array_keys($before), ...array_keys($after)]);
        $keys = array_diff($keys, ['updated_at', 'created_at', 'document', 'cost']);
        if ($table === 'batches') {
            $keys = array_intersect($keys, ['number', 'mrp', 'medicine_id']);
        }
        $keys = array_filter($keys, fn ($k) => ($before[$k] ?? null) !== ($after[$k] ?? null));
        if (! $keys) {
            return;
        }
        self::audit($deleted ? 'Removed' : ($before ? 'Updated' : 'Created'), "$table #$entry->id", array_intersect_key($before, array_flip($keys)), array_intersect_key($after, array_flip($keys)));
    }

    public static function columns(object $settings): array
    {
        $fields = $settings->pharmacy_type === 'hospital' ? ['mrp', 'ptr', 'ptc'] : ['mrp'];

        return array_values(array_filter($fields, fn ($key) => $settings->{'show_'.$key}));
    }

    public static function catalogue()
    {
        return Entry::rows('medicines')->where('visible', true)->where('active', true)
            ->withSum(['batches' => fn ($q) => $q->where('expires', '>', today()->toDateString())], 'available')
            ->orderBy('name')->orderBy('id');
    }

    public static function check(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['publication' => $message]);
        }
    }

    // JSON versions are immutable after capture. Persist only allowlisted fields.
    public static function draft(string $kind, array $selection): int
    {
        return DB::transaction(function () use ($kind, $selection) {
            $settings = self::settings(true);
            $columns = self::columns($settings);
            self::check($kind === 'stock' || count($columns) > 0, 'Choose price columns in Compliance settings first.');
            $categories = Entry::rows('categories')->pluck('name', 'id');
            $withheld = [];
            $rows = [];
            foreach (self::catalogue()->get() as $m) {
                if (! isset($selection[$m->id])) {
                    continue;
                }
                $item = ['id' => $m->id, 'name' => $m->name];
                if ($kind === 'stock') {
                    $status = $selection[$m->id];
                    $units = (int) $m->batches_sum_available;
                    if ($status === 'auto') {
                        $status = self::STATUSES[$units ? 0 : 1];
                    }
                    self::check(in_array($status, self::STATUSES, true), 'Unknown stock status.');
                    if ($status === self::STATUSES[3]) {
                        $withheld[] = $m->id;

                        continue;
                    }
                    $item['status'] = $status;
                    if ($settings->quantities && $status !== self::STATUSES[2]) {
                        self::check(($status === self::STATUSES[0]) === ($units > 0), 'Resolve the stock balance before publishing quantities.');
                        $item['quantity'] = $units;
                    }
                } else {
                    $item += ['category' => $categories[$m->category_id]] + $m->only(['brand', 'generic', 'manufacturer']);
                    foreach ($columns as $column) {
                        self::check($m->$column !== null, 'Enter '.strtoupper($column)." for $m->name or exclude it.");
                        $item[$column] = number_format($m->$column, 2, '.', '');
                    }
                }
                $rows[] = $item;
            }
            self::check(count($rows) > 0, 'Select at least one visible medicine for publication.');
            $id = DB::table('publications')->insertGetId(['kind' => $kind, 'generation' => $settings->generation,
                'previous_id' => $settings->{$kind.'_id'}, 'created_by' => auth()->id(), 'created_at' => now('UTC'),
                'payload' => json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
            self::audit('Draft created', "$kind #$id", null, ['items' => count($rows), 'withheld_ids' => $withheld]);

            return $id;
        });
    }

    public static function publish(string $kind, int $id): void
    {
        DB::transaction(function () use ($kind, $id) {
            $settings = self::settings(true);
            $pointer = $kind.'_id';
            $draft = DB::table('publications')->where(['id' => $id, 'kind' => $kind, 'generation' => $settings->generation])->whereNull('published_at')->lockForUpdate()->firstOrFail();
            self::check($settings->{$kind.'_public'}, 'Enable the public page in Compliance settings before publishing.');
            self::check($draft->previous_id === $settings->$pointer, 'A newer edition is already live. Create a new draft.');
            $rows = json_decode($draft->payload, true, 512, JSON_THROW_ON_ERROR);
            if ($kind === 'price') {
                $prices = array_intersect(['mrp', 'ptr', 'ptc'], array_keys($rows[0]));
                self::check(array_values($prices) === self::columns($settings), 'Price columns changed. Create a new draft.');
            }
            self::check(self::visible($draft, $settings)->values()->all() === $rows, 'Visibility or approved fields changed. Create a new draft.');
            $now = now('UTC');
            DB::table('publications')->where('id', $id)->update(['published_at' => $now, 'published_by' => auth()->id()]);
            DB::table('compliance_settings')->where('id', 1)->update([$pointer => $id]);
            self::audit('Published', "$kind #$id", $draft->previous_id, $id);
        });
    }

    public static function visible(object $edition, object $settings)
    {
        $ids = Entry::rows('medicines')->where('active', true)->where('visible', true)->pluck('id')->flip();
        $fields = $edition->kind === 'stock' ? ['id', 'name', 'status', ...($settings->quantities ? ['quantity'] : [])] :
            ['id', 'name', 'category', 'brand', 'generic', 'manufacturer', ...self::columns($settings)];

        return collect(json_decode($edition->payload, true, 512, JSON_THROW_ON_ERROR))
            ->filter(fn ($r) => isset($ids[$r['id']]))
            ->map(fn ($r) => array_intersect_key($r, array_flip($fields)))->values();
    }

    public static function time(?string $utc): string
    {
        return $utc ? Carbon::parse($utc, 'UTC')->setTimezone(view()->shared('settings')->timezone)->format('j M Y, H:i:s T') : 'Never';
    }
}
