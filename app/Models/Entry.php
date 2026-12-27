<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

class Entry extends Model
{
    protected $guarded = [];

    const SINGLE = ['profile', 'website', 'seo', 'system', 'theme'];

    use SchemaV1;

    public static function rows($table)
    {
        abort_unless(isset(self::FIELDS[$table]), 404);

        return (new self)->setTable($table)->newQuery();
    }

    public static function audit($name, $details = null)
    {
        self::rows('activity')->create(['name' => $name, 'details' => $details]);
    }

    public function batches()
    {
        return $this->hasMany(Batch::class, 'medicine_id');
    }

    public function stock()
    {
        return (int) $this->batches()->where('expires', '>', today()->toDateString())->sum('available');
    }

    public static function options($type)
    {
        return match ($type) {
            'rx' => ['Prescription required', 'Non-prescription', 'Consult pharmacist'],
            'review' => ['Unverified', 'Under review', 'Reviewed by owner'],
            'design' => array_keys(config('themes')),
            default => []
        };
    }

    public static function validateData($table, $data, $creating = true)
    {
        $rules = [];
        foreach (self::fields($table) as $key => [$type,$required]) {
            $rules[$key] = [($required && ($creating || ! in_array($type, ['image', 'file']))) ? 'required' : 'nullable', ...explode('|', match ($type) {
                'money' => 'bail|numeric|decimal:0,2|min:0|max:999999.99',
                'int' => 'integer|min:0|max:100000000',
                'categories','medicines','batches' => "integer|exists:$type,id",
                'date' => 'date_format:Y-m-d|after_or_equal:1000-01-01','bool' => 'boolean','url' => 'url:http,https|max:255',
                'image' => 'image|mimes:png,jpg,jpeg,webp|extensions:png,jpg,jpeg,webp|max:2048|dimensions:max_width=4000,max_height=4000',
                'file' => 'file|mimes:pdf|extensions:pdf|max:4096','text' => 'string|max:12000',
                'rx','review','design' => 'string|in:'.implode(',', self::options($type)),
                default => match ($key) {
                    'email' => 'email|max:255','timezone' => 'timezone','pin' => 'digits:6','phone' => 'string|min:7|max:20|regex:/^[0-9 +()-]+$/','slug' => 'alpha_dash:ascii|max:80',default => 'string|max:255'
                }
            })];
            if ($type === 'bool') {
                $data[$key] ??= 0;
            }
        }
        if ($table === 'batches') {
            $rules['expires'][] = 'after:manufactured';
            $rules['manufactured'][] = 'before_or_equal:today';
            $rules['purchased'][] = 'min:1';
        }
        if ($table === 'licences' && ! empty($data['issued'])) {
            $rules['expires'][] = 'after:issued';
        }
        $valid = validator($data, $rules, [
            'decimal' => 'The :attribute must be a plain amount with at most two decimal places.',
            'mrp.max' => 'MRP cannot exceed 999999.99.',
            'cost.max' => 'Purchase cost cannot exceed 999999.99.',
        ])->validate();
        foreach ($valid as $key => $value) {
            if ($value instanceof UploadedFile) {
                $valid[$key] = $value->store('uploads', 'local') ?: throw new \RuntimeException('Upload storage failed');
            }
        }

        return $valid;
    }
}
