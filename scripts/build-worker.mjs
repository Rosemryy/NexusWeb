import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');

function renderBlade(viewName) {
  const layoutPath = path.join(ROOT, 'resources', 'views', 'layouts', 'app.blade.php');
  const viewPath = path.join(ROOT, 'resources', 'views', `${viewName}.blade.php`);
  let layout = fs.readFileSync(layoutPath, 'utf8');
  const view = fs.readFileSync(viewPath, 'utf8');

  const sections = {};
  for (const m of view.matchAll(/@section\('([^']+)',\s*'([^']*)'\)/g)) {
    sections[m[1]] = m[2];
  }
  for (const m of view.matchAll(/@section\('([^']+)'\)\s*([\s\S]*?)@endsection/g)) {
    sections[m[1]] = m[2].trim();
  }

  return layout.replace(/@yield\('([^']+)'(?:,\s*'([^']*)')?\)/g, (_, key, fallback = '') => {
    return sections[key] ?? fallback;
  });
}

const landingHtml = renderBlade('landing');
const dashboardHtml = renderBlade('dashboard');

const outPath = path.join(ROOT, 'worker', 'generated-views.js');
fs.mkdirSync(path.dirname(outPath), { recursive: true });
fs.writeFileSync(
  outPath,
  `// Auto-generated from resources/views/*.blade.php by scripts/build-worker.mjs\nexport const LANDING_HTML = ${JSON.stringify(landingHtml)};\nexport const DASHBOARD_HTML = ${JSON.stringify(dashboardHtml)};\n`,
  'utf8'
);

console.log('Generated worker/generated-views.js from Blade templates.');
