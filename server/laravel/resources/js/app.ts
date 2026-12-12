import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h } from 'vue';
import RoastStudio from './Pages/RoastStudio.vue';
import './studio.css';
createInertiaApp({
  resolve: name => { if(name==='RoastStudio') return RoastStudio; throw new Error('Unknown page'); },
  setup({el,App,props,plugin}) {createApp({render:()=>h(App,props)}).use(plugin).mount(el);}
});
