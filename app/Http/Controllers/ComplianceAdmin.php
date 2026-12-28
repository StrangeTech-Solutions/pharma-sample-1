<?php

namespace App\Http\Controllers;

use App\Models\Entry as E;
use App\Services\Compliance as C;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ComplianceAdmin
{
    const TYPES = C::DOCUMENT_TYPES;

    const FOLLOW = C::FOLLOW_UP;

    public function index(Request $request)
    {
        $section = $request->segment(2);
        $config = C::settings();
        $data = compact('section', 'config');
        $publications = DB::table('publications');
        if (in_array($section, ['compliance', 'disclosures'])) {
            $profile = E::rows('profile')->firstOrFail();
            $licences = E::rows('licences')->orderBy('expires')->get();
            $team = E::rows('pharmacists')->get();
            $data += compact('profile', 'licences', 'team');
        }
        if ($section === 'compliance') {
            $last = $publications->whereIn('id', [$config->stock_id, $config->price_id])->pluck('published_at', 'kind');
            $docs = DB::table('inspections')->count();
            $pending = DB::table('inspections')->where('status', '!=', 'Closed')->count();
            $due = $config->reminder_days && (! isset($last['stock']) || now('UTC')->subDays($config->reminder_days)->toDateTimeString() >= $last['stock']);
            $alerts = $licences->filter(fn ($l) => ! $l->expires || $l->expires <= today()->addDays(60)->toDateString());
            $fields = ['name', 'address', 'district', 'state', 'pin', 'phone', 'email'];
            $missing = array_filter($fields, fn ($key) => blank($profile->$key));
            $checks = [
                ['Pharmacy type', $config->pharmacy_type ? 'Complete' : 'Pending verification', 'compliance-settings'],
                ['Profile · '.(count($fields) - count($missing)).'/'.count($fields), $missing ? 'Incomplete' : 'Complete', 'profile'],
                ['Licence details', $licences->isNotEmpty() && $licences->every(fn ($l) => filled($l->holder) && filled($l->number) && $l->expires > today()->toDateString()) ? 'Complete' : 'Incomplete', 'disclosures'],
                ['Pharmacist records', $team->isNotEmpty() && $team->every(fn ($p) => $p->name && $p->registration && $p->photo && Storage::disk('local')->exists($p->photo) && (! $p->valid_until || $p->valid_until >= today()->toDateString())) ? 'Complete' : 'Incomplete', 'pharmacists'],
                ['Disclosure visibility', $profile->show_address && $licences->isNotEmpty() && $licences->every(fn ($l) => $l->visible && $l->holder && $l->show_holder) && $team->isNotEmpty() && $team->every(fn ($p) => $p->visible && $p->photo) ? 'Complete' : 'Incomplete', 'disclosures'],
                ['Hospital pricing applicability', match ($config->pharmacy_type) {
                    'retail' => 'Not applicable','hospital' => 'Unverified legal requirement',default => 'Pending verification'
                }, 'compliance-settings'],
                ['Weekly stock', $due ? 'Update due' : ($config->stock_public && $config->stock_id ? 'Complete' : 'Pending verification'), 'weekly-stock'],
                ['Price list', $config->price_public && $config->price_id ? 'Complete' : 'Pending verification', 'price-list'],
                ['Inspection documents · '.$docs.' filed', $pending ? "$pending open" : ($docs ? 'Complete' : 'Pending verification'), 'inspections'],
            ];
            $data += compact('checks', 'last', 'pending', 'due', 'alerts');
        }
        if ($section === 'pricing') {
            $request->validate(['q' => 'nullable|string|max:120']);
            $data['items'] = E::rows('medicines')->where('name', 'like', '%'.$request->input('q').'%')->orderBy('name')->paginate(25)->withQueryString();
        }
        if (in_array($section, C::PATHS, true)) {
            $kind = array_search($section, C::PATHS, true);
            $versions = $publications->where('kind', $kind)->latest('id');
            $request->validate(['edition' => 'nullable|integer|min:1']);
            $edition = $request->filled('edition') ? (clone $versions)->where('id', $request->integer('edition'))->firstOrFail() : null;
            $data += compact('kind', 'edition') + ['versions' => $versions->paginate(12), 'items' => $edition ? collect(json_decode($edition->payload, true)) : C::catalogue()->get()];
        }
        if ($section === 'compliance-history') {
            $request->validate(['q' => 'nullable|string|max:120']);
            $term = '%'.$request->input('q').'%';
            $data['events'] = DB::table('compliance_events')->where('event', 'like', $term)->orWhere('record', 'like', $term)->latest('id')->paginate(25)->withQueryString();
        }
        if ($section === 'inspections') {
            $data['documents'] = DB::table('inspections')->latest('inspected_on')->latest('id')->paginate(15);
        }

        return response()->view('compliance.index', $data)->header('Cache-Control', 'private, no-store');
    }

    public function settings(Request $r)
    {
        $values = $r->validate(['pharmacy_type' => 'required|in:retail,hospital', 'reminder_days' => 'nullable|integer|min:1|max:365'] + array_fill_keys(C::FLAGS, 'sometimes|boolean'));
        foreach (C::FLAGS as $key) {
            $values[$key] = $r->boolean($key);
        }
        if ($values['pharmacy_type'] !== 'hospital') {
            $values['show_ptr'] = $values['show_ptc'] = false;
        }
        C::check(! $values['price_public'] || C::columns((object) $values), 'Select at least one applicable price field.');
        DB::transaction(function () use ($values) {
            $s = C::settings(true);
            // Changing audience or fields requires a new price review.
            if ($s->pharmacy_type !== $values['pharmacy_type'] || C::columns($s) !== C::columns((object) $values)) {
                $values['price_id'] = null;
            }
            $values['updated_at'] = now('UTC')->toDateTimeString();
            DB::table('compliance_settings')->where('id', 1)->update($values);
            C::audit('Settings changed', 'settings #1', (array) $s, (array) C::settings());
        });

        return back()->with('notice', 'Settings saved. Review the dashboard for pending publications.');
    }

    public function holder(Request $r, int $id)
    {
        $values = $r->validate(['holder' => 'nullable|required_if:show_holder,1|string|max:255', 'show_holder' => 'sometimes|boolean']);
        $values['show_holder'] = $r->boolean('show_holder');
        C::check(! $values['show_holder'] || filled($values['holder'] ?? null), 'Enter the actual holder before displaying it.');
        $this->updateRow('licences', $id, $values);

        return back()->with('notice', 'Licence disclosure saved');
    }

    private function updateRow(string $table, int $id, array $values): void
    {
        DB::transaction(function () use ($table, $id, $values) {
            $entry = E::rows($table)->lockForUpdate()->findOrFail($id);
            $before = $entry->getAttributes();
            $entry->fill($values)->save();
            C::changed($entry, $before);
        });
    }

    public function price(Request $r, int $id)
    {
        $values = $r->validate(array_fill_keys(['ptr', 'ptc', 'mrp'], 'present|nullable|numeric|decimal:0,2|min:0|max:999999.99'));
        $this->updateRow('medicines', $id, $values);

        return back()->with('notice', 'Prices saved. Publish a new edition to update the price list.');
    }

    public function draft(Request $r, string $kind)
    {
        // Pack large selections into one field to avoid PHP max_input_vars truncation.
        if ($r->filled('picks')) {
            $r->validate(['picks' => 'required|string|json|max:2097152']);
            $r->merge(['selection' => json_decode($r->input('picks'), true)]);
        }
        $v = $r->validate(['selection' => 'required|array|min:1', 'selection.*' => ['required', Rule::in($kind === 'stock' ? ['auto', ...C::STATUSES] : ['1'])], 'complete' => 'required|in:1']);
        $id = C::draft($kind, $v['selection']);

        return redirect('/admin/'.C::PATHS[$kind].'?edition='.$id)->with('notice', 'Review this private draft before publishing.');
    }

    public function publish(string $kind, int $id)
    {
        C::publish($kind, $id);

        return redirect('/admin/'.C::PATHS[$kind])->with('notice', 'Publication is live');
    }

    public function upload(Request $r)
    {
        $values = $r->validate(['inspected_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'kind' => ['required', Rule::in(self::TYPES)], 'notes' => 'nullable|string|max:3000', 'status' => ['required', Rule::in(self::FOLLOW)],
            'document' => 'required|file|max:4096|extensions:pdf|mimetypes:application/pdf']);
        $file = $values['document'];
        unset($values['document']);
        $bytes = $file->get();
        C::validateInspectionPdf($bytes);
        abort_if(is_link(Storage::disk('local')->path('inspections')), 500);
        $path = $file->store('inspections', 'local');
        abort_unless($path, 500);
        try {
            DB::transaction(function () use ($values, $path) {
                $id = DB::table('inspections')->insertGetId($values + ['path' => $path, 'user_id' => auth()->id(), 'created_at' => now('UTC'), 'updated_at' => now('UTC')]);
                C::audit('Document uploaded', "inspection #$id", null, $values);
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('notice', 'Private inspection document saved');
    }

    public function follow(Request $r, int $id)
    {
        $values = $r->validate(['status' => ['required', Rule::in(self::FOLLOW)], 'notes' => 'present|nullable|string|max:3000']);
        DB::transaction(function () use ($values, $id) {
            $q = DB::table('inspections')->where('id', $id);
            $old = $q->lockForUpdate()->firstOrFail();
            $q->update($values + ['updated_at' => now('UTC')]);
            C::audit('Follow-up changed', "inspection #$id", array_intersect_key((array) $old, $values), $values);
        });

        return back()->with('notice', 'Follow-up saved');
    }

    public function download(int $id)
    {
        $path = DB::table('inspections')->where('id', $id)->firstOrFail()->path;
        $disk = Storage::disk('local');
        abort_unless(preg_match('~\Ainspections/[A-Za-z0-9]{40}\.pdf\z~', $path) && ! is_link($disk->path('inspections')) && ! is_link($disk->path($path)) && $disk->exists($path), 404);
        C::audit('Document downloaded', "inspection #$id");

        return $disk->download($path, "inspection-$id.pdf", ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
