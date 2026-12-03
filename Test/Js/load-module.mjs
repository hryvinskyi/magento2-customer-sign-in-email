/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * Loads this module's storefront scripts the way RequireJS runs them: each file is called as a function of a
 * `define` that resolves the module ids it asks for from this module's scripts, and keeps what the factory returns.
 * Every load starts from nothing, so a module's own state (the roots a widget holds) is the test's alone. The files
 * run in the test's realm and see no `window`, `document` or `navigator`.
 */
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

/** The module id prefix of this module's scripts, and where they are from this directory */
const PREFIX = 'Hryvinskyi_CustomerSignInEmail/js/';
const DIRECTORY = '../../view/frontend/web/js/';

/**
 * @param {string} id
 * @param {Map<string, unknown>} loaded
 * @returns {unknown}
 */
function load(id, loaded) {
    if (loaded.has(id)) {
        return loaded.get(id);
    }
    if (!id.startsWith(PREFIX)) {
        throw new Error('The tests know no module ' + id);
    }
    const file = fileURLToPath(new URL(DIRECTORY + id.slice(PREFIX.length) + '.js', import.meta.url));
    /** @type {unknown[]} */
    const exported = [];
    /**
     * @param {readonly string[]} dependencies
     * @param {(...modules: unknown[]) => unknown} factory
     */
    const define = (dependencies, factory) => {
        exported.push(factory(...dependencies.map((dependency) => load(dependency, loaded))));
    };
    vm.compileFunction(readFileSync(file, 'utf8'), ['define'], { filename: file })(define);
    if (exported.length !== 1) {
        throw new Error(file + ' must define one module; it defined ' + exported.length);
    }
    loaded.set(id, exported[0]);

    return exported[0];
}

/**
 * A module and everything it asks for, loaded afresh
 *
 * @param {string} id
 * @returns {unknown}
 */
export function loadModule(id) {
    return load(id, new Map());
}

/**
 * A value of happy-dom under the DOM type the widgets are written against
 *
 * happy-dom's types are its own; the widgets use no more of its document than happy-dom implements.
 *
 * @template T
 * @param {unknown} value
 * @returns {T}
 */
export function asDom(value) {
    return /** @type {T} */ (value);
}
