import ListingSortingPlugin from 'src/plugin/listing/listing-sorting.plugin';

export default class AlviListingSortingPlugin extends ListingSortingPlugin {
    afterContentChange() {
        //this.listing.deregisterFilter(this);
    }
}