<?php declare(strict_types=1);

namespace AlviTheme\Framework\Twig\Extension;

use Shopware\Core\Content\Product\ProductEntity;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ProductGroupIdExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('productGroupId', [$this, 'productGroupId']),
        ];
    }

    public function productGroupId(ProductEntity $product, ?array $groupIds): string
    {
        if (is_null($groupIds)) {
            $groupIds = [];
        }

        if ($product->getParentId() && array_key_exists($product->getParentId(), $groupIds)) {
            return $groupIds[$product->getParentId()];
        }
        return array_key_exists($product->getId(), $groupIds) ? $groupIds[$product->getId()] : $product->getProductNumber();
    }
}
