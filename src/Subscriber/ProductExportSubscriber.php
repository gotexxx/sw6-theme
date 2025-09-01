<?php declare(strict_types=1);

namespace AlviTheme\Subscriber;

use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Category\Service\NavigationLoader;
use Shopware\Core\Content\Category\Tree\Tree;
use Shopware\Core\Content\Product\Aggregate\ProductVisibility\ProductVisibilityDefinition;
use Shopware\Core\Content\Product\SalesChannel\ProductAvailableFilter;
use Shopware\Core\Content\ProductExport\Event\ProductExportProductCriteriaEvent;
use Shopware\Core\Content\ProductExport\Event\ProductExportRenderBodyContextEvent;
use Shopware\Core\Content\ProductExport\ProductExportEntity;
use Shopware\Core\Content\ProductStream\Service\ProductStreamBuilder;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ProductExportSubscriber implements EventSubscriberInterface
{
    protected NavigationLoader $navigationLoader;

    protected ProductStreamBuilder $productStreamBuilder;

    protected EntityRepository $categoryRepository;

    protected Connection $connection;

    protected SalesChannelRepository $salesChannelRepository;

    protected ?Tree $categoryTree = null;

    protected array $productStreamCategories = [];
    protected array $productNumberIdMapping = [];

    protected bool $usesProductGroupIdExtension = false;
    protected bool $usesProductCategoriesExtension = false;

    protected bool $runOnCriteriaEvent = false;

    public function __construct(NavigationLoader $navigationLoader, ProductStreamBuilder $productStreamBuilder, EntityRepository $categoryRepository, Connection $connection, SalesChannelRepository $salesChannelRepository)
    {
        $this->navigationLoader       = $navigationLoader;
        $this->productStreamBuilder   = $productStreamBuilder;
        $this->categoryRepository     = $categoryRepository;
        $this->connection             = $connection;
        $this->salesChannelRepository = $salesChannelRepository;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ProductExportProductCriteriaEvent::class   => 'onProductExportCriteriaEvent',
            ProductExportRenderBodyContextEvent::class => 'onProductExportRenderBodyContextEvent'
        ];
    }

    public function onProductExportCriteriaEvent(ProductExportProductCriteriaEvent $event): void
    {
        $criteria      = $event->getCriteria();
        $productExport = $event->getProductExport();
        $context       = $event->getSalesChannelContext();

        $this->usesProductCategoriesExtension = $this->usesProductCategoriesExtension($productExport);
        $this->usesProductGroupIdExtension    = $this->usesProductGroupIdExtension($productExport);

        if ($this->usesProductCategoriesExtension || $this->usesProductGroupIdExtension) {

            $this->raiseMemoryLimit();

            if ($this->usesProductCategoriesExtension) {
                $this->addProductCategoriesData($criteria, $context);
            }

            if ($this->usesProductGroupIdExtension) {
                $this->addProductGroupIdData();
            }
        }

        $this->runOnCriteriaEvent = true;
    }

    protected function addProductGroupIdData(): void
    {
        $this->productNumberIdMapping = $this->getProductNumberIdMapping();
    }

    protected function addProductCategoriesData(Criteria $criteria, SalesChannelContext $context): void
    {
        if (!$criteria->hasAssociation('categories')) {
            $criteria->addAssociation('categories');
        }

        if ($context->getSalesChannel()) {

            $navigationCategoryId = $context->getSalesChannel()->getNavigationCategoryId();
            $this->categoryTree   = $this->navigationLoader->load($navigationCategoryId, $context, $navigationCategoryId, 10);
            $this->buildProductStreamCategories($context);
        }
    }

    protected function buildProductStreamCategories(SalesChannelContext $context)
    {
        foreach ($this->getCategoriesHavingStreams($context->getContext()) as $category)
        {
            foreach ($this->getProductIdsInStream($category, $context) as $productId)
            {
                if (!array_key_exists($productId, $this->productStreamCategories)) {
                    $this->productStreamCategories[$productId] = [];
                }

                $this->productStreamCategories[$productId][] = $category->getId();
            }
        }
    }

    public function onProductExportRenderBodyContextEvent(ProductExportRenderBodyContextEvent $event): void
    {
        $context = $event->getContext();

        if ($this->runOnCriteriaEvent) {

            if ($this->usesProductGroupIdExtension) {
                $context['groupIds'] = $this->productNumberIdMapping ?: [];
            }

            if ($this->usesProductCategoriesExtension) {
                $context['categoryTree']            = $this->categoryTree ?: null;
                $context['productStreamCategories'] = $this->productStreamCategories ?: [];
            }
        }
        else {

            if (!array_key_exists('groupIds', $context)) {
                $context['groupIds'] = [];
            }

            if (!array_key_exists('categoryTree', $context)) {
                $context['categoryTree'] = null;
            }

            if (!array_key_exists('productStreamCategories', $context)) {
                $context['productStreamCategories'] = [];
            }
        }


        $event->setContext($context);
    }

    protected function getProductIdsInStream(CategoryEntity $category, SalesChannelContext $salesChannelContext): array
    {
        if (is_null($category->getProductStreamId())) {
            return [];
        }

        try {

            $filters = $this->productStreamBuilder->buildFilters($category->getProductStreamId(), $salesChannelContext->getContext());

            $criteria = new Criteria();
            $criteria->addFilter(...$filters);

            $criteria->addFilter(
                new ProductAvailableFilter($salesChannelContext->getSalesChannel()->getId(), ProductVisibilityDefinition::VISIBILITY_ALL)
            );

            return $this->salesChannelRepository->searchIds($criteria, $salesChannelContext)->getIds();
        }
        catch (\Exception $exception) {
        }

        return [];
    }

    protected function getCategoriesHavingStreams(Context $context)
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('productAssignmentType', CategoryDefinition::PRODUCT_ASSIGNMENT_TYPE_PRODUCT_STREAM));

        return $this->categoryRepository->search($criteria, $context)->getEntities();
    }

    protected function usesProductCategoriesExtension(ProductExportEntity $productExport): bool
    {
        return strpos($productExport->getBodyTemplate(), 'productCategories') !== false;
    }

    protected function usesProductGroupIdExtension(ProductExportEntity $productExport): bool
    {
        return strpos($productExport->getBodyTemplate(), 'productGroupId') !== false;
    }

    protected function getProductNumberIdMapping(): array
    {
        return $this->connection->fetchAllKeyValue("SELECT lower(hex(id)), product_number from product");
    }

    protected function raiseMemoryLimit()
    {
        ini_set('memory_limit', '5G');
    }
}