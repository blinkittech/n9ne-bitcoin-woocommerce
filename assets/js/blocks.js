(function () {
    'use strict';
    const registry = window.wc && window.wc.wcBlocksRegistry;
    const settingsApi = window.wc && window.wc.wcSettings;
    if (!registry || !settingsApi) return;

    const settings = settingsApi.getSetting('n9ne_bitcoin_data', {});
    const element = window.wp && window.wp.element;
    const htmlEntities = window.wp && window.wp.htmlEntities;
    const decode = htmlEntities && htmlEntities.decodeEntities ? htmlEntities.decodeEntities : (value) => value;
    const title = decode(settings.title || 'Bitcoin');
    const description = decode(settings.description || 'Pay securely with Bitcoin.');

    registry.registerPaymentMethod({
        name: 'n9ne_bitcoin',
        label: element.createElement('span', null, title),
        content: element.createElement('div', null, description),
        edit: element.createElement('div', null, description),
        canMakePayment: () => true,
        ariaLabel: title,
        supports: { features: settings.supports || ['products'] }
    });
})();
