import Alpine from 'alpinejs'

window.Alpine = Alpine

Alpine.data('sidebar', () => ({
    open: false,

    init() {
        this.$watch('open', (value) => {
            if (value) {
                document.body.style.overflow = 'hidden'
            } else {
                document.body.style.overflow = ''
            }
        })
    },

    toggle(event) {
        if (event) event.stopPropagation()
        this.open = !this.open
    },

    close() {
        this.open = false
    }
}))

Alpine.start()