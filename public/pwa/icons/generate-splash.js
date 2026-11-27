const sharp = require('sharp');
const fs = require('fs');

const svg = fs.readFileSync('icon.svg');

// iOS splash screen sizes
const splashSizes = [
  { name: 'splash-640x1136.png', width: 640, height: 1136 },      // iPhone 5/SE
  { name: 'splash-750x1334.png', width: 750, height: 1334 },      // iPhone 6/7/8
  { name: 'splash-1125x2436.png', width: 1125, height: 2436 },    // iPhone X/XS/11 Pro
  { name: 'splash-1242x2208.png', width: 1242, height: 2208 },    // iPhone 6/7/8 Plus
  { name: 'splash-1536x2048.png', width: 1536, height: 2048 },    // iPad 9.7"
  { name: 'splash-1668x2224.png', width: 1668, height: 2224 },    // iPad Pro 10.5"
  { name: 'splash-1668x2388.png', width: 1668, height: 2388 },    // iPad Pro 11"
  { name: 'splash-2048x2732.png', width: 2048, height: 2732 },    // iPad Pro 12.9"
];

async function generate() {
  for (const { name, width, height } of splashSizes) {
    await sharp(svg)
      .resize(width, height, {
        fit: 'contain',
        background: { r: 15, g: 23, b: 42, alpha: 1 } // #0f172a
      })
      .png()
      .toFile(name);
    console.log(`Generated ${name}`);
  }
  
  // Screenshots for manifest (placeholder - would need actual screenshots)
  // Wide: 1280x720
  await sharp(svg)
    .resize(1280, 720, {
      fit: 'contain',
      background: { r: 15, g: 23, b: 42, alpha: 1 }
    })
    .png()
    .toFile('screenshot-wide.png');
  console.log('Generated screenshot-wide.png');
  
  // Narrow: 750x1334
  await sharp(svg)
    .resize(750, 1334, {
      fit: 'contain',
      background: { r: 15, g: 23, b: 42, alpha: 1 }
    })
    .png()
    .toFile('screenshot-narrow.png');
  console.log('Generated screenshot-narrow.png');
}

generate().catch(console.error);
