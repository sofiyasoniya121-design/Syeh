import { readFile, writeFile } from 'node:fs/promises';
import { transform } from 'esbuild';

const assets = [
  { source: 'assets/css/style.css', output: 'assets/css/style.min.css', loader: 'css' },
  { source: 'assets/css/form-feedback.css', output: 'assets/css/form-feedback.min.css', loader: 'css' },
  { source: 'assets/css/support.css', output: 'assets/css/support.min.css', loader: 'css' },
  { source: 'assets/js/app.js', output: 'assets/js/app.min.js', loader: 'js' },
  {
    source: 'assets/js/qrcode-generator.js',
    output: 'assets/js/qrcode-generator.min.js',
    loader: 'js',
    license: 'assets/js/qrcode-generator.LICENSE.txt',
  },
];

for (const asset of assets) {
  const source = await readFile(asset.source, 'utf8');
  const result = await transform(source, {
    loader: asset.loader,
    minify: true,
    legalComments: 'none',
  });
  let output = result.code;

  if (asset.license) {
    const license = await readFile(asset.license, 'utf8');
    output = `/*\n${license.trim()}\n*/\n${output}`;
  }

  const outputBytes = Buffer.byteLength(output);
  if (outputBytes >= Buffer.byteLength(source)) {
    throw new Error(`Minifying ${asset.source} did not reduce its size.`);
  }

  await writeFile(asset.output, output, 'utf8');
  console.log(`${asset.source}: ${Buffer.byteLength(source)} -> ${outputBytes} bytes`);
}
