import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['slide', 'controls', 'position'];
    static values = { index: Number };

    connect() {
        if (this.hasControlsTarget) {
            this.controlsTarget.hidden = false;
            this.show(this.indexValue);
        }
    }

    previous() {
        this.show(this.indexValue - 1);
    }

    next() {
        this.show(this.indexValue + 1);
    }

    show(index) {
        const total = this.slideTargets.length;
        this.indexValue = (index + total) % total;

        this.slideTargets.forEach((slide, position) => {
            slide.hidden = position !== this.indexValue;
        });

        this.positionTarget.textContent = `${this.indexValue + 1} / ${total}`;
    }
}
