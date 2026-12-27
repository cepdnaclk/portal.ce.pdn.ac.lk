import AutoAnimate from '@marcreichel/alpine-auto-animate'

// Livewire ships and starts Alpine itself; a second copy breaks the page.
document.addEventListener('alpine:init', () =>
    window.Alpine.plugin(AutoAnimate)
)

window.$ = window.jQuery = require('jquery')
window.Swal = require('sweetalert2')

// CoreUI
require('@coreui/coreui')

// Boilerplate
require('../plugins')
