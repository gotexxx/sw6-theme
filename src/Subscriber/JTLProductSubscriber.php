<?php

declare(strict_types=1);

namespace AlviTheme\Subscriber;

use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\PriceCollection;
use Shopware\Core\Content\Product\Events\ProductIndexerEvent;
use Shopware\Core\Content\Product\ProductEvents;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelEntityLoadedEvent;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class JTLProductSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly SalesChannelRepository $productRepository,
    ) {
    }

    /**
     * @return string[]
     */
    public static function getSubscribedEvents(): array
    {
        // Return the events to listen to as array like this:  <event to listen to> => <method to execute>
        return [
            'sales_channel.'.ProductEvents::PRODUCT_LOADED_EVENT => 'onProductsLoaded',
            //            ProductIndexerEvent::class => 'onProductIndexerEvent',
        ];
    }

    public function onProductsLoaded(SalesChannelEntityLoadedEvent $event): void
    {
        /** @var SalesChannelProductEntity $productEntity */
        foreach ($event->getEntities() as $productEntity) {
            $variantListingConfig = $productEntity->getVariantListingConfig();
            $variantListingConfig?->assign([
                'displayParent' => true,
                'mainVariantId' => null,
            ]);

            if ($productEntity->getChildCount() > 0) {
                $cheapest = $productEntity->getCalculatedCheapestPrice();

                $calculatedPrice = new CalculatedPrice(
                    $cheapest->getUnitPrice(),
                    $cheapest->getTotalPrice(),
                    $cheapest->getCalculatedTaxes(),
                    $cheapest->getTaxRules(),
                    $cheapest->getQuantity(),
                    $cheapest->getReferencePrice(),
                    $cheapest->getListPrice(),
                    $cheapest->getRegulationPrice(),
                );

                $productEntity->setCalculatedPrice($calculatedPrice);
                $productEntity->setCalculatedPrices(new PriceCollection([$calculatedPrice]));
            }
        }
    }

    public function onProductIndexerEvent(ProductIndexerEvent $event)
    {
    }
}
