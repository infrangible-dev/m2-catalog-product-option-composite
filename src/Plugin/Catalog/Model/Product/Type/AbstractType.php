<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionComposite\Plugin\Catalog\Model\Product\Type;

use Infrangible\CatalogProductOptionComposite\Helper\Selection;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Option;
use Magento\Framework\DataObject;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Does not require custom options that are hidden for the selected children when the items of the cart are checked.
 */
class AbstractType
{
    private const SKIP_CHECK = 'skip_check_required_option';

    /**
     * @param Selection $selection
     * @param Json $json
     */
    public function __construct(protected Selection $selection, protected Json $json)
    {
    }

    /**
     * Skips Magento's check of the required options if only hidden ones have no value.
     *
     * @param \Magento\Catalog\Model\Product\Type\AbstractType $subject
     * @param callable $proceed
     * @param Product $product
     *
     * @return mixed
     * @noinspection PhpUnusedParameterInspection The signature of the plugin is given.
     */
    public function aroundCheckProductBuyState(
        \Magento\Catalog\Model\Product\Type\AbstractType $subject,
        callable $proceed,
        Product $product
    ): mixed {
        if ($product->getData(self::SKIP_CHECK) || ! $this->isOnlyHiddenMissing($product)) {
            return $proceed($product);
        }

        $product->setData(self::SKIP_CHECK, true);

        try {
            return $proceed($product);
        } finally {
            $product->setData(self::SKIP_CHECK, false);
        }
    }

    /**
     * Returns whether required options have no value, and all of them are hidden for the selected children.
     *
     * @param Product $product
     *
     * @return bool
     */
    private function isOnlyHiddenMissing(Product $product): bool
    {
        $missingOptions = $this->getMissingOptions($product);
        $buyRequest = count($missingOptions) > 0 ? $this->getBuyRequest($product) : null;

        if ($buyRequest === null) {
            return false;
        }

        foreach ($missingOptions as $option) {
            if (! $this->selection->isOptionHidden($option, $product, $buyRequest)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the required options without value.
     *
     * @param Product $product
     *
     * @return Option[]
     */
    private function getMissingOptions(Product $product): array
    {
        $missingOptions = [];

        if (! $product->getData('has_options')) {
            return $missingOptions;
        }

        /** @var Option $option */
        foreach ($product->getProductOptionsCollection() as $option) {
            $code = \Magento\Catalog\Model\Product\Type\AbstractType::OPTION_PREFIX . $option->getId();

            if ($option->getIsRequire() && $this->getCustomOptionValue($product, $code) === '') {
                $missingOptions[] = $option;
            }
        }

        return $missingOptions;
    }

    /**
     * Returns the request with which the product was added to the cart, null if it is not known.
     *
     * @param Product $product
     *
     * @return DataObject|null
     */
    private function getBuyRequest(Product $product): ?DataObject
    {
        $value = $this->getCustomOptionValue($product, 'info_buyRequest');
        $data = $value === '' ? null : $this->json->unserialize($value);

        return is_array($data) ? new DataObject($data) : null;
    }

    /**
     * Returns the value of a custom option of the product in the cart, empty if it has none.
     *
     * @param Product $product
     * @param string $code
     *
     * @return string
     */
    private function getCustomOptionValue(Product $product, string $code): string
    {
        $customOption = $product->getCustomOption($code);
        $value = $customOption?->getValue();

        return is_scalar($value) ? (string)$value : '';
    }
}
