const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {chromium}=require(path.join(process.env.RUNNER_TEMP,'talk-browser','node_modules','playwright-core'));
const out=path.join(process.env.RUNNER_TEMP,'talk-claims');
const posts=JSON.parse(fs.readFileSync(path.join(out,'candidate/posts.json'),'utf8'));
assert.equal(posts.length,11);
assert.equal(fs.readFileSync(path.join(out,'prior/sitemap.xml'),'utf8'),fs.readFileSync(path.join(out,'candidate/sitemap.xml'),'utf8'));
const core=['','platform','channels','solutions','pricing','about','services','contact','privacy','terms','refund','whatsapp-chatbot-for-boutiques','whatsapp-chatbot-for-bakeries','blog'];
const all=[...core,...posts.map(p=>'blog/'+p.slug)];
const local='http://127.0.0.1:8765';
const deny=/99\.9+%\s*(?:enterprise\s+sla|uptime)|(?:14.day\s+free\s+trial|free\s+14.day\s+trial)|official meta partner|partner architecture|ISO\s*27001\s*align|24\/7\s+monitored\s+cloud|certified conversational AI architects/i;
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME_PATH,headless:true,args:['--no-sandbox']});
 try {
  for(const width of [320,390,768,1280]){
   const ctx=await browser.newContext({viewport:{width,height:900}});
   await ctx.route('**/*',r=>r.request().url().startsWith(local+'/')&&r.request().method()==='GET'?r.continue():r.abort());
   const page=await ctx.newPage();
   for(const route of width===390?all:['','pricing','contact','services','blog','blog/'+posts[0].slug]){
    let old;
    for(const variant of ['prior','candidate']){
     const u=local+'/'+variant+'/'+(route?route+'/':'');
     const res=await page.goto(u,{waitUntil:'load'});
     assert.equal(res.status(),200,u);
     const x=await page.evaluate(({local,variant})=>{
      const norm=v=>(v||'').replaceAll(local+'/'+variant+'/',local+'/');
      const text=sel=>Array.from(document.querySelectorAll(sel)).map(e=>e.textContent.trim());
      return {title:document.title,canonical:document.querySelector('link[rel=canonical]')?.href,description:document.querySelector('meta[name=description]')?.content,h1:text('h1'),links:[...document.querySelectorAll('a[href]')].map(a=>norm(a.getAttribute('href'))),forms:[...document.querySelectorAll('form')].map(f=>[norm(f.getAttribute('action')),f.getAttribute('method'),[...f.querySelectorAll('input,select,textarea')].map(i=>[i.name,i.type,i.required])]),price:[...document.querySelectorAll('.price-card')].map(c=>({name:c.querySelector('h3')?.textContent.trim(),amount:c.querySelector('.amount')?.textContent.trim(),desc:c.querySelector('.desc')?.textContent.trim(),items:[...c.querySelectorAll('li')].map(e=>e.textContent.trim())})),width:document.documentElement.scrollWidth,body:document.body.innerText,markup:document.body.innerHTML,legal:text('[data-legal-fixture]'),nav:document.querySelector('#navLinks')?.children.length,footer:document.querySelectorAll('.footer-links a').length};
     },{local,variant});
     assert.equal(x.h1.length,1,u);
     if(variant==='prior'){old=x;continue;}
     for(const k of ['title','canonical','description','h1','links','forms','legal','nav','footer'])assert.deepEqual(x[k],old[k],route+' '+k);
     assert.ok(x.width<=Math.max(width+2,old.width),route+' horizontal overflow '+width);
     assert.ok(!deny.test(x.body),route+' claim remains in visible copy');
     assert.ok(!deny.test(x.markup),route+' claim remains in markup');
     const standalone=['whatsapp-chatbot-for-boutiques','whatsapp-chatbot-for-bakeries'].includes(route);
     if(standalone){
      assert.equal(x.body,old.body,route+' standalone page unchanged');
      assert.equal(x.markup.replaceAll(local+'/candidate/',local+'/'),old.markup.replaceAll(local+'/prior/',local+'/'),route+' standalone markup unchanged');
      assert.equal(await page.locator('.promo').count(),0,route+' no shared banner');
      assert.ok(await page.locator('a[href^="https://wa.me/917598933686?text="]').count(),route+' WhatsApp demo');
     }else{
      assert.match(x.body,/WhatsApp Business Automation/i);
      assert.match(x.body,/consent-based bulk messaging/i);
     }
     assert.equal(x.price.length,old.price.length,route+' price count');
     for(let i=0;i<x.price.length;i++){
      const a=x.price[i],b=old.price[i];
      for(const k of ['name','amount','desc'])assert.equal(a[k],b[k],route+' price '+k);
      assert.deepEqual(a.items,b.items.map(t=>t==='99.99% Enterprise SLA'?'Discuss enterprise service availability':t==='99.9% Uptime Guarantee'?'Discuss service availability with our team':t),route+' pricing bullets');
     }
     if(!standalone){
      const promo=page.locator('.promo .promo-link');
      assert.equal(await promo.count(),1,route+' banner');
      assert.match(await promo.innerText(),/Request(?: a WhatsApp| a)? Demo/i);
      assert.ok((await promo.getAttribute('href')).endsWith('/contact'),route+' demo route');
     }
     if(route===''&&width===390){
      const button=page.locator('a[data-lead-open]').first();
      assert.ok(await page.locator('#leadModal').isHidden());
      await button.click();assert.ok(await page.locator('#leadModal').isVisible());
      await page.keyboard.press('Escape');assert.ok(await page.locator('#leadModal').isHidden());
     }
     if(width===390)console.log('Verified route',route||'/','claim remediation, exact metadata/links/price/form inputs');
    }
   }
   await ctx.close();
   console.log('Verified viewport',width);
  }
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
