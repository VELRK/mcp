<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/sk_meta_payment_helper.php';

final class MetaPaymentHubTest extends TestCase
{
    public function testBillingHubUrlUsesThePaymentAccountFromTheHubLink(): void
    {
        $url = sk_meta_payment_billing_url('2076326679671502', '367977279738963', '2022636088354882');
        $this->assertSame(
            'https://business.facebook.com/latest/billing_hub/accounts/details/?asset_id=2076326679671502&business_id=367977279738963&payment_account_id=2022636088354882&placement=BILLING_HUB&payment_method_id=',
            $url
        );
    }

    public function testKnownHubFillsThePaymentAccountForThatAssetOnly(): void
    {
        $row = sk_meta_payment_present([
            'shop' => 'Pilot',
            'ba_account_id' => '2076326679671502',
            'waba_id' => '111',
        ]);
        $this->assertSame('2022636088354882', $row['payment_account_id']);
        $this->assertSame('367977279738963', $row['business_id']);
        $this->assertSame('Account linked', $row['method_label']);
        $this->assertStringContainsString('payment_account_id=2022636088354882', $row['billing_url']);

        $other = sk_meta_payment_present([
            'shop' => 'Other',
            'business_id' => '999',
            'waba_id' => '888',
            'ba_account_id' => '777',
        ]);
        $this->assertSame('', $other['payment_account_id']);
        $this->assertSame('Missing', $other['method_label']);
    }

    public function testCreditAndInvoiceAmountsAreReadFromGraphPayloads(): void
    {
        $credit = sk_meta_payment_read_credit([
            'data' => [[
                'balance' => ['amount' => '10.00', 'currency' => 'INR'],
                'credit_available' => ['amount' => '90.00', 'currency' => 'INR'],
            ]],
        ]);
        $this->assertSame('10.00', $credit['amount']);
        $this->assertSame('90.00', $credit['available']);
        $this->assertSame('INR', $credit['currency']);

        $invoice = sk_meta_payment_read_invoice([
            'data' => [[
                'billing_period' => '2026-11-01',
                'billed_amount_details' => [
                    'currency' => 'INR',
                    'total_amount' => '387.70',
                ],
            ]],
        ]);
        $this->assertSame('387.70', $invoice['amount']);
        $this->assertSame('INR', $invoice['currency']);
        $this->assertSame('2026-11-01', $invoice['period']);

        $added = sk_meta_payment_present([
            'payment_account_id' => '2022636088354882',
            'funding_id' => '555',
            'business_id' => '367977279738963',
            'asset_id' => '2076326679671502',
        ]);
        $this->assertSame('Added', $added['method_label']);
    }
}
