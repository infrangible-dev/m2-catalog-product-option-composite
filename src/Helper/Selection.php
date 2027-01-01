<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionComposite\Helper;

use FeWeDev\Base\Variables;
use Magento\Bundle\Model\Product\Type;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Option;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\DataObject;

/**
 * Finds the selected children of a product in a request to buy it, and the custom options that are hidden for them.
 */
class Selection
{
    /**
     * @param Variables $variables
     * @param Data $helper
     */
    public function __construct(protected Variables $variables, protected Data $helper)
    {
    }

    /**
     * Returns whether the product page hides the option.
     *
     * It does if the option or all of its values are restricted to other children than the selected ones.
     *
     * @param Option $option
     * @param Product $product
     * @param DataObject $buyRequest
     *
     * @return bool
     */
    public function isOptionHidden(Option $option, Product $product, DataObject $buyRequest): bool
    {
        $restrictions = $this->getRestrictions($option);

        if (count($restrictions) === 0) {
            return false;
        }

        $selectedProductIds = $this->getProductIds($product, $buyRequest);

        if ($selectedProductIds === null) {
            return false;
        }

        foreach ($restrictions as $productIds) {
            if (count(array_intersect($productIds, $selectedProductIds)) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns lists of children, of each of which at least one has to be selected to show the option.
     *
     * @param Option $option
     *
     * @return list<string[]>
     */
    private function getRestrictions(Option $option): array
    {
        $restrictions = [];

        $optionProductIds = $this->helper->getAllowHideProductIds($option);

        if (count($optionProductIds) > 0) {
            $restrictions[] = $optionProductIds;
        }

        $valuesProductIds = [];

        foreach ($option->getValues() ?? [] as $value) {
            $valueProductIds = $value instanceof DataObject ? $this->helper->getAllowHideProductIds($value) : [];

            if (count($valueProductIds) === 0) {
                return $restrictions;
            }

            $valuesProductIds[] = $valueProductIds;
        }

        if (count($valuesProductIds) > 0) {
            $restrictions[] = array_merge(...$valuesProductIds);
        }

        return $restrictions;
    }

    /**
     * Returns the selected children of the product in the format of the restrictions, null if they are not known.
     *
     * @param Product $product
     * @param DataObject $buyRequest
     *
     * @return string[]|null
     */
    private function getProductIds(Product $product, DataObject $buyRequest): ?array
    {
        $typeInstance = $product->getTypeInstance();

        if ($typeInstance instanceof Type) {
            return $this->getBundleProductIds($product, $buyRequest->getData('bundle_option'));
        }

        $attributes = $buyRequest->getData('super_attribute');

        if (! $typeInstance instanceof Configurable || ! is_array($attributes) || count($attributes) === 0) {
            return null;
        }

        $child = $typeInstance->getProductByAttributes($attributes, $product);

        return $child instanceof Product ? [$this->variables->stringValue($child->getId())] : null;
    }

    /**
     * Returns the selected products of the bundle as "<bundle option id>_<product id>".
     *
     * @param Product $product
     * @param mixed $selectedBundleOptions bundle option id => selection id or list of selection ids
     *
     * @return string[]
     */
    public function getBundleProductIds(Product $product, mixed $selectedBundleOptions): array
    {
        $typeInstance = $product->getTypeInstance();

        if (! is_array($selectedBundleOptions) || count($selectedBundleOptions) === 0 ||
            ! $typeInstance instanceof Type) {

            return [];
        }

        $selectedSelectionIds = [];

        foreach ($selectedBundleOptions as $bundleOptionId => $selectionIds) {
            foreach (is_array($selectionIds) ? $selectionIds : [$selectionIds] as $selectionId) {
                if (is_scalar($selectionId)) {
                    $selectedSelectionIds[ sprintf('%s_%s', $bundleOptionId, $selectionId) ] = true;
                }
            }
        }

        $selectedProductIds = [];

        $selections = $typeInstance->getSelectionsCollection(array_keys($selectedBundleOptions), $product);

        /** @var Product $selection */
        foreach ($selections as $selection) {
            $bundleOptionId = $this->variables->stringValue($selection->getData('option_id'));
            $selectionId = $this->variables->stringValue($selection->getData('selection_id'));

            if (isset($selectedSelectionIds[ sprintf('%s_%s', $bundleOptionId, $selectionId) ])) {
                $selectedProductIds[] =
                    sprintf('%s_%s', $bundleOptionId, $this->variables->stringValue($selection->getId()));
            }
        }

        return $selectedProductIds;
    }
}
