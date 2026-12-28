<?php

namespace Tests\Feature;

use App\Services\Compliance;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InspectionPdfTest extends TestCase
{
    // ISO 32000 cross-reference stream: type 2 points to the compressed page dictionary.
    private function pdf(bool $compressed, string $extra = ''): string
    {
        $pdf = "%PDF-1.7\n";
        $page = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 100 100] /Resources << /XObject << /Im 4 0 R >> >> $extra >>";
        $pixels = $compressed ? 'abcdef' : '/JS/AA';
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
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

    public function test_image_bytes_are_not_pdf_actions(): void
    {
        Compliance::validateInspectionPdf($this->pdf(false));
        $this->addToAssertionCount(1);
    }

    public function test_compressed_page_is_valid(): void
    {
        Compliance::validateInspectionPdf($this->pdf(true));
        $this->addToAssertionCount(1);
    }

    public static function forbidden(): iterable
    {
        foreach (['JavaScript', 'JS', 'Launch', 'EmbeddedFile', 'EmbeddedFiles', 'OpenAction', 'RichMedia', 'AA', 'XFA', 'SubmitForm', 'Encrypt'] as $name) {
            yield $name => ['/'.$name.' true'];
            yield "escaped $name" => ['/Action << /S /#'.dechex(ord($name[0])).substr($name, 1).' >>'];
        }
    }

    #[DataProvider('forbidden')]
    public function test_hidden_actions_in_object_stream_are_rejected(string $entry): void
    {
        $pdf = $this->pdf(true, $entry);
        $this->expectException(ValidationException::class);
        Compliance::validateInspectionPdf($pdf);
    }

    public function test_oversized_compressed_metadata_is_rejected(): void
    {
        $pdf = $this->pdf(true, '/MetadataText ('.str_repeat('x', 1100000).')');
        $this->assertLessThan(10000, strlen($pdf));
        $this->expectException(ValidationException::class);
        Compliance::validateInspectionPdf($pdf);
    }

    public function test_corrupt_cross_reference_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        Compliance::validateInspectionPdf("%PDF-1.7\nxref\nstartxref\n9\n%%EOF");
    }
}
