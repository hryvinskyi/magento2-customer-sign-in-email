/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The sign-in page's code request form, which the "Email me a sign-in code" button submits from inside the sign-in
 * form. Each time the form is submitted, its address field gets what the sign-in form's email field holds at that
 * moment, or nothing when the page has no such field (the request then leads to the page that asks for an address).
 * A form the widget was started on before is left as it is.
 *
 * `x-magento-init` starts the widget on the request form with the template's config.
 */
define([], function () {
    'use strict';

    /** The forms the widget was started on */
    const held = new WeakSet();

    /**
     * @param {unknown} config
     * @returns {import('Hryvinskyi_CustomerSignInEmail/js/email-code-request').RequestConfig}
     */
    function read(config) {
        const selector = typeof config === 'object' && config !== null && 'addressSelector' in config
            ? config.addressSelector
            : undefined;
        if (typeof selector !== 'string' || selector === '') {
            throw new TypeError('The email code request\'s config needs the text addressSelector');
        }

        return Object.freeze({ addressSelector: selector });
    }

    /**
     * The value a form field holds, or an empty text for an element that holds none
     *
     * @param {Element | null} field
     * @returns {string}
     */
    function valueOf(field) {
        return field !== null && 'value' in field && typeof field.value === 'string' ? field.value : '';
    }

    /**
     * @param {unknown} rawConfig
     * @param {Element} form
     * @returns {void}
     */
    function mount(rawConfig, form) {
        const config = read(rawConfig);
        const address = form.querySelector('[data-role="address"]');
        if (held.has(form) || address === null || !('value' in address)) {
            return;
        }
        held.add(form);
        form.addEventListener('submit', function () {
            address.value = valueOf(form.ownerDocument.querySelector(config.addressSelector));
        });
    }

    /**
     * @param {unknown} config
     * @param {HTMLFormElement} form
     * @returns {void}
     */
    function start(config, form) {
        mount(config, form);
    }

    /** @type {import('Hryvinskyi_CustomerSignInEmail/js/email-code-request').EmailCodeRequest} */
    const widget = Object.assign(start, { mount: mount });

    return widget;
});
