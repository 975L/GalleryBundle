/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Preloads previous and next media with new Image() so navigation shows no blank
export default class extends Controller {
    connect() {
        this.preload(this.element.dataset.previousUrl);
        this.preload(this.element.dataset.nextUrl);
    }

    preload(url) {
        if (url) {
            new Image().src = url;
        }
    }
}
