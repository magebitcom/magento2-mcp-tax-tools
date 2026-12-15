<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpTaxTools\Test\Unit\Tool\Tax\Rule;

use Magebit\Mcp\Api\ToolResultInterface;
use Magebit\McpTaxTools\Tool\Tax\Rule\RuleFieldApplier;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Tax\Api\Data\TaxClassInterface;
use Magento\Tax\Api\Data\TaxRateInterface;
use Magento\Tax\Api\TaxClassRepositoryInterface;
use Magento\Tax\Api\TaxRateRepositoryInterface;

/**
 * Builds a RuleFieldApplier over repositories that know a fixed set of rates and classes.
 */
trait RuleApplierFactoryTrait
{
    /**
     * @param ToolResultInterface $result
     * @return array<mixed>
     */
    private function decodePayload(ToolResultInterface $result): array
    {
        $text = $result->getContent()[0]['text'];
        $this->assertIsString($text);
        $decoded = json_decode($text, true);
        $this->assertIsArray($decoded);

        return $decoded;
    }

    /**
     * @param array<int, int> $rateIds
     * @param array<int, string> $classTypes class id => CUSTOMER or PRODUCT
     * @return RuleFieldApplier
     */
    private function createApplier(array $rateIds = [1, 2, 3], array $classTypes = [2 => 'PRODUCT', 3 => 'CUSTOMER']): RuleFieldApplier
    {
        $rateRepository = $this->createMock(TaxRateRepositoryInterface::class);
        $rateRepository->method('get')->willReturnCallback(
            function (int $id) use ($rateIds): TaxRateInterface {
                if (!in_array($id, $rateIds, true)) {
                    throw new NoSuchEntityException(__('No such entity.'));
                }
                return $this->createMock(TaxRateInterface::class);
            }
        );

        $classRepository = $this->createMock(TaxClassRepositoryInterface::class);
        $classRepository->method('get')->willReturnCallback(
            function (int $id) use ($classTypes): TaxClassInterface {
                if (!isset($classTypes[$id])) {
                    throw new NoSuchEntityException(__('No such entity.'));
                }
                $class = $this->createMock(TaxClassInterface::class);
                $class->method('getClassType')->willReturn($classTypes[$id]);
                return $class;
            }
        );

        return new RuleFieldApplier($rateRepository, $classRepository);
    }
}
