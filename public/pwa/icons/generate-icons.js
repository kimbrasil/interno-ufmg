const sharp = require('sharp');
const fs = require('fs');

const svg = fs.readFileSync('icon.svg');

const sizes = [72, 96, 128, 144, 152, 192, 384, 512];

async function generate() {
  for (const size of sizes) {
    await sharp(svg)
      .resize(size, size)
      .png()
      .toFile(`icon-${size}.png`);
    console.log(`Generated icon-${size}.png`);
  }
}

generate().catch(console.error);
