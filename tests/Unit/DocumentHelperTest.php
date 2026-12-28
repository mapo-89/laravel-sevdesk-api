<?php

namespace Mapo89\LaravelSevdeskApi\Tests\Unit;

use Exception;
use Mapo89\LaravelSevdeskApi\Api\Utils\DocumentHelper;
use Mapo89\LaravelSevdeskApi\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class DocumentHelperTest extends TestCase
{
    #[DataProvider('zeroTaxRates')]
    public function test_invoice_accepts_a_configured_zero_tax_rate(int|string $taxRate): void
    {
        config(['sevdesk-api.tax_rate' => $taxRate, 'sevdesk-api.sev_user_id' => 42]);

        $payload = DocumentHelper::getInvoiceParameters('123', [['name' => 'Example', 'price' => 10]], []);

        $this->assertSame($taxRate, $payload['invoice']['taxRate']);
        $this->assertSame($taxRate, $payload['invoicePosSave'][0]['taxRate']);
    }

    public static function zeroTaxRates(): array
    {
        return ['integer' => [0], 'environment string' => ['0']];
    }

    public function test_invoice_rejects_a_missing_tax_rate(): void
    {
        config(['sevdesk-api.tax_rate' => null, 'sevdesk-api.sev_user_id' => 42]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Configuration parameter not found: tax_rate');

        DocumentHelper::getInvoiceParameters('123', [['name' => 'Example', 'price' => 10]], []);
    }
}
