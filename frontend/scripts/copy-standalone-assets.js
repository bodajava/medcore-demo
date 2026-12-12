// eslint-disable-next-line @typescript-eslint/no-require-imports
const fs = require('fs');
// eslint-disable-next-line @typescript-eslint/no-require-imports
const path = require('path');

function copyDir(src, dest) {
  if (!fs.existsSync(src)) return;
  fs.rmSync(dest, { recursive: true, force: true });
  fs.mkdirSync(dest, { recursive: true });
  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    const srcPath = path.join(src, entry.name);
    const destPath = path.join(dest, entry.name);
    if (entry.isDirectory()) {
      copyDir(srcPath, destPath);
    } else {
      fs.mkdirSync(path.dirname(destPath), { recursive: true });
      fs.copyFileSync(srcPath, destPath);
    }
  }
}

const standaloneDir = path.join(process.cwd(), '.next', 'standalone');
if (process.env.VERCEL || !fs.existsSync(standaloneDir)) {
  process.exit(0);
}

copyDir(path.join(process.cwd(), '.next', 'static'), path.join(standaloneDir, '.next', 'static'));
copyDir(path.join(process.cwd(), 'public'), path.join(standaloneDir, 'public'));
