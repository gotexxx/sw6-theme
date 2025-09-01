import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'ueber-uns-tabs',
    label: 'sw-cms.blocks.form.ueber-uns-tabs.label',
    category: 'form',
    component: 'sw-cms-block-ueber-uns-tabs',
    previewComponent: 'sw-cms-preview-ueber-uns-tabs',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: '20px',
        marginRight: '20px',
        sizingMode: 'boxed'
    },
    slots: {
        content: 'ueber-uns-tabs'
    }
});