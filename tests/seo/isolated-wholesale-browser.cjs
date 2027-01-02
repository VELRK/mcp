const assert=require('node:assert/strict');
const path=require('node:path');
const fs=require('node:fs');
const {chromium}=require(path.join(process.env.RUNNER_TEMP,'talk-browser','node_modules','playwright-core'));
const posts=JSON.parse(fs.readFileSync(path.join(process.env.RUNNER_TEMP,'talk-render','posts.json'),'utf8'));
const base='http://127.0.0.1:8765';
const origin='https://talkaipilot.com';
const slug='whatsapp-chatbot-for-wholesalers-india';
(async()=>{
 assert.equal(posts.length,11);
 const browser=await chromium.launch({executablePath:process.env.CHROME_PATH,headless:true,args:['--no-sandbox']});
 try {
  for(const width of [320,390,768,1280]){
   const ctx=await browser.newContext({viewport:{width,height:900}});
   await ctx.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());
   const page=await ctx.newPage();
   const localErrors=[];
   page.on('response',r=>{if(r.url().startsWith(base+'/')&&r.status()>=400)localErrors.push([r.url(),r.status()]);});
   try {
    const expected=width===390?posts:posts.filter(p=>p.slug===slug);
    for(const post of expected){
     const url=base+'/blog/'+post.slug+'/';
     const res=await page.goto(url,{waitUntil:'load'});
     assert.equal(res.status(),200,url);
     assert.equal(await page.locator('h1').count(),1,url);
     assert.equal(await page.locator('h1').innerText(),post.title,url);
     assert.equal(await page.title(),post.meta_title,url);
     assert.equal(await page.locator('link[rel=canonical]').getAttribute('href'),origin+'/blog/'+post.slug,url);
     assert.equal(await page.locator('meta[name=description]').getAttribute('content'),post.meta_description,url);
     assert.ok(await page.locator('.nav .brand-logo-img').evaluate(i=>i.complete&&i.naturalWidth>0),url);
     const cover=page.locator('img.cover');
     assert.equal(await cover.getAttribute('alt'),post.image_alt);
     assert.ok(await cover.evaluate(i=>i.complete&&i.naturalWidth>0&&i.naturalHeight>0),url+' cover');
     assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),url+' overflow '+width);
     assert.ok(await page.locator('.blog-cta a[href^="tel:+917598933686"]').count(),url);
     assert.ok(await page.locator('.blog-cta a[href^="https://wa.me/917598933686?text="]').count(),url);
     assert.ok(await page.locator('.blog-cta a[href="'+base+'/contact"]').count(),url);
     const graph=JSON.parse(await page.locator('script[type="application/ld+json"]').first().textContent())['@graph'];
     const faq=graph.find(n=>n['@type']==='FAQPage');
     assert.equal(faq.mainEntity.length,post.faqs.length,url);
     for(const question of post.faqs){
       assert.ok(await page.locator('.blog-prose h3').filter({hasText:question.q}).count(),question.q);
       assert.ok(faq.mainEntity.some(x=>x.name===question.q&&x.acceptedAnswer.text===question.a),question.q);
     }
     if(post.slug===slug){
       assert.match(await cover.evaluate(i=>i.currentSrc),/\.webp$/);
       assert.equal(await cover.evaluate(i=>i.naturalWidth),1200);
       assert.equal(await cover.evaluate(i=>i.naturalHeight),630);
       assert.match(await page.locator('.blog-cta').innerText(),/Discuss a wholesale quotation enquiry demo/);
       assert.ok(await page.locator('.blog-prose a[href="'+base+'/pricing"]').count());
       assert.equal(await page.locator('.blog-prose table').count(),0);
       assert.match(await page.locator('.blog-prose').innerText(),/fictional/i);
       if(width<768){
         const menu=page.getByRole('button',{name:'Open Navigation Menu'});
         if(await menu.isVisible()){await menu.focus();await menu.press('Enter');assert.ok(await page.locator('#navLinks').evaluate(e=>e.classList.contains('open')));await menu.press('Enter');}
       }
     }
     console.log('Verified article',post.slug,width);
    }
    await page.goto(base+'/blog/',{waitUntil:'load'});
    assert.equal(await page.locator('.blog-card').count(),11);
    assert.equal(await page.locator('.blog-card').first().locator('h2 a').getAttribute('href'),base+'/blog/'+slug);
    assert.ok(await page.locator('.blog-card').first().locator('img').evaluate(i=>i.complete&&i.naturalWidth===1200));
    assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),'Index overflow '+width);
    assert.deepEqual(localErrors,[]);
    console.log('Verified index + full shared shell',width);
   }finally{await ctx.close()}
  }
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exit(1)});
