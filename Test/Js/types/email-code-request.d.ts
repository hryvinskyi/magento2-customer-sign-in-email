/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * The type surface of the sign-in page's email code request, under the module id the page's RequireJS loads it by.
 */

declare module 'Hryvinskyi_CustomerSignInEmail/js/email-code-request' {
    /** What the template hands the widget: the sign-in form's email field, whose address the request carries */
    export interface RequestConfig {
        readonly addressSelector: string;
    }

    /**
     * What `x-magento-init` starts on the request form: called with the template's config and the form. `mount` does
     * the same; both throw when the config lacks the address field's selector.
     */
    export interface EmailCodeRequest {
        (config: unknown, form: HTMLFormElement): void;

        /**
         * Each time the form is submitted, copies into its address field what the email field holds at that moment,
         * or nothing when the page has no such field. A form the widget was started on before is left as it is.
         */
        mount(config: unknown, form: Element): void;
    }
}
