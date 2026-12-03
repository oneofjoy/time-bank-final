import { readFileSync, writeFileSync } from 'node:fs';

const root = new URL('../', import.meta.url);
const index = readFileSync(new URL('index.html', root), 'utf8');
const components = Object.fromEntries(
  Array.from(index.matchAll(/<template data-include="([^"]+)"><\/template>/g), ([, path]) => [
    path,
    readFileSync(new URL(path, root), 'utf8').replaceAll('\r\n', '\n'),
  ]),
);

if (Object.keys(components).length === 0) {
  throw new Error('No component templates found in index.html.');
}

const output = new URL('local-components.js', import.meta.url);
const generated = [
  '// Edit the HTML fragments and regenerate this file with node js/build-local-components.mjs.',
  `window.timeBankLocalComponents = ${JSON.stringify(components, null, 2)};`,
  '',
].join('\n');

if (process.argv.includes('--check')) {
  if (readFileSync(output, 'utf8').replaceAll('\r\n', '\n') !== generated) {
    console.error('Run node js/build-local-components.mjs to update the local components.');
    process.exitCode = 1;
  }
} else {
  writeFileSync(output, generated, 'utf8');
}
