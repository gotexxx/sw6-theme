import './component';
import './config';
import './preview';

Shopware.Service('cmsService').registerCmsElement({
    name: 'ueber-uns-tabs',
    label: 'sw-cms.elements.ueber-uns-tabs.label',
    component: 'sw-cms-el-component-ueber-uns-tabs',
    configComponent: 'sw-cms-el-config-ueber-uns-tabs',
    previewComponent: 'sw-cms-el-preview-ueber-uns-tabs',
    defaultConfig: {
        pageIds: {
            source: 'static',
            value: null
        }
    },
    defaultData: {}
});