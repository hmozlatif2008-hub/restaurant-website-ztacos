import { transformAsync } from '@babel/core';
import jsxTransform from '@babel/plugin-transform-react-jsx';
import commonjs from '@rollup/plugin-commonjs';
import { nodeResolve } from '@rollup/plugin-node-resolve';
import { rollup } from 'rollup';
import { minify } from 'terser';
import { readFile, writeFile, rm, mkdir } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

process.env.NODE_ENV = 'production';
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const sourceRoot = path.join(root, 'frontend', 'src');
const dist = path.join(root, 'dist');
const basePath = (process.env.ZTACOS_BASE_PATH || '/').replace(/\\/g, '/').replace(/\/?$/, '/');
if (!basePath.startsWith('/')) throw new Error('ZTACOS_BASE_PATH must begin with /.');
await rm(dist, { recursive: true, force: true });
await mkdir(dist, { recursive: true });

const cssPlugin = {
  name: 'z-tacos-css',
  resolveId(source, importer) {
    if (source.endsWith('.css') && importer) return path.resolve(path.dirname(importer), source);
    return null;
  },
  async load(id) {
    if (!id.endsWith('.css')) return null;
    this.emitFile({ type: 'asset', fileName: 'assets/styles.css', source: await readFile(id, 'utf8') });
    return 'export default undefined;';
  },
};
const babelJsx = {
  name: 'z-tacos-babel-jsx',
  async transform(code, id) {
    if (!id.startsWith(sourceRoot) || !/\.[jt]sx?$/.test(id)) return null;
    const result = await transformAsync(code, {
      filename: id,
      configFile: false,
      babelrc: false,
      sourceMaps: false,
      plugins: [[jsxTransform, { runtime: 'automatic' }]],
    });
    return { code: result.code, map: null };
  },
};

const bundle = await rollup({
  input: path.join(sourceRoot, 'main.jsx'),
  plugins: [cssPlugin, babelJsx, nodeResolve({ browser: true, preferBuiltins: false }), commonjs()],
  onwarn(warning, warn) {
    if (warning.code === 'CIRCULAR_DEPENDENCY') return;
    warn(warning);
  },
});
const result = await bundle.write({
  dir: dist,
  format: 'es',
  entryFileNames: 'assets/app.js',
  chunkFileNames: 'assets/[name]-[hash].js',
  assetFileNames: 'assets/[name][extname]',
  sourcemap: false,
});
await bundle.close();
if (!result.output.some(file => file.type === 'chunk' && file.isEntry)) throw new Error('Build did not emit its application entry.');
const appPath=path.join(dist,'assets','app.js');
const bundledCode=(await readFile(appPath,'utf8')).replaceAll('process.env.NODE_ENV','"production"');
const minified=await minify(bundledCode,{compress:{passes:2},mangle:true,format:{comments:false}});
if(!minified.code)throw new Error('Application JavaScript minification failed.');
if(minified.code.includes('process.env.NODE_ENV'))throw new Error('Production environment replacement failed.');
await writeFile(appPath,minified.code,'utf8');
const apiBase = `${basePath}api`;
await writeFile(path.join(dist, 'index.html'), `<!doctype html>
<html lang="fr"><head><base href="${basePath}"><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#fff8ef"><meta name="ztacos-api-base" content="${apiBase}"><meta name="description" content="Z-TACOS — Ton envie. Tout le menu. Des tacos généreux, burgers, pizzas et bien plus, livrés chez toi au Maroc."><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="${basePath}assets/styles.css"><title>Z-TACOS — Ton envie. Tout le menu.</title></head><body><div id="root"></div><script type="module" src="${basePath}assets/app.js"></script></body></html>`, 'utf8');
console.log(`Built Z-TACOS to ${path.relative(root, dist)} (${result.output.length} assets; ${Math.round(Buffer.byteLength(minified.code)/1024)} KB JavaScript) at ${basePath}.`);
