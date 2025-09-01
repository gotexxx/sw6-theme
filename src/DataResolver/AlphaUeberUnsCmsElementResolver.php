<?php declare(strict_types=1);

namespace AlviTheme\DataResolver;

use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotCollection;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Cms\CmsPageCollection;
use Shopware\Core\Content\Cms\CmsPageEntity;
use Shopware\Core\Content\Cms\CmsPageDefinition;
use Shopware\Core\Content\Cms\DataResolver\CmsSlotsDataResolver;
use Shopware\Core\Content\Cms\DataResolver\CriteriaCollection;
use Shopware\Core\Content\Cms\DataResolver\Element\AbstractCmsElementResolver;
use Shopware\Core\Content\Cms\DataResolver\Element\CmsElementResolverInterface;
use Shopware\Core\Content\Cms\DataResolver\Element\ElementDataCollection;
use Shopware\Core\Content\Cms\DataResolver\ResolverContext\ResolverContext;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\SalesChannel\Entity\SalesChannelRepository;
use Shopware\Core\Framework\Extensions\ExtensionDispatcher;
use function Symfony\Component\Translation\t;

class AlphaUeberUnsCmsElementResolver extends AbstractCmsElementResolver
{
    /*
     *
     * */
    /**
     * @var array<string, CmsElementResolverInterface>
     */
    private ?array $resolvers = null;

    /**
     * @var array<string, SalesChannelRepository>
     */
    private ?array $repositories = null;

    /**
     * @param iterable<CmsElementResolverInterface> $resolvers
     * @param array<string, SalesChannelRepository> $repositories
     * @internal
     *
     */
    public function __construct(
        iterable                                    $resolvers,
        array                                       $repositories,
        private readonly DefinitionInstanceRegistry $definitionRegistry,
        private readonly ExtensionDispatcher        $extensions
    )
    {
        foreach ($repositories as $entityName => $repository) {
            $this->repositories[$entityName] = $repository;
        }

        foreach ($resolvers as $resolver) {
            $this->resolvers[$resolver->getType()] = $resolver;
        }
    }

    public function getType(): string
    {
        return 'ueber-uns-tabs';
    }

    public function collect(CmsSlotEntity $slot, ResolverContext $resolverContext): ?CriteriaCollection
    {
        $config = $slot->getFieldConfig();
        $ids = $config->get('pageIds')->getValue();

        $criteria = new Criteria($ids);
        $criteria->addAssociation('sections.blocks.slots');

        $criteriaCollection = new CriteriaCollection();
        $criteriaCollection->add('ueber_uns_tabs_' . $slot->getUniqueIdentifier(), CmsPageDefinition::class, $criteria);

        return $criteriaCollection;
    }

    public function enrich(CmsSlotEntity $slot, ResolverContext $resolverContext, ElementDataCollection $result): void
    {
        $pageCollection = new CmsPageCollection();
        $slot->setData($pageCollection);

        $slotCollection = new CmsSlotCollection();

        $pages = $result->get('ueber_uns_tabs_' . $slot->getUniqueIdentifier())->getElements();
        foreach ($pages as $page) {
            foreach ($page->getSections() as $section) {
                foreach ($section->getBlocks() as $block) {
                    foreach ($block->getSlots() as $slot) {
                        $slotCollection->add($slot);
                    }
                }
            }
            $pageCollection->add($page);
        }

        $slotDataResolver = new CmsSlotsDataResolver($this->resolvers, $this->repositories, $this->definitionRegistry, $this->extensions);
        $slotDataResolver->resolve($slotCollection, $resolverContext);
    }
}