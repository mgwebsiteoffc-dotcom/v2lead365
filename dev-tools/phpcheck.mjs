// Syntax-check PHP files with php-parser (no PHP binary in the sandbox). Usage: node dev-tools/phpcheck.mjs file1.php ...
import fs from 'node:fs';
import { createRequire } from 'node:module';
const require = createRequire('/tmp/phpcheck/');
const { Engine } = require('php-parser');
const parser = new Engine({ parser: { php7: true, extractDoc: false }, ast: { withPositions: false } });
let bad = 0;
for (const f of process.argv.slice(2)) {
  if (!fs.existsSync(f)) { console.log('SKIP', f); continue; }
  try { parser.parseCode(fs.readFileSync(f, 'utf8'), f); } catch (e) { bad++; console.log('PARSE ERROR', f, e.message, e.lineNumber ? 'line ' + e.lineNumber : ''); }
}
console.log(bad ? `PROBLEMS: ${bad}` : `PHP OK (${process.argv.length - 2} files)`);
