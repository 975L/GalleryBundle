/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Blocks context menu save and drag as a deterrent only, real protection being what resolution is served
export default class extends Controller {
    // Declared on the container, so a whole grid is covered by one controller
    block(event) {
        event.preventDefault();
    }
}
