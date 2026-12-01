<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Plugin;

use Magento\Checkout\CustomerData\ItemInterface;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Image\ImageCollector;

class AddImagesToCustomerDataItem
{
    private ImageCollector $imageCollector;
    private Config $config;

    public function __construct(
        ImageCollector $imageCollector,
        Config $config
    ) {
        $this->imageCollector = $imageCollector;
        $this->config = $config;
    }

    public function afterGetItemData(ItemInterface $subject, $itemData)
    {
        if (!is_array($itemData) || !$this->config->enabled()) {
            return $itemData;
        }

        $productImage = $itemData['product_image'] ?? null;
        if (!is_array($productImage) || empty($productImage['src']) || !is_string($productImage['src'])) {
            return $itemData;
        }

        foreach ($this->imageCollector->collect($productImage['src']) as $image) {
            $productImage['src_' . $image->getCode()] = $image->getUrl();
        }

        $itemData['product_image'] = $productImage;
        return $itemData;
    }
}
