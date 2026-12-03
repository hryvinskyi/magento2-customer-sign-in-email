/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The sign-in page's "Email me a sign-in code": its button submits a small form of its own, outside the sign-in form,
 * and that form carries the address typed into the sign-in form's email field.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { Window } from 'happy-dom';
import { asDom, loadModule } from './load-module.mjs';

const CONFIG = Object.freeze({ addressSelector: '#email' });
const REQUEST_FORM = '<form id="request" method="post" action="https://shop.example/customersignin/email/request/">'
    + '<input type="hidden" name="form_key" value="key">'
    + '<input type="hidden" name="login[username]" data-role="address" value="">'
    + '</form>';

/**
 * @param {Document} document
 * @param {string} selector
 * @returns {HTMLInputElement}
 */
function input(document, selector) {
    const found = document.querySelector(selector);
    if (found === null) {
        throw new Error('The page has no ' + selector);
    }

    return /** @type {HTMLInputElement} */ (found);
}

/**
 * The sign-in page with the request form after it, its widget started
 *
 * @param {string} signInForm
 * @returns {{ document: Document, submit: () => void, address: HTMLInputElement }}
 */
function signInPage(signInForm) {
    const window = new Window({ url: 'https://shop.example/customer/account/login/' });
    window.document.body.innerHTML = signInForm + REQUEST_FORM;
    /** @type {Document} */
    const document = asDom(window.document);
    const request = document.querySelector('#request');
    if (request === null) {
        throw new Error('The page has no request form');
    }
    const widget = /** @type {import('Hryvinskyi_CustomerSignInEmail/js/email-code-request').EmailCodeRequest} */ (
        loadModule('Hryvinskyi_CustomerSignInEmail/js/email-code-request')
    );
    widget.mount(CONFIG, request);

    return {
        document: document,
        submit: () => {
            request.dispatchEvent(asDom(new window.Event('submit', { cancelable: true })));
        },
        address: input(document, '[data-role="address"]')
    };
}

test('each submit carries the address the email field holds at that moment', () => {
    const page = signInPage('<form id="login-form"><input id="email" type="email"></form>');
    const email = input(page.document, '#email');

    email.value = 'ann@example.com';
    page.submit();
    const first = page.address.value;
    email.value = 'bob@example.com';
    page.submit();

    assert.deepEqual([first, page.address.value], ['ann@example.com', 'bob@example.com']);
});

test('on a page without the email field the request carries no address', () => {
    const page = signInPage('<form id="login-form"></form>');
    page.address.value = 'left@example.com';

    page.submit();

    assert.equal(page.address.value, '');
});
