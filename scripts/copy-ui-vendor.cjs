const fs=require('node:fs');
const path=require('node:path');
const root=path.resolve(__dirname,'..');
const src=path.dirname(require.resolve('sweetalert2/package.json'));
const dest=path.join(root,'public/assets/vendor/sweetalert2');
fs.mkdirSync(dest,{recursive:true});
for(const file of ['sweetalert2.min.js','sweetalert2.min.css'])fs.copyFileSync(path.join(src,'dist',file),path.join(dest,file));
fs.copyFileSync(path.join(src,'LICENSE'),path.join(dest,'LICENSE'));
