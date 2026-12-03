/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/*
 * The page's module loader, as far as the widgets' sources use it.
 */

/**
 * Declares a module of the page's RequireJS: the loader resolves each dependency id and hands the modules to the
 * factory in the same order; the factory's answer is the module
 */
declare function define(dependencies: readonly string[], factory: (...modules: never[]) => unknown): void;
