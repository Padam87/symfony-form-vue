import {defineConfig} from 'vitest/config';
import vue from '@vitejs/plugin-vue';

// the development build of Vue (its warnings are checked), also when NODE_ENV is production (eg. in a container)
process.env.NODE_ENV = 'test';

export default defineConfig({
    plugins: [vue()],
    test: {
        environment: 'happy-dom',
        include: ['tests/**/*.test.js'],
    },
});
