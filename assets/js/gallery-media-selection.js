/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
import { Controller } from "@hotwired/stimulus";

// Keeps action buttons disabled until a box is checked, EasyAdmin's modal handling the confirmation
export default class extends Controller {
    static targets = ["checkbox", "toggle", "submit", "moveTarget", "moveSubmit", "newCategory"];

    // Also run on connect: a browser restoring the checked boxes on a back-navigation would otherwise leave the buttons disabled over a live selection
    connect() {
        this.update();
    }

    update() {
        const checked = this.checkboxTargets.filter((checkbox) => checkbox.checked);

        for (const submit of this.submitTargets) {
            submit.disabled = 0 === checked.length;
        }

        this.updateMove(checked.length);

        // Indeterminate on a partial selection: a "select all" box left unchecked over 8 medias out of 10 reads as "nothing selected"
        if (this.hasToggleTarget) {
            this.toggleTarget.checked = checked.length > 0 && checked.length === this.checkboxTargets.length;
            this.toggleTarget.indeterminate = checked.length > 0 && checked.length < this.checkboxTargets.length;
        }
    }

    // The move waits for a chosen destination; the "new gallery" entry reveals a title box also required
    updateMove(checked) {
        if (!this.hasMoveTargetTarget) {
            return;
        }

        const target = this.moveTargetTarget.value;
        const creating = "new" === target;

        this.newCategoryTarget.classList.toggle("d-none", !creating);
        this.moveSubmitTarget.disabled = 0 === checked || "" === target || (creating && "" === this.newCategoryTarget.value.trim());
    }

    // Enter in a toolbar text box triggers its own group's button, not the form's first submit
    submitOwn(event) {
        event.preventDefault();

        const submit = event.currentTarget.closest("div")?.querySelector("button[type='submit']");
        if (submit && !submit.disabled) {
            submit.click();
        }
    }

    toggleAll() {
        for (const checkbox of this.checkboxTargets) {
            checkbox.checked = this.toggleTarget.checked;
        }

        this.update();
    }
}
