<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionComposite\Test\Unit\Helper;

use FeWeDev\Base\Variables;
use Infrangible\CatalogProductOptionComposite\Helper\Data;
use Infrangible\CatalogProductOptionComposite\Helper\Selection;
use Infrangible\CatalogProductOptionComposite\Test\Unit\Models;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Option;
use Magento\Catalog\Model\Product\Option\Value;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;
use ReflectionException;

/**
 * Tests which custom options are hidden for the selected variant of a configurable product.
 */
class SelectionTest extends TestCase
{
    use Models;

    /**
     * Returns whether the option is hidden for variant 5.
     *
     * @param string|null $productIds
     * @param array $valuesProductIds
     * @phpstan-param list<string|null> $valuesProductIds
     * @param array $buyRequest
     * @phpstan-param array<string, mixed> $buyRequest
     *
     * @return bool
     * @throws ReflectionException
     */
    private function isHidden(?string $productIds, array $valuesProductIds, array $buyRequest): bool
    {
        $values = array_map(
            fn(?string $valueProductIds): Value => $this->createModel(
                Value::class,
                'option_type_id',
                [Data::ALLOW_HIDE_PRODUCT_IDS => $valueProductIds]
            ),
            $valuesProductIds
        );

        $option = $this->createStub(Option::class);
        $option->method('getData')->willReturn($productIds);
        $option->method('getValues')->willReturn($values);

        $typeInstance = $this->createStub(Configurable::class);
        $typeInstance->method('getProductByAttributes')->willReturn(
            $this->createModel(Product::class, 'entity_id', ['entity_id' => '5'])
        );

        $product = $this->createStub(Product::class);
        $product->method('getTypeInstance')->willReturn($typeInstance);

        $variables = new Variables();
        $selection = new Selection($variables, new Data($this->createStub(ManagerInterface::class), $variables));

        return $selection->isOptionHidden($option, $product, new DataObject($buyRequest));
    }

    /**
     * Options are hidden if they, or all of their values, are restricted to other variants.
     *
     * @return void
     * @throws ReflectionException
     */
    public function testHidesOptionsOfOtherVariants(): void
    {
        $buyRequest = ['super_attribute' => [93 => '7']];

        $this->assertTrue($this->isHidden('6,7', [], $buyRequest));
        $this->assertTrue($this->isHidden(null, ['6', '7'], $buyRequest));
        $this->assertTrue($this->isHidden('5', ['6'], $buyRequest));

        $this->assertFalse($this->isHidden(null, [], $buyRequest));
        $this->assertFalse($this->isHidden('5,6', [], $buyRequest));
        $this->assertFalse($this->isHidden(null, ['6', '5'], $buyRequest));
        $this->assertFalse($this->isHidden(null, ['6', null], $buyRequest));
    }

    /**
     * Without a selected variant, restricted options are not hidden and stay required.
     *
     * @return void
     * @throws ReflectionException
     */
    public function testKeepsOptionsWithoutVariant(): void
    {
        $this->assertFalse($this->isHidden('6', [], []));
    }
}
