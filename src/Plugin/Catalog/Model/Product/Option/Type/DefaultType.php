<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductOptionComposite\Plugin\Catalog\Model\Product\Option\Type;

use Infrangible\CatalogProductOptionComposite\Helper\Selection;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;

/**
 * Does not require custom options that are hidden for the selected children when the product is added to the cart.
 */
class DefaultType
{
    /**
     * @param Selection $selection
     */
    public function __construct(protected Selection $selection)
    {
    }

    /**
     * Skips the check of a required option that is hidden for the selected children.
     *
     * @param \Magento\Catalog\Model\Product\Option\Type\DefaultType $subject
     * @param mixed $result
     *
     * @return bool
     * @throws LocalizedException
     */
    public function afterGetSkipCheckRequiredOption(
        \Magento\Catalog\Model\Product\Option\Type\DefaultType $subject,
        mixed $result
    ): bool {
        if ($result) {
            return true;
        }

        $buyRequest = $subject->getData('request');

        return $buyRequest instanceof DataObject &&
            $this->selection->isOptionHidden($subject->getOption(), $subject->getProduct(), $buyRequest);
    }
}
