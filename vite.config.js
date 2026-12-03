import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/workspace.css', 'resources/js/workspace.js', 'resources/js/auth.js'],
      refresh: ['resources/views/**'],
    }),
    tailwindcss(),
  ],
});
