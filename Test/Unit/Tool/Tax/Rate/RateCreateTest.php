<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpTaxTools\Test\Unit\Tool\Tax\Rate;

use Magebit\Mcp\Model\Tool\WriteMode;
use Magebit\McpTaxTools\Tool\Tax\Rate\RateCreate;
use Magebit\McpTaxTools\Tool\Tax\Rate\RateFieldApplier;
use Magento\Tax\Api\Data\TaxRateInterface;
use Magento\Tax\Api\Data\TaxRateInterfaceFactory;
use Magento\Tax\Api\TaxRateRepositoryInterface;
use PHPUnit\Framework\TestCase;

class RateCreateTest extends TestCase
{
    private RateCreate $tool;

    protected function setUp(): void
    {
        $this->tool = new RateCreate(
            $this->createMock(TaxRateRepositoryInterface::class),
            $this->createMock(TaxRateInterfaceFactory::class),
            new RateFieldApplier()
        );
    }

    public function testCreateIsWriteGatedAndDoesNotRequireConfirmation(): void
    {
        $this->assertSame(WriteMode::WRITE, $this->tool->getWriteMode());
        $this->assertFalse($this->tool->getConfirmationRequired());
    }

    public function testToolIdentity(): void
    {
        $this->assertSame('tax.rate.create', $this->tool->getName());
        $this->assertSame('Magebit_McpTaxTools::tool_tax_rate_create', $this->tool->getAclResource());
        $this->assertSame('Magento_Tax::manage_tax', $this->tool->getUnderlyingAclResource());
    }

    public function testPostcodeDefaultsToWildcardWhenOmitted(): void
    {
        $rate = $this->createMock(TaxRateInterface::class);
        $rate->expects($this->once())->method('setTaxPostcode')->with('*');

        $this->toolSaving($rate)->execute(['code' => 'LV', 'tax_country_id' => 'LV', 'rate' => 21]);
    }

    public function testExplicitPostcodeIsKept(): void
    {
        $rate = $this->createMock(TaxRateInterface::class);
        $rate->expects($this->once())->method('setTaxPostcode')->with('LV-1*');

        $this->toolSaving($rate)->execute(
            ['code' => 'LV', 'tax_country_id' => 'LV', 'rate' => 21, 'tax_postcode' => 'LV-1*']
        );
    }

    public function testZipRangeDoesNotGetAWildcardPostcode(): void
    {
        $rate = $this->createMock(TaxRateInterface::class);
        $rate->expects($this->never())->method('setTaxPostcode');
        $rate->expects($this->once())->method('setZipIsRange')->with(1);

        $this->toolSaving($rate)->execute([
            'code' => 'LV',
            'tax_country_id' => 'LV',
            'rate' => 21,
            'zip_is_range' => true,
            'zip_from' => 1000,
            'zip_to' => 1999,
        ]);
    }

    public function testSchemaSaysPostcodeDefaultsToWildcard(): void
    {
        $schema = $this->tool->getInputSchema();
        $this->assertIsArray($schema['properties']);
        $postcode = $schema['properties']['tax_postcode'];
        $this->assertIsArray($postcode);
        $this->assertIsString($postcode['description']);
        $this->assertStringContainsString('Defaults to `*`', $postcode['description']);
        $required = $schema['required'] ?? [];
        $this->assertIsArray($required);
        $this->assertNotContains('tax_postcode', $required);
    }

    /**
     * @param TaxRateInterface $rate
     * @return RateCreate
     */
    private function toolSaving(TaxRateInterface $rate): RateCreate
    {
        $factory = $this->createMock(TaxRateInterfaceFactory::class);
        $factory->method('create')->willReturn($rate);
        $repository = $this->createMock(TaxRateRepositoryInterface::class);
        $repository->expects($this->once())->method('save')->with($rate)->willReturn($rate);

        return new RateCreate($repository, $factory, new RateFieldApplier());
    }
}
