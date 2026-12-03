import { copyFileSync, lstatSync, mkdirSync, readdirSync, readFileSync, realpathSync } from 'node:fs';
import { dirname, join, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = realpathSync(fileURLToPath(new URL('../', import.meta.url)));
const argument = process.argv[2];
if (!argument || process.argv.length !== 3) {
  throw new Error('Pass a new staging directory: npm run package:production -- <destination>');
}

const requested = resolve(argument);
const destination = join(realpathSync(dirname(requested)), requested.split(sep).at(-1));
const landing = join(root, 'public/landing/index.html');
const manifest = join(root, 'public/build/manifest.json');
if (!readFileSync(landing, 'utf8').includes('rel="canonical"') || !readFileSync(manifest, 'utf8').includes('resources/css/workspace.css')) {
  throw new Error('Run the full production build with TIMEBANK_SITE_ORIGIN set first.');
}

const sources = [
  'app', 'artisan', 'bootstrap/app.php', 'bootstrap/providers.php', 'config', 'routes',
  'composer.json', 'composer.lock', '.env.production.example',
  'database/migrations', 'database/seeders/DatabaseSeeder.php', 'database/seeders/SkillCategorySeeder.php',
  'resources/views', 'public/index.php', 'public/.htaccess', 'public/robots.txt', 'public/sitemap.xml',
  'public/build', 'public/landing',
];

function collect(relativePath) {
  const path = join(root, relativePath);
  const entry = lstatSync(path);
  if (entry.isDirectory() && !entry.isSymbolicLink()) {
    return readdirSync(path).filter(name => !name.startsWith('.') && name !== 'hot')
      .flatMap(name => collect(join(relativePath, name)));
  }
  if (!entry.isFile() || entry.isSymbolicLink() || realpathSync(path) !== path) {
    throw new Error('Invalid package source: ' + relativePath);
  }
  return [relativePath];
}

const files = sources.flatMap(collect);
mkdirSync(destination);
for (const relativePath of files) {
  const target = join(destination, relativePath);
  mkdirSync(dirname(target), { recursive: true });
  copyFileSync(join(root, relativePath), target);
}
for (const directory of [
  'bootstrap/cache', 'storage/app/private', 'storage/app/public', 'storage/framework/cache/data',
  'storage/framework/sessions', 'storage/framework/views', 'storage/logs',
]) {
  mkdirSync(join(destination, directory), { recursive: true });
}

const bytes = files.reduce((total, relativePath) => total + lstatSync(join(destination, relativePath)).size, 0);
console.log('Staged ' + files.length + ' files (' + bytes + ' bytes) to ' + destination);
console.log('Install Composer production dependencies inside this directory.');
