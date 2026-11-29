const fs=require('node:fs');
const path=require('node:path');
const root=path.resolve(__dirname,'..');
const src=path.dirname(require.resolve('sweetalert2/package.json'));
const dest=path.join(root,'public/assets/vendor/sweetalert2');
fs.mkdirSync(dest,{recursive:true});
for(const file of ['sweetalert2.min.js','sweetalert2.min.css'])fs.copyFileSync(path.join(src,'dist',file),path.join(dest,file));
fs.copyFileSync(path.join(src,'LICENSE'),path.join(dest,'LICENSE'));

const fa=path.dirname(require.resolve('@fortawesome/fontawesome-free/package.json'));
const faDest=path.join(root,'public/assets/vendor/fontawesome');
for(const dir of ['css','webfonts'])fs.mkdirSync(path.join(faDest,dir),{recursive:true});
for(const file of ['fontawesome.min.css','solid.min.css'])fs.copyFileSync(path.join(fa,'css',file),path.join(faDest,'css',file));
for(const file of ['fa-solid-900.woff2','fa-solid-900.ttf'])fs.copyFileSync(path.join(fa,'webfonts',file),path.join(faDest,'webfonts',file));
fs.copyFileSync(path.join(fa,'LICENSE.txt'),path.join(faDest,'LICENSE.txt'));
