export default function passwordInput() {
    return {
        visible: false,
        timer: null,
        hold() {
            if (this.timer !== null) return;
            this.timer = window.setTimeout(() => { this.visible = true; }, 300);
        },
        move(event) {
            const bounds = event.currentTarget.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right ||
                event.clientY < bounds.top || event.clientY > bounds.bottom) this.hide();
        },
        hide() {
            window.clearTimeout(this.timer);
            this.timer = null;
            this.visible = false;
        },
        destroy() { this.hide(); },
    };
}
