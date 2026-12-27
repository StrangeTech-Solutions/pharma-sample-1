<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;

class Product
{
    public const ARCHIVE = 'PharmaComply-1.0.0-rc.2-ui.zip';

    private const IMAGES = ['admin', 'dark', 'classic', 'mobile', 'welcome'];

    // Only these reviewed documents and release artifacts are public.
    private const GUIDES = [
        'start' => ['README.md', 'Product overview', 'book-open'],
        'shared-hosting' => ['SHARED-HOSTING.md', 'Shared hosting & cPanel', 'server'],
        'installation' => ['INSTALLATION.md', 'Installation & upgrades', 'wrench'],
        'recovery' => ['SECURITY.md', 'Backups & recovery', 'shield-check'],
        'release' => ['RELEASE-VERIFICATION.md', 'Release verification', 'clipboard-check'],
        'changes' => ['CHANGELOG.md', 'Changelog', 'history'],
        'license' => ['LICENSE', 'MIT license', 'scale'],
        'interface' => ['UI-VERIFICATION.md', 'Interface verification', 'panels-top-left'],
        'data' => ['DATABASE.md', 'Data & CSV formats', 'database'],
        'compliance' => ['docs/compliance/COMPLIANCE-USER-GUIDE.md', 'Compliance guide', 'clipboard-check'],
        'disclosure' => ['docs/compliance/PUBLIC-DISCLOSURE-GUIDE.md', 'Public disclosures', 'globe'],
        'compliance-privacy' => ['docs/compliance/SECURITY-AND-PRIVACY.md', 'Compliance privacy', 'shield-check'],
        'regulatory' => ['docs/compliance/UP-FSDA-REGULATORY-MAPPING.md', 'Regulatory mapping', 'book-open'],
        'themes' => ['THEME-DEVELOPMENT.md', 'Theme development', 'palette'],
    ];

    public function download(string $file)
    {
        abort_unless(in_array($file, [self::ARCHIVE, self::ARCHIVE.'.sha256'], true), 404);
        $path = base_path('dist/'.$file);
        abort_unless(is_file($path) && ! is_link($path), 404);

        return response()->download($path, $file, [
            'Content-Type' => $file === self::ARCHIVE ? 'application/zip' : 'text/plain',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(string $image)
    {
        abort_unless(in_array($image, self::IMAGES, true), 404);
        $path = base_path("docs/ui/$image.png");
        abort_unless(is_file($path) && ! is_link($path), 404);

        return response()->file($path, ['Cache-Control' => 'public, max-age=86400', 'Content-Type' => 'image/png']);
    }

    public function document(string $document)
    {
        abort_unless(isset(self::GUIDES[$document]), 404);
        [$name, $heading] = self::GUIDES[$document];
        $path = base_path($name);
        abort_unless(is_file($path) && ! is_link($path), 404);
        $source = file_get_contents($path);
        // Keep cross-references inside the published guide set.
        foreach (self::GUIDES as $key => [$filename]) {
            $source = str_replace(']('.$filename, '](/docs/'.$key, $source);
        }
        $source = str_replace(['](docs/ui/', '](docs/'], '](/previews/', $source);
        $html = Str::markdown($source, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $html = preg_replace_callback('~<h2>(.*?)</h2>~s', fn ($m) => '<h2 id="'.Str::slug(strip_tags($m[1])).'">'.$m[1].'</h2>', $html);

        return view('product.document', compact('heading', 'html', 'document'));
    }
}
