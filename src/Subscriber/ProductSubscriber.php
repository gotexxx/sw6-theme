<?php

declare(strict_types=1);

namespace AlviTheme\Subscriber;

use Shopware\Core\Content\Product\ProductEvents;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\NotFilter;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelEntityLoadedEvent;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\Event\SalesChannelProcessCriteriaEvent;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ProductSubscriber implements EventSubscriberInterface
{
    public const SKIP_FAMILY_EXTENSION = 'skipFamilyExtension';

    public function __construct(
        private readonly SalesChannelRepository $productRepository,
    )
    {
    }

    /**
     * @return string[]
     */
    public static function getSubscribedEvents(): array
    {
        // Return the events to listen to as array like this:  <event to listen to> => <method to execute>
        return [
            'sales_channel.product.process.criteria' => 'modifyProductCriteria',
            SalesChannelProcessCriteriaEvent::class => 'modifyProductCriteria',
            'sales_channel.' . ProductEvents::PRODUCT_LOADED_EVENT => 'onProductsLoaded',
//            'sales_channel.product.partial_loaded' => 'onProductsLoaded',
        ];
    }

    public function modifyProductCriteria(SalesChannelProcessCriteriaEvent $event)
    {
        $event->getCriteria()->addAssociation('properties.media');
        $event->getCriteria()->addAssociation('options');
    }

    public function onProductsLoaded(SalesChannelEntityLoadedEvent $event)
    {
        if ($event->getSalesChannelContext()->hasState(self::SKIP_FAMILY_EXTENSION)) {
            return;
        }

        if ( count($event->getIds()) > 40 ) {
            return;
        }

        foreach ($event->getEntities() as $productEntity) {
            /** @var SalesChannelProductEntity $productEntity */
            $customFields = $productEntity->getCustomFields();

            $productFamily = $customFields['sition_family'] ?? null;
            $productDesign = $customFields['product_design'] ?? null;

            if (!$productFamily) {
                continue;
            }

            $productFamilyProducts = $this->getFamilyProducts($productFamily, $event->getSalesChannelContext());

            $productFamilyProducts->sort(function (SalesChannelProductEntity $a, SalesChannelProductEntity $b) use ($productDesign) {
                $aDesign = $a->getCustomFields()['product_design'] ?? null;
                $bDesign = $b->getCustomFields()['product_design'] ?? null;

                if ($aDesign === $productDesign && $bDesign !== $productDesign) {
                    return -1;
                }
                if ($bDesign === $productDesign && $aDesign !== $productDesign) {
                    return 1;
                }
                if (is_string($aDesign) && is_string($bDesign)) {
                    return strcmp($aDesign, $bDesign);
                }

                return 0;
            });

            $productEntity->addExtension('productFamily', $productFamilyProducts);
            $sortedChildren = [];
            foreach ($productFamilyProducts as $product) {
                foreach ($product->getChildren() as $child) {
                    $sortedChildren[$product->getId()][$child->getOptionIds()[0]] = $child->getId();
                }
            }
            $productEntity->addExtension('productFamilyChildren', new ArrayStruct($sortedChildren,''));
        }
    }

    private function getFamilyProducts(string $productFamily, SalesChannelContext $context): SalesChannelProductCollection
    {
        $criteria = new Criteria();
        $criteria->addAssociation('cover.media');
        $criteria->addAssociation('children.options');
        $criteria->addFilter(new EqualsFilter('parentId', null));
        $criteria->addFilter(new EqualsFilter('customFields.sition_family', $productFamily));
        $criteria->addFilter(new NotFilter(MultiFilter::CONNECTION_AND, [
            new EqualsFilter('customFields.product_design', null),
        ]));

        $salesChannelContext = clone $context;
        $salesChannelContext->addState(self::SKIP_FAMILY_EXTENSION);

        return $this->productRepository->search($criteria, $salesChannelContext)->getEntities();
    }
}
