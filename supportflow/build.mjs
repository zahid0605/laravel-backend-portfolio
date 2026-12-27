import { stripTypeScriptTypes } from 'node:module';
import { readFile, writeFile, mkdir, copyFile } from 'node:fs/promises';
await mkdir('public',{recursive:true});
await writeFile('public/triage.js',stripTypeScriptTypes(await readFile('triage.ts','utf8')));
await copyFile('index.html','public/index.html');
