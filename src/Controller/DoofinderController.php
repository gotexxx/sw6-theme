<?php

namespace AlviTheme\Controller;

use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['storefront']])]
#[Package('storefront')]
class DoofinderController extends StorefrontController
{
    /**
     * @param SalesChannelRepository $categoryRepository
     */
    public function __construct(
        protected readonly SalesChannelRepository $categoryRepository,
    )
    {
    }

    #[Route(path: '/feed/categories.xml', name: 'feed.doofinder.categories', options: ['seo' => false], methods: ['GET'])]
    public function getCategories(Request $request, RequestDataBag $dataBag, SalesChannelContext $context)
    {
        $criteria = new Criteria();

        $criteria->addAssociation('media');

        $criteria->addFilter(new EqualsFilter('active', true));
        $criteria->addFilter(new RangeFilter('level', [
            RangeFilter::GT => 1
        ]));

        $categories = $this->categoryRepository->search($criteria, $context);

        $response = $this->renderStorefront('storefront/feed/categories.xml.twig', [
            'categories' => $categories
        ]);
        $response->headers->set('Content-Type', 'text/xml');

        return $response;
    }
}
