<?php

namespace Tests\Feature;

use App\Services\Compliance;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PharmacyCase;

class InspectionPdfTest extends PharmacyCase
{
    // ISO 32000 cross-reference stream: type 2 points to the compressed page dictionary.
    private function pdf(bool $compressed, string $extra = '', string $catalog = ''): string
    {
        $pdf = "%PDF-1.7\n";
        $page = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << /XObject << /Im 4 0 R >> >> $extra >>";
        $pixels = $compressed ? 'abcdef' : '/JS/AA';
        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R $catalog >>",
            2 => '<< /Type /Pages /Count 1 /Kids [3 0 R] >>',
            4 => "<< /Type /XObject /Subtype /Image /Width 2 /Height 1 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Length 6 >>\nstream\n$pixels\nendstream",
        ];
        if ($compressed) {
            $stream = gzcompress('3 0 '.$page);
            $objects[5] = '<< /Type /ObjStm /N 1 /First 4 /Filter /FlateDecode /Length '.strlen($stream)." >>\nstream\n$stream\nendstream";
        } else {
            $objects[3] = $page;
        }
        $entries = [pack('CNn', 0, 0, 65535)];
        foreach ($objects as $number => $value) {
            $entries[$number] = pack('CNn', 1, strlen($pdf), 0);
            $pdf .= "$number 0 obj\n$value\nendobj\n";
        }
        if ($compressed) {
            $entries[3] = pack('CNn', 2, 5, 0);
        }
        $offset = strlen($pdf);
        $xref = count($entries);
        $entries[$xref] = pack('CNn', 1, $offset, 0);
        ksort($entries);
        $table = implode('', $entries);

        return $pdf."$xref 0 obj\n<< /Type /XRef /Root 1 0 R /Size ".count($entries).' /W [1 4 2] /Length '.strlen($table)." >>\nstream\n$table\nendstream\nendobj\nstartxref\n$offset\n%%EOF\n";
    }

    private function upload(string $bytes, string $name = 'inspection.pdf')
    {
        return $this->actingAs($this->admin)->post('/admin/inspections', [
            'inspected_on' => '2025-01-01', 'kind' => 'Report', 'status' => 'Pending',
            'document' => UploadedFile::fake()->createWithContent($name, $bytes),
        ]);
    }

    public function test_libreoffice_destination_is_accepted_and_download_is_private(): void
    {
        $pdf = $this->pdf(true, catalog: '/OpenAction [3 0 R /XYZ null null 0]');
        $this->upload($pdf)->assertSessionHasNoErrors();
        $response = $this->get('/admin/inspections/1')->assertDownload('inspection-1.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertSame($pdf, $response->streamedContent());
    }

    public function test_extension_mime_size_and_damaged_uploads_are_rejected(): void
    {
        $pdf = $this->pdf(true);
        $this->upload($pdf, 'wrong.txt')->assertSessionHasErrors('document');
        foreach (['plain text', $pdf.str_repeat(' ', 4194304), $pdf.'junk', substr($pdf, 0, -7),
            str_replace('%PDF-1.7', '%PDF-3.0', $pdf), preg_replace('/startxref\s+\d+/', "startxref\n9999999", $pdf),
            preg_replace('/startxref\s+\d+/', "startxref\n2", $pdf)] as $bad) {
            $this->upload($bad)->assertSessionHasErrors('document');
        }
        $this->assertDatabaseCount('inspections', 0);
    }

    public function test_image_bytes_are_not_pdf_actions(): void
    {
        $this->upload($this->pdf(false))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('inspections', 1);
    }

    public function test_compressed_page_is_valid(): void
    {
        $this->upload($this->pdf(true))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('inspections', 1);
    }

    public static function pdfNames(): iterable
    {
        foreach (['JavaScript', 'JS', 'Launch', 'EmbeddedFile', 'EmbeddedFiles', 'OpenAction', 'RichMedia', 'AA', 'XFA', 'SubmitForm', 'Encrypt'] as $name) {
            yield $name => ['/'.$name.' true'];
            yield "escaped $name" => ['/Action << /S /#'.dechex(ord($name[0])).substr($name, 1).' >>'];
        }
    }

    #[DataProvider('pdfNames')]
    public function test_object_stream_names_are_not_a_content_policy(string $entry): void
    {
        $pdf = $this->pdf(true, $entry);
        $this->upload($pdf)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('inspections', 1);
    }

    public function test_compressed_metadata_is_not_expanded_during_upload(): void
    {
        $pdf = $this->pdf(true, '/MetadataText ('.str_repeat('x', 1100000).')');
        $this->assertLessThan(10000, strlen($pdf));
        $this->upload($pdf)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('inspections', 1);
    }

    public function test_corrupt_cross_reference_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        Compliance::validateInspectionPdf("%PDF-1.7\nxref\nstartxref\n9\n%%EOF");
    }
}
