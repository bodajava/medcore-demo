/* eslint-disable @typescript-eslint/no-require-imports */
const sharp = require('sharp');
const path = require('path');
const fs = require('fs');

async function generateIcons() {
  const iconsDir = path.join(__dirname, '..', 'public', 'icons');
  const svgPath = path.join(iconsDir, 'icon.svg');
  const maskableSvgPath = path.join(iconsDir, 'icon-maskable.svg');

  const svgBuffer = fs.readFileSync(svgPath);
  const maskableBuffer = fs.readFileSync(maskableSvgPath);

  const sizes = [192, 512];
  for (const size of sizes) {
    await sharp(svgBuffer)
      .resize(size, size)
      .png()
      .toFile(path.join(iconsDir, `icon-${size}.png`));
    console.log(`Generated icon-${size}.png`);

    await sharp(maskableBuffer)
      .resize(size, size)
      .png()
      .toFile(path.join(iconsDir, `icon-maskable-${size}.png`));
    console.log(`Generated icon-maskable-${size}.png`);
  }

  // Apple touch icon (180x180)
  await sharp(svgBuffer)
    .resize(180, 180)
    .png()
    .toFile(path.join(iconsDir, 'apple-touch-icon.png'));
  console.log('Generated apple-touch-icon.png');

  // Favicon
  await sharp(svgBuffer)
    .resize(32, 32)
    .png()
    .toFile(path.join(iconsDir, 'favicon-32.png'));
  console.log('Generated favicon-32.png');

  await sharp(svgBuffer)
    .resize(16, 16)
    .png()
    .toFile(path.join(iconsDir, 'favicon-16.png'));
  console.log('Generated favicon-16.png');

  // Shortcut icons (96x96)
  const shortcuts = [
    { name: 'dashboard', color: '#038387', icon: 'pulse' },
    { name: 'patients', color: '#0891b2', icon: 'users' },
    { name: 'appointments', color: '#0d9488', icon: 'calendar' },
  ];

  for (const sc of shortcuts) {
    const scSvg = Buffer.from(`
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" width="96" height="96">
        <rect width="96" height="96" rx="20" fill="${sc.color}"/>
        <g transform="translate(48 48)" stroke="white" stroke-width="4" fill="none" stroke-linecap="round" stroke-linejoin="round">
          ${sc.icon === 'pulse' ? '<path d="M -28 0 L -16 0 L -10 -16 L -4 18 L 2 -10 L 8 8 L 16 0 L 28 0"/>' : ''}
          ${sc.icon === 'users' ? '<circle cx="-8" cy="-6" r="6"/><path d="M -20 12 a 12 12 0 0 1 24 0"/><circle cx="12" cy="-4" r="5"/><path d="M 4 12 a 10 10 0 0 1 20 0"/>' : ''}
          ${sc.icon === 'calendar' ? '<rect x="-16" y="-12" width="32" height="28" rx="3"/><line x1="-16" y1="-4" x2="16" y2="-4"/><line x1="-8" y1="-18" x2="-8" y2="-8"/><line x1="8" y1="-18" x2="8" y2="-8"/>' : ''}
        </g>
      </svg>
    `);
    await sharp(scSvg).resize(96, 96).png().toFile(path.join(iconsDir, `shortcut-${sc.name}.png`));
    console.log(`Generated shortcut-${sc.name}.png`);
  }

  console.log('All icons generated successfully!');
}

generateIcons().catch(console.error);
