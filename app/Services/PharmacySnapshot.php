<?php

namespace App\Services;

use App\Models\Entry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use UnexpectedValueException;

final class PharmacySnapshot
{
    private const EXTRA = ['publications', 'compliance_settings', 'inspections', 'compliance_events'];

    private function requireValid(bool $ok): void
    {
        if (! $ok) {
            throw new UnexpectedValueException;
        }
    }

    public function capture(): string
    {
        return DB::transaction(function () {
            Compliance::settings(true);
            $data = [];
            foreach ([...array_keys(Entry::FIELDS), ...self::EXTRA] as $table) {
                $data[$table] = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
            }
            $this->validate($data, false);
            $data['_files'] = (new SnapshotFiles)->capture($data);
            $data['_manifest'] = ['version' => 2, 'counts' => array_map('count', $data)];

            return encrypt(json_encode($data, JSON_THROW_ON_ERROR));
        });
    }

    private function validate(array $data, bool $legacy): void
    {
        $tables = array_keys(Entry::FIELDS);
        $this->requireValid(array_keys($data) === ($legacy ? $tables : [...$tables, ...self::EXTRA]));
        $seen = [];
        foreach ($data as $table => $rows) {
            $this->requireValid(is_array($rows) && array_is_list($rows));
            if (in_array($table, [...Entry::SINGLE, 'compliance_settings'], true)) {
                $this->requireValid(count($rows) === 1);
            }
            $columns = Schema::getColumnListing($table);
            $fields = isset(Entry::FIELDS[$table]) ? Entry::fields($table) : [];
            if ($table === 'medicines') {
                $fields += ['ptr' => ['money', false], 'ptc' => ['money', false]];
            }
            foreach ($rows as $row) {
                $this->requireValid(is_array($row) && ! array_diff($columns, array_keys($row)) && ! array_diff(array_keys($row), $columns));
                $this->requireValid(is_int($row['id']) && $row['id'] > 0 && ! isset($seen[$table][$row['id']]));
                $seen[$table][$row['id']] = true;
                foreach ($row as $value) {
                    $this->requireValid($value === null || is_scalar($value));
                }
                foreach ($fields as $key => [$type,$required]) {
                    $this->requireValid(! $required || $row[$key] !== null);
                    if ($type === 'money' && $row[$key] !== null) {
                        $this->requireValid((bool) preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D', (string) $row[$key]));
                    }
                    if (isset(Entry::FIELDS[$type])) {
                        $this->requireValid(isset($seen[$type][$row[$key]]));
                    }
                }
            }
        }
        if (! $legacy) {
            $this->validateCompliance($data);
        }
    }

    private function validateCompliance(array $data): void
    {
        $settings = (object) $data['compliance_settings'][0];
        $this->requireValid($settings->id === 1 && is_int($settings->generation) && $settings->generation > 0
            && in_array($settings->pharmacy_type, [null, 'retail', 'hospital'], true)
            && ($settings->reminder_days === null || ($settings->reminder_days >= 1 && $settings->reminder_days <= 365)));
        foreach (Compliance::FLAGS as $flag) {
            $this->requireValid(in_array($settings->$flag, [0, 1], true));
        }
        $this->requireValid($settings->pharmacy_type === 'hospital' || (! $settings->show_ptr && ! $settings->show_ptc));
        $this->requireValid(! $settings->price_public || count(Compliance::columns($settings)) > 0);
        $actors = DB::table('users')->pluck('id')->flip();
        $editions = [];
        foreach ($data['publications'] as $row) {
            $p = (object) $row;
            $this->requireValid(isset(Compliance::PATHS[$p->kind]) && $p->generation > 0 && $p->generation <= $settings->generation
                && isset($actors[$p->created_by]) && (($p->published_at === null) === ($p->published_by === null))
                && ($p->published_by === null || isset($actors[$p->published_by])));
            if ($p->previous_id !== null) {
                $prev = $editions[$p->previous_id] ?? null;
                $this->requireValid($prev && $prev->published_at && $prev->kind === $p->kind && $prev->generation === $p->generation);
            }
            $items = json_decode($p->payload, true, 512, JSON_THROW_ON_ERROR);
            $this->requireValid(is_array($items) && array_is_list($items) && count($items) > 0);
            foreach ($items as $item) {
                $this->requireValid(is_int($item['id']) && $item['id'] > 0 && is_string($item['name']));
                if ($p->kind === 'stock') {
                    $this->requireValid(in_array($item['status'], array_slice(Compliance::STATUSES, 0, 3), true));
                } else {
                    $prices = array_intersect_key($item, array_flip(['ptr', 'ptc', 'mrp']));
                    $this->requireValid(count($prices) > 0);
                    foreach ($prices as $price) {
                        $this->requireValid((bool) preg_match('/^\d{1,6}\.\d{2}$/D', $price));
                    }
                }
            }
            $editions[$p->id] = $p;
        }
        foreach (Compliance::PATHS as $kind => $_) {
            $id = $settings->{$kind.'_id'};
            if ($id !== null) {
                $p = $editions[$id] ?? null;
                $this->requireValid($p && $p->kind === $kind && $p->published_at && $p->generation === $settings->generation);
            }
        }
        foreach (['inspections', 'compliance_events'] as $table) {
            foreach ($data[$table] as $row) {
                $this->requireValid(isset($actors[$row['user_id']]));
                if ($table === 'compliance_events') {
                    $details = json_decode($row['details'], true, 512, JSON_THROW_ON_ERROR);
                    $this->requireValid(is_array($details) && array_key_exists('before', $details) && array_key_exists('after', $details));
                } else {
                    $this->requireValid(in_array($row['kind'], Compliance::DOCUMENT_TYPES, true) && in_array($row['status'], Compliance::FOLLOW_UP, true));
                }
            }
        }
    }

    public function restore(string $encrypted, string $id, bool $allowPublic): bool
    {
        $data = json_decode(decrypt($encrypted), true, 512, JSON_THROW_ON_ERROR);
        $legacy = array_keys($data) === array_keys(Entry::FIELDS);
        $files = new SnapshotFiles;
        $uploads = [];
        if ($legacy) {
            foreach (['medicines' => ['ptr' => null, 'ptc' => null], 'licences' => ['holder' => null, 'show_holder' => 0]] as $table => $defaults) {
                foreach ($data[$table] as $index => $row) {
                    $data[$table][$index] = $row + $defaults;
                }
            }
        } else {
            $manifest = $data['_manifest'] ?? null;
            unset($data['_manifest']);
            $this->requireValid($manifest === ['version' => 2, 'counts' => array_map('count', $data)]);
            $uploads = $data['_files'];
            unset($data['_files']);
        }
        $this->validate($data, $legacy);
        if ($legacy) {
            // These backups contain only paths. Require the matching local uploads.
            $files->capture($data);
        } else {
            $files->verify($data, $uploads);
        }

        try {
            DB::transaction(function () use ($id, $data, $legacy, $allowPublic, $files, $uploads) {
                $settings = $legacy ? Compliance::settings(true) : DB::table('compliance_settings')->where('id', 1)->lockForUpdate()->first();
                if ($legacy) {
                    DB::table('compliance_settings')->where('id', 1)->update(['generation' => $settings->generation + 1, 'price_id' => null, 'stock_id' => null, 'price_public' => false, 'stock_public' => false, 'stock_history' => false, 'show_type' => false]);
                    Compliance::audit('Restore suspended publications', "backup $id", $settings->generation, $settings->generation + 1);
                } else {
                    // Audit records are append-only. Fill gaps without erasing later events.
                    $events = DB::table('compliance_events')->lockForUpdate()->get()->keyBy('id');
                    foreach ($data['compliance_events'] as $key => $event) {
                        if (isset($events[$event['id']])) {
                            $this->requireValid((array) $events[$event['id']] === $event);
                            unset($data['compliance_events'][$key]);
                        }
                    }
                    if (! $allowPublic) {
                        $data['compliance_settings'][0]['stock_public'] = $data['compliance_settings'][0]['price_public'] = 0;
                    }
                    $files->stage($data, $uploads);
                    // Remove self references inside the transaction before deleting editions.
                    DB::table('publications')->update(['previous_id' => null]);
                }
                foreach (array_reverse(array_keys($data)) as $table) {
                    if ($table !== 'compliance_events') {
                        DB::table($table)->delete();
                    }
                }
                foreach ($data as $table => $rows) {
                    foreach (array_chunk($rows, 100) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
                if (! $legacy) {
                    Compliance::audit('Snapshot restored', "backup $id", (array) $settings, (array) Compliance::settings());
                }
                Entry::audit("Restored $id");
            });
        } catch (\Throwable $e) {
            $files->rollback();
            throw $e;
        }

        return $legacy;
    }
}
