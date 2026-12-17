const swup = new Swup(
    {
        containers: ['#swup'],
        cache: false,
        ignoreVisit: (url, { el, event } = {}) => el?.closest('[data-no-swup]'),
        // plugins: [
        //     new SwupHeadPlugin()
        // ],
        native: true,
    }
);

swup.hooks.on('page:view', (visit) => {
    console.log('New page: ', visit);
});