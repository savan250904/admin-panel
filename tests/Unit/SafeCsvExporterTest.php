<?php

namespace Tests\Unit;

use App\Services\Reports\SafeCsvExporter;
use PHPUnit\Framework\TestCase;

class SafeCsvExporterTest extends TestCase
{
    public function test_neutralizes_spreadsheet_formula_injection_prefixes(): void
    {
        $exporter = new SafeCsvExporter;

        $this->assertSame("'=CMD|'/C calc'!A0", $exporter->sanitizeCell("=CMD|'/C calc'!A0"));
        $this->assertSame("'+SUM(A1:A2)", $exporter->sanitizeCell('+SUM(A1:A2)'));
        $this->assertSame("'-1+1", $exporter->sanitizeCell('-1+1'));
        $this->assertSame("'@SUM(1,2)", $exporter->sanitizeCell('@SUM(1,2)'));
        $this->assertSame("'\t123", $exporter->sanitizeCell("\t123"));
        $this->assertSame("'\r123", $exporter->sanitizeCell("\r123"));
        $this->assertSame('Normal Retail Product', $exporter->sanitizeCell('Normal Retail Product'));
        $this->assertSame('390.00', $exporter->sanitizeCell('390.00'));
    }
}
