<?php

namespace AlviTheme\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Shopware\Storefront\Page\Product\ProductPageCriteriaEvent;

class ProductPageCriteriaEventSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        // Return the events to listen to as array like this:  <event to listen to> => <method to execute>
        return [
            ProductPageCriteriaEvent::class => 'onEvent'
        ];
    }

    public function onEvent(ProductPageCriteriaEvent $event): void
    {
        $event->getCriteria()->addAssociation('properties.media');
    }
}

