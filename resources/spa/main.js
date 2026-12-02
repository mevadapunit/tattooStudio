import './styles/app.css';
import { createApp } from 'vue';
import App from './App.vue';
import { router } from './router';
import { asset } from './lib/utils';

// Missing uploads (legacy files not copied over) show a neutral placeholder instead of a broken icon.
document.addEventListener(
    'error',
    (e) => {
        const t = e.target;
        if (t && t.tagName === 'IMG' && !t.dataset.fallback) {
            t.dataset.fallback = '1';
            t.removeAttribute('srcset');
            t.removeAttribute('sizes');
            t.src = asset('placeholder-image.svg');
        }
    },
    true,
);

createApp(App).use(router).mount('#app');
