<?php

namespace Tests\Unit;

use App\Services\Tax\TaxCalculatorService;
use PHPUnit\Framework\TestCase;

class TaxCalculatorServiceTest extends TestCase
{
    public function test_exclusive_intra_state_gst_matches_master_plan_example(): void
    {
        $calc = new TaxCalculatorService;

        // Master Plan Section M: 2 x 100 less 20 discount = 180 taxable, 18% tax 32.40, total 212.40
        $res = $calc->calculateLine(
            quantity: '2.0000',
            unitPrice: '100.00',
            discountType: 'fixed',
            discountValue: '20.00',
            taxRatePercent: '18.0000',
            taxMode: 'exclusive',
            isInterstate: false,
        );

        $this->assertSame('200.00', $res['gross_amount']);
        $this->assertSame('20.00', $res['discount_amount']);
        $this->assertSame('180.00', $res['taxable_amount']);
        $this->assertSame('16.20', $res['cgst_amount']);
        $this->assertSame('16.20', $res['sgst_amount']);
        $this->assertSame('0.00', $res['igst_amount']);
        $this->assertSame('32.40', $res['tax_amount']);
        $this->assertSame('212.40', $res['line_total']);
    }

    public function test_exclusive_inter_state_gst_assigns_igst(): void
    {
        $calc = new TaxCalculatorService;

        $res = $calc->calculateLine('2.0000', '100.00', 'fixed', '20.00', '18.0000', 'exclusive', true);

        $this->assertSame('180.00', $res['taxable_amount']);
        $this->assertSame('0.00', $res['cgst_amount']);
        $this->assertSame('0.00', $res['sgst_amount']);
        $this->assertSame('32.40', $res['igst_amount']);
        $this->assertSame('212.40', $res['line_total']);
    }

    public function test_inclusive_gst_extracts_taxable_and_tax_accurately(): void
    {
        $calc = new TaxCalculatorService;

        $res = $calc->calculateLine('1.0000', '212.40', 'fixed', '0.00', '18.0000', 'inclusive', false);

        $this->assertSame('180.00', $res['taxable_amount']);
        $this->assertSame('32.40', $res['tax_amount']);
        $this->assertSame('16.20', $res['cgst_amount']);
        $this->assertSame('16.20', $res['sgst_amount']);
        $this->assertSame('212.40', $res['line_total']);
    }

    public function test_odd_paisa_gst_split_preserves_exact_tax_sum(): void
    {
        $calc = new TaxCalculatorService;

        // 5% of 100.20 = 5.01 -> split into 2.51 + 2.50 = 5.01 (no 1-paisa drift)
        $res = $calc->calculateLine('1.0000', '100.20', 'fixed', '0.00', '5.0000', 'exclusive', false);

        $this->assertSame('5.01', $res['tax_amount']);
        $this->assertSame('5.01', bcadd($res['cgst_amount'], $res['sgst_amount'], 2));
        $this->assertSame('105.21', $res['line_total']);
    }

    public function test_exempt_mode_and_percent_discount_clamping(): void
    {
        $calc = new TaxCalculatorService;

        $res = $calc->calculateLine('3.0000', '100.00', 'percent', '150.00', '18.0000', 'exempt', false);

        $this->assertSame('300.00', $res['discount_amount']);
        $this->assertSame('0.00', $res['taxable_amount']);
        $this->assertSame('0.00', $res['tax_amount']);
        $this->assertSame('0.00', $res['line_total']);
    }
}
