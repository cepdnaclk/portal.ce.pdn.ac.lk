// require('../bootstrap');

import { createApp } from 'vue'
import ExampleComponent from './components/ExampleComponent.vue'

// Vue mounts on its own component tags only. Mounting on #app would compile
// server-rendered HTML as a template: Livewire markup breaks, and any {{ }} in
// page content runs as code. Keep this above the plugins, which can throw.
document
    .querySelectorAll('example-component')
    .forEach((el) => createApp(ExampleComponent).mount(el))

require('../plugins')
