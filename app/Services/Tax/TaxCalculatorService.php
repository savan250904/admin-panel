<?php

namespace App\Services\Tax;

class TaxCalculatorService
{
    /**
     * Round a decimal string half-up to 2 decimal places without floats.
     */
    public function roundMoney(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $abs = $negative ? substr($value, 1) : $value;

        // Scale up by 1000, add 5 at 3rd decimal digit, truncate to 2 decimals.
        $scaled = bcmul($abs, '100', 4);
        $parts = explode('.', $scaled);
        $intPart = $parts[0];
        $fracPart = $parts[1] ?? '0000';

        if ((int) ($fracPart[0] ?? '0') >= 5) {
            $intPart = bcadd($intPart, '1', 0);
        }

        $rounded = bcdiv($intPart, '100', 2);

        if ($negative && bccomp($rounded, '0.00', 2) !== 0) {
            return '-'.$rounded;
        }

        return $rounded;
    }

    /**
     * Calculate line item breakdown using bcmath decimal arithmetic.
     *
     * @return array{
     *   gross_amount: string,
     *   discount_amount: string,
     *   taxable_amount: string,
     *   cgst_amount: string,
     *   sgst_amount: string,
     *   igst_amount: string,
     *   tax_amount: string,
     *   line_total: string
     * }
     */
    public function calculateLine(
        string $quantity,
        string $unitPrice,
        string $discountType,
        string $discountValue,
        string $taxRatePercent,
        string $taxMode,
        bool $isInterstate,
    ): array {
        $gross = $this->roundMoney(bcmul($quantity, $unitPrice, 6));

        if ($discountType === 'percent') {
            $clampedPercent = bccomp($discountValue, '100', 4) > 0 ? '100' : (bccomp($discountValue, '0', 4) < 0 ? '0' : $discountValue);
            $rawDiscount = bcdiv(bcmul($gross, $clampedPercent, 6), '100', 6);
            $discountAmount = $this->roundMoney($rawDiscount);
        } else {
            $discountAmount = bccomp($discountValue, '0', 2) < 0 ? '0.00' : $this->roundMoney($discountValue);
        }

        if (bccomp($discountAmount, $gross, 2) > 0) {
            $discountAmount = $gross;
        }

        $netAfterDiscount = bcsub($gross, $discountAmount, 2);

        if ($taxMode === 'exempt' || bccomp($taxRatePercent, '0', 4) <= 0) {
            return [
                'gross_amount' => $gross,
                'discount_amount' => $discountAmount,
                'taxable_amount' => $netAfterDiscount,
                'cgst_amount' => '0.00',
                'sgst_amount' => '0.00',
                'igst_amount' => '0.00',
                'tax_amount' => '0.00',
                'line_total' => $netAfterDiscount,
            ];
        }

        if ($taxMode === 'inclusive') {
            $divisor = bcadd('1', bcdiv($taxRatePercent, '100', 8), 8);
            $taxable = $this->roundMoney(bcdiv($netAfterDiscount, $divisor, 6));
            $taxAmount = bcsub($netAfterDiscount, $taxable, 2);
            $lineTotal = $netAfterDiscount;
        } else {
            $taxable = $netAfterDiscount;
            $taxAmount = $this->roundMoney(bcdiv(bcmul($taxable, $taxRatePercent, 6), '100', 6));
            $lineTotal = bcadd($taxable, $taxAmount, 2);
        }

        [$cgst, $sgst, $igst] = $this->splitGst($taxAmount, $isInterstate);

        return [
            'gross_amount' => $gross,
            'discount_amount' => $discountAmount,
            'taxable_amount' => $taxable,
            'cgst_amount' => $cgst,
            'sgst_amount' => $sgst,
            'igst_amount' => $igst,
            'tax_amount' => $taxAmount,
            'line_total' => $lineTotal,
        ];
    }

    /**
     * Split total GST into CGST+SGST (intra-state) or IGST (inter-state).
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public function splitGst(string $taxAmount, bool $isInterstate): array
    {
        if (bccomp($taxAmount, '0.00', 2) <= 0) {
            return ['0.00', '0.00', '0.00'];
        }

        if ($isInterstate) {
            return ['0.00', '0.00', $taxAmount];
        }

        $cgst = $this->roundMoney(bcdiv($taxAmount, '2', 6));
        $sgst = bcsub($taxAmount, $cgst, 2);

        return [$cgst, $sgst, '0.00'];
    }
}
