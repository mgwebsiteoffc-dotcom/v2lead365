// Checks Blade directive arguments for <x-icon> tags (they break compilation) and that every
// @foreach/@forelse matches Blade's compile regex. Usage: node dev-tools/blade-directive-check.mjs
import fs from 'fs';
import path from 'path';
// statements match Blade's compile regex. Usage: node dev-tools/blade-directive-check.mjs
const files=[]; (function w(d){for(const e of fs.readdirSync(d,{withFileTypes:true})){const p=path.join(d,e.name);if(e.isDirectory())w(p);else if(p.endsWith('.blade.php')&&!/copy|\(1\)/.test(p))files.push(p);}})('resources/views');
let bad=0;
for(const f of files){
  const s=fs.readFileSync(f,'utf8');
  const re=/@(foreach|forelse|if|elseif|include|includeIf|includeWhen|props|set|class|style|js|push|section|unless|while|error|isset|empty|can|cannot)\b/g;
  let m;
  while((m=re.exec(s))){
    // find the opening paren (allow spaces)
    let i=re.lastIndex; while(i<s.length && (s[i]===' '||s[i]==='\t')) i++;
    if(s[i]!=='(') continue;
    let j=i+1, depth=0;
    // Blade: lazy match to first ')' then extend until the parenthesis count is even
    let end=s.indexOf(')', i);
    if(end<0) continue;
    while(true){
      const text=s.slice(i,end+1); const open=(text.match(/\(/g)||[]).length, close=(text.match(/\)/g)||[]).length;
      if(open===close) break;
      const next=s.indexOf(')', end+1); if(next<0) break; end=next;
    }
    const args=s.slice(i,end+1);
    const line=s.slice(0,m.index).split('\n').length;
    if(/foreach|forelse/.test(m[1])){
      const ok=new RegExp('\\( *(.+) +as +(.*)\\)$','is').test(args);
      if(!ok){ bad++; console.log('MALFORMED @'+m[1]+' '+f+':'+line+'  '+args.replace(/\s+/g,' ').slice(0,120)); }
    }
    if(args.includes('<x-icon')){ bad++; console.log('TAG INSIDE @'+m[1]+' '+f+':'+line); }
    re.lastIndex=end+1;
  }
}
console.log('problems', bad);

