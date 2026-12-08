wp.blocks.registerBlockType('ocd/shop-details', {
    title: 'Coffee Shop Details',
    icon: 'store',
    category: 'widgets',
    edit: () => wp.element.createElement('div', null, 'Coffee shop details (address, website, directions, hours) show here on the front end.'),
    save: () => null
});
