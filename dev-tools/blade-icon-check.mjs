// Reports <x-icon ...> tags that sit inside Blade directive arguments (@foreach(...), @if(...), @include(...) ...),
// where the component compiler would inject PHP and break the directive.
import fs from 'fs'; import path from 'path';
const files=[]; (function w(d){for(const e of fs.readdirSync(d,{withFileTypes:true})){const p=path.join(d,e.name);if(e.isDirectory())w(p);else if(p.endsWith('.blade.php')&&!/copy|\(1\)/.test(p))files.push(p);}})('resources/views');
let total=0;
for(const f of files){
  const s=fs.readFileSync(f,'utf8'); const re=/@(foreach|forelse|if|elseif|include|includeIf|includeWhen|props|set|class|style|js|push|section|yield|unless|while|error|env|isset|empty|guest|auth|can|cannot|production|hasSection)\s*\(/g;
  let m;
  while((m=re.exec(s))){
    let i=re.lastIndex, depth=1;
    while(i<s.length&&depth>0){const c=s[i]; if(c==='(')depth++; else if(c===')')depth--; else if(c==="'"||c==='"'){const q=c;i++;while(i<s.length&&s[i]!==q){if(s[i]==='\\')i++;i++;}} i++;}
    const inner=s.slice(re.lastIndex,i-1);
    if(inner.includes('<x-icon')){ total++; console.log(f+':'+(s.slice(0,m.index).split('\n').length)+'  @'+m[1]+' contains <x-icon>'); }
    re.lastIndex=i;
  }
}
console.log('TOTAL',total);
