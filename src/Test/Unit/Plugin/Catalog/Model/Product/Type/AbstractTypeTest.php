<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionComposite\Test\Unit\Plugin\Catalog\Model\Product\Type;

use Infrangible\CatalogProductOptionComposite\Helper\Selection;
use Infrangible\CatalogProductOptionComposite\Plugin\Catalog\Model\Product\Type\AbstractType;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Configuration\Item\Option\OptionInterface;
use Magento\Catalog\Model\Product\Option;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;

/**
 * Tests when Magento's check of the required options is skipped for an item of the cart.
 */
class AbstractTypeTest extends TestCase
{
    /**
     * Returns whether the check is skipped for a product with the required options 1 (hidden) and 2 (visible).
     *
     * @param string[] $customOptions code => value
     * @phpstan-param array<string, string> $customOptions
     *
     * @return bool
     */
    private function isSkipped(array $customOptions): bool
    {
        $options = [];

        foreach ([1, 2] as $optionId) {
            $option = $this->createStub(Option::class);
            $option->method('getId')->willReturn($optionId);
            $option->method('getIsRequire')->willReturn(true);

            $options[] = $option;
        }

        $productOptions = [];

        foreach ($customOptions as $code => $value) {
            $productOption = $this->createStub(OptionInterface::class);
            $productOption->method('getValue')->willReturn($value);

            $productOptions[ $code ] = $productOption;
        }

        $skipped = null;

        $product = $this->createStub(Product::class);
        $product->method('getData')->willReturnCallback(fn(string $key): bool => $key === 'has_options');
        $product->method('getProductOptionsCollection')->willReturn($options);
        $product->method('getCustomOption')->willReturnCallback(
            fn(string $code): ?OptionInterface => $productOptions[ $code ] ?? null
        );
        $product->method('setData')->willReturnCallback(
            function (string $key, mixed $value) use (&$skipped, $product): Product {
                $skipped = $key === 'skip_check_required_option' ? $value : $skipped;

                return $product;
            }
        );

        $selection = $this->createStub(Selection::class);
        $selection->method('isOptionHidden')->willReturnCallback(
            fn(Option $option): bool => $option->getId() === 1
        );

        $result = (new AbstractType($selection, new Json()))->aroundCheckProductBuyState(
            $this->createStub(\Magento\Catalog\Model\Product\Type\AbstractType::class),
            function () use (&$skipped): bool {
                return $skipped === true;
            },
            $product
        );

        $this->assertNotTrue($skipped);

        return $result === true;
    }

    /**
     * The check is skipped only if no visible option is missing, and is active again afterwards.
     *
     * @return void
     */
    public function testSkipsOnlyHiddenOptions(): void
    {
        $this->assertTrue($this->isSkipped(['info_buyRequest' => '{"qty":1}', 'option_2' => 'a']));

        $this->assertFalse($this->isSkipped(['info_buyRequest' => '{"qty":1}', 'option_1' => 'a']));
        $this->assertFalse($this->isSkipped(['info_buyRequest' => '{"qty":1}', 'option_1' => 'a', 'option_2' => 'a']));
        $this->assertFalse($this->isSkipped(['option_2' => 'a']));
    }
}
