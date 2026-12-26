import { Controller } from '@hotwired/stimulus';

// Shows how many characters of the note text are left.
export default class extends Controller {
    static targets = ['field', 'output'];
    static values = { max: Number, text: String };

    connect() {
        this.update();
    }

    update() {
        const left = this.maxValue - Array.from(this.fieldTarget.value).length;
        this.outputTarget.textContent = this.textValue.replace('%count%', String(left));
    }
}
