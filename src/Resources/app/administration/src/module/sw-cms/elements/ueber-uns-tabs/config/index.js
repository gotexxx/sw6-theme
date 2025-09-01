import template from './sw-cms-el-config-ueber-uns-tabs.html.twig';
import './sw-cms-el-config-ueber-uns-tabs.scss';

const {Component, Mixin} = Shopware;
const {EntityCollection, Criteria} = Shopware.Data;

let initialLoad = true;

Component.register('sw-cms-el-config-ueber-uns-tabs', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('cms-element')
    ],

    data() {
        return {
            pageCollection: []
        }
    },

    created() {
        this.createdComponent();
    },

    computed: {
        pageIds: {
            get() {
                return this.element.config.pageIds.value;
            },
            set(ids) {
                this.element.config.pageIds.value = ids;
            }
        },
        pageTypeCriteria() {
            const criteria = new Criteria();
            return criteria;
        },
        pageRepository() {
            return this.repositoryFactory.create('cms_page');
        },
    },

    methods: {
        createdComponent() {
            if (initialLoad) {
                this.initElementConfig('ueber-uns-tabs');
                initialLoad = false;
            }
            if (!this.element.config.pageIds.value) {
                this.pageCollection = new EntityCollection(
                    this.pageRepository.route,
                    this.pageRepository.entityName,
                    {...Shopware.Context.api}
                );
                return
            }
            if (this.element.config.pageIds.value.length == 0) {
                return;
            }
            const criteria = new Criteria();
            criteria.setIds(this.element.config.pageIds.value)
            this.pageRepository.search(criteria).then((result) => {
                this.pageCollection = result
            })
        },
        setIds(pageCollection) {
            this.pageCollection = pageCollection
            this.pageIds = pageCollection.getIds();
            this.$emit('element-update', this.element);
        }
    },
});