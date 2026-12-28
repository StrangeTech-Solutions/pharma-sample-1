<?php

namespace App\Http\Controllers;

use App\Models\Entry as E;
use App\Services\Compliance as C;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Site
{
    public function medicines()
    {
        return E::rows('medicines')->where('visible', 1)->where('active', 1);
    }

    public function detail($id, $slug)
    {
        $medicine = $this->medicines()->findOrFail($id);
        if ($slug !== (Str::slug($medicine->name) ?: 'item')) {
            return redirect('/medicines/'.$id.'/'.(Str::slug($medicine->name) ?: 'item'), 301);
        }

        return $this->show('medicine', $medicine);
    }

    private function publication(string $kind, object $config): array
    {
        $stock = $kind === 'stock';
        $current = $config->{$kind.'_id'};
        abort_unless($config->{$kind.'_public'} && $current, 404);
        $editions = DB::table('publications')->where(['kind' => $kind, 'generation' => $config->generation])->whereNotNull('published_at');
        $id = $current;
        $history = collect();
        if ($stock && $config->stock_history) {
            $history = (clone $editions)->latest('id')->get(['id', 'published_at']);
            if (request()->has('edition')) {
                $id = request()->integer('edition');
            }
        } elseif (request()->has('edition')) {
            abort(404);
        }
        $edition = $editions->where('id', $id)->firstOrFail();
        $rows = C::visible($edition, $config);
        $columns = $stock ? [] : C::columns($config);
        $filters = request()->validate(['q' => 'nullable|string|max:120', 'group' => 'nullable|string|max:255']);
        $groups = $stock ? collect() : $rows->pluck('category')->unique()->sort();
        if (! $stock && filled($filters['group'] ?? null)) {
            $rows = $rows->whereStrict('category', $filters['group']);
        }
        if (filled($filters['q'] ?? null)) {
            $rows = $rows->filter(fn ($row) => Str::contains(implode(' ', array_intersect_key($row, array_flip(['name', 'brand', 'generic', 'manufacturer']))), $filters['q'], true));
        }
        $quantity = $stock && $config->quantities && $rows->contains(fn ($r) => isset($r['quantity']));
        $published = C::time($edition->published_at);
        $captured = C::time($edition->created_at);

        return compact('stock', 'id', 'current', 'history', 'published', 'captured', 'columns', 'rows', 'groups', 'filters', 'quantity');
    }

    public function pdf()
    {
        $data = $this->publication('price', C::settings());
        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false]);
        $pdf->loadHtml(view('compliance.pdf', $data + ['name' => E::rows('profile')->value('name')])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="price-list-'.$data['id'].'.pdf"', 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function show($page = 'home', $medicine = null)
    {
        abort_if(validator(request()->all(), [
            'q' => 'nullable|string|max:120',
            'category_id' => 'nullable|integer',
        ])->fails(), 422, 'Invalid medicine filters.');
        $pages = E::rows('pages')->get();
        $config = C::settings();
        $special = in_array($page, ['drug-licences', 'weekly-stock', 'price-list'], true);
        $kind = array_search($page, C::PATHS, true);
        // Preserve previously public CMS prose at a colliding address without exposing a draft.
        $article = $pages->firstWhere('slug', $page);
        $live = $kind && $config->{$kind.'_public'} && $config->{$kind.'_id'};
        $publication = $kind && ($live || ! $article) ? $this->publication($kind, $config) : null;
        abort_unless($special || $article || in_array($page, ['home', 'medicines', 'pharmacists', 'categories']) || $medicine, 404);
        $site = E::rows('website')->firstOrFail();
        $profile = E::rows('profile')->firstOrFail();
        $seo = E::rows('seo')->firstOrFail();
        $team = E::rows('pharmacists')->where('visible', 1)->get();
        $licences = E::rows('licences')->where('visible', 1)->get();
        $q = $this->medicines();
        if ($page === 'home') {
            $q->where('featured', 1);
        }
        if (request('category_id')) {
            $q->where('category_id', request()->integer('category_id'));
        }
        if (request()->filled('q')) {
            $q->where(function ($q) {
                foreach (['name', 'generic', 'brand', 'manufacturer', 'composition'] as $key) {
                    $q->orWhere($key, 'like', '%'.request()->string('q').'%');
                }
            });
        }
        $items = $q->orderBy('name')->paginate(12)->withQueryString();
        $categories = E::rows('categories')->whereIn('id', $this->medicines()->select('category_id'))
            ->when($page === 'categories', fn ($query) => $query->addSelect([
                'medicine_count' => $this->medicines()->selectRaw('COUNT(*)')->whereColumn('category_id', 'categories.id'),
            ])->orderBy('name'))->get();
        $theme = E::rows('theme')->value('name');
        if (config("themes.$theme.version") !== 1 || ! view()->exists("themes.$theme.site")) {
            $theme = 'classic';
        }
        $base = rtrim(view()->shared('settings')->public_url, '/');
        $title = ($medicine?->name ?? ucfirst($page)).' · '.$site->name;

        $pharmacyType = $config->show_type ? $config->pharmacy_type : null;
        $publicPrice = $config->price_public && $config->price_id;
        $publicStock = $config->stock_public && $config->stock_id;
        $lastDisclosure = collect([$profile->updated_at, $licences->max('updated_at'), $team->max('updated_at'), $config->updated_at])->filter()->map(fn ($v) => (string) $v)->max();

        return response()->view("themes.$theme.site", compact('publication', 'publicPrice', 'publicStock', 'pharmacyType', 'lastDisclosure', 'page', 'medicine', 'site', 'profile', 'seo', 'team', 'licences', 'items', 'categories', 'article', 'pages', 'base', 'title'))->header('Cache-Control', 'private, no-store');
    }

    public function asset($table, $id, $field)
    {
        $row = E::rows($table)->findOrFail($id);
        $type = E::fields($table)[$field][0] ?? null;
        abort_unless(in_array($type, ['image', 'file']) && $row->$field, 404);
        $public = $type === 'image' && match ($table) {
            'medicines' => $row->visible && $row->active,
            'pharmacists' => $row->visible,
            'website','profile','seo' => true,default => false
        };
        abort_unless($public || auth()->user()?->can('manage'), 404);
        $disk = Storage::disk('local');
        abort_unless(preg_match('~\Auploads/[A-Za-z0-9]{40}\.(?:jpg|jpeg|png|webp|pdf)\z~i', $row->$field)
 && $disk->exists($row->$field), 404);

        return $disk->response($row->$field, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'], $type === 'file' ? 'attachment' : 'inline');
    }

    public function map()
    {
        $base = rtrim(view()->shared('settings')->public_url, '/');
        $urls = array_unique(['', 'medicines', 'pharmacists', 'categories', ...E::rows('pages')->pluck('slug')]);
        $config = C::settings();
        $urls[] = 'drug-licences';
        foreach (C::PATHS as $kind => $slug) {
            if ($config->{$kind.'_public'} && $config->{$kind.'_id'}) {
                $urls[] = $slug;
            }
        }
        $urls = array_unique($urls);
        foreach ($this->medicines()->cursor() as $m) {
            $urls[] = 'medicines/'.$m->id.'/'.(Str::slug($m->name) ?: 'item');
        }
        $xml = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) {
            $xml .= '<url><loc>'.e("$base/$url").'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}
