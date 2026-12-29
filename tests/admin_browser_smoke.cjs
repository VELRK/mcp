const {chromium}=require('playwright');
const http=require('http'),fs=require('fs'),path=require('path'),cp=require('child_process');
const root=path.resolve(__dirname,'..'),php=process.env.TAP_PHP||'php',chrome=process.env.TAP_CHROME;
process.chdir(root);
const screens=process.env.TAP_SCREEN_DIR||path.join(root,'screens');
let checks=0;function ok(c,m){checks++;if(!c)throw Error(m);}
const fixtureErrors=[];
const server=http.createServer((req,res)=>{
 const u=new URL(req.url,'http://localhost');
 if(u.pathname.startsWith('/assets/')){
   const target=path.join(root,u.pathname);
   if(!target.startsWith(root+'/assets/')||!fs.existsSync(target)||!fs.statSync(target).isFile()){res.writeHead(404);return res.end();}
   const type={'.css':'text/css','.js':'application/javascript','.svg':'image/svg+xml','.woff2':'font/woff2'}[path.extname(target)]||'application/octet-stream';
   res.setHeader('content-type',type);return res.end(fs.readFileSync(target));
 }
 if(u.pathname==='/admin/whatsapp/conversations'){res.setHeader('content-type','application/json');return res.end(JSON.stringify({success:true,conversations:[]}));}
 if(req.method!=='GET'){res.writeHead(405);return res.end('Fixture never executes POST actions');}
 const role=u.searchParams.get('fixture_role')||'owner';
 const r=cp.spawnSync(php,['-n','tests/admin_view_fixture.php',role,u.pathname,JSON.stringify(Object.fromEntries(u.searchParams))],{encoding:'utf8',maxBuffer:8e6});
 if(r.status!==0||r.stderr||/Parse error|Fatal error|Warning:|Notice:/.test(r.stdout)){fixtureErrors.push({path:u.pathname,status:r.status,stderr:r.stderr,php:r.stdout.match(/.{0,30}(?:Fatal error|Parse error|Warning:|Notice:).{0,200}/g)});}
 res.setHeader('content-type','text/html; charset=utf-8');res.end(r.stdout);
});
(async()=>{
 await new Promise(r=>server.listen(0,'127.0.0.1',r));const base='http://127.0.0.1:'+server.address().port;
 const browser=await chromium.launch({executablePath:chrome,headless:true,args:['--no-sandbox','--disable-dev-shm-usage'],timeout:45000});
 const browserErrors=[];
 const page=await browser.newPage({viewport:{width:1440,height:960}});
 page.on('pageerror',e=>browserErrors.push(e.message));
 await page.route('**/*',route=>{const u=route.request().url();if(u.startsWith(base)||u.startsWith('data:'))return route.continue();return route.abort();});
 fs.mkdirSync(screens,{recursive:true});
 const go=async(p)=>{await page.goto(base+p,{waitUntil:'domcontentloaded',timeout:45000});await page.waitForSelector('body.tap-admin.tap-nav-enhanced',{timeout:15000});await page.waitForTimeout(300);};
 const noOverflow=()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+3);
 const capture=async n=>{await page.waitForTimeout(350);await page.screenshot({path:path.join(screens,n+'.png'),animations:'disabled'});};
 try{
   await go('/admin/dashboard?fixture_role=owner');
   ok(await page.getByRole('heading',{name:'Business overview',exact:true}).count()===1,'business dashboard title');
   ok(await page.getByRole('heading',{name:'WhatsApp performance'}).count()===1,'business WhatsApp first');
   ok(await page.getByRole('heading',{name:'Marketing & follow-up'}).count()===1,'lead/follow-up section');
   ok((await page.locator('.tap-kpi').filter({hasText:'New leads this month'}).innerText()).includes('Unavailable'),'hub-off shows unavailable');
   ok(await page.locator('#tap-admin-nav a[href="/admin/vendors"]').count()===0,'vendor cannot see platform link');
   ok(await page.locator('#tap-admin-nav a[aria-current="page"]').count()===1,'one sidebar active page');
   ok((await page.locator('#tap-main').boundingBox()).x>=250,'desktop sidebar allocation');
   ok(await noOverflow(),'desktop no page overflow');
   ok(await page.locator('.tap-dashboard-hero .btn-primary').evaluate(e=>{const s=getComputedStyle(e);return s.backgroundColor!=='rgba(0, 0, 0, 0)'&&s.backgroundColor!=='transparent'&&s.color!==s.backgroundColor;}),'primary action has solid fill and distinct text');
   await capture('business_dashboard_desktop');
   await page.locator('#tap-nav-toggle').click();ok(await page.locator('#tap-admin-nav').getAttribute('aria-hidden')==='true','desktop collapse ARIA');
   ok((await page.locator('#tap-main').boundingBox()).x<=2,'collapsed desktop content expands');
   await page.reload({waitUntil:'domcontentloaded'});await page.waitForSelector('.tap-nav-enhanced');ok(await page.locator('#tap-admin-nav').getAttribute('aria-hidden')==='true','desktop collapse persisted');
   await page.locator('#tap-nav-toggle').click();
   await go('/admin/dashboard?fixture_role=platform');
   ok(await page.getByRole('heading',{name:'Platform overview',exact:true}).count()===1,'platform dashboard title');
   ok(await page.getByRole('heading',{name:'Platform operations'}).count()===1,'platform operations section');
   ok(await page.locator('#tap-admin-nav a[href="/admin/vendors"]').count()===1,'platform vendor link');
   ok(await page.locator('#tap-admin-nav a[href="/admin/saas-billing"]').count()===1,'platform billing link');
   ok(await page.getByRole('heading',{name:'Marketing & follow-up'}).count()===0,'platform view distinct');
   await capture('platform_dashboard_desktop');
   await go('/admin/dashboard?fixture_role=impersonating');
   ok(await page.getByRole('heading',{name:'Business overview',exact:true}).count()===1,'impersonated dashboard scoped');
   ok(await page.locator('#tap-admin-nav a[href="/admin/saas-billing"]').count()===0,'impersonating hides platform billing');
   ok(await page.locator('.tap-impersonation a').count()===1,'exit impersonation remains');
   await go('/admin/dashboard?fixture_role=unassigned');
   ok((await page.locator('#tap-main').innerText()).includes('does not have a business workspace'),'unassigned dashboard fail closed');
   ok(await page.locator('.tap-kpi').count()===0,'unassigned no aggregate data');
   await go('/admin/dashboard?fixture_role=owner&missing=1');
   ok((await page.locator('.tap-kpi').filter({hasText:'Unread messages'}).innerText()).includes('Unavailable'),'missing scoped metric labeled');
   await go('/admin/whatsapp/campaigns');
   ok(await page.locator('#tap-admin-nav a[aria-current="page"]').getAttribute('href')==='/admin/whatsapp/campaigns','campaign active route');
   ok(await page.getByRole('link',{name:'Track'}).count()===2,'existing campaign detail links');
   ok(await page.locator('.table-responsive').getAttribute('tabindex')==='0','table keyboard focus');
   await capture('campaigns_desktop');
   await go('/admin/whatsapp/campaigns/add');
   ok(await page.locator('#waCampaignForm').count()===1,'actual campaign form preserved');
   ok(await page.locator('#waCampaignForm').getAttribute('action')==='/admin/whatsapp/campaigns/save','form action unchanged');
   ok(await page.locator('#waCampaignForm input[name="csrf_token"]').inputValue()==='fixture-csrf-token','existing CSRF injection preserved');
   ok(await page.locator('#waCampTpl option[value="1"]').count()===1,'approved template available');
   await page.locator('#waCampaignForm input[name="name"]').fill('Synthetic draft');
   await capture('campaign_form_desktop');
   await go('/admin/whatsapp');
   ok(await page.locator('#waApp').count()===1&&await page.locator('#waList').count()===1,'actual inbox shell preserved');
   ok(await page.locator('#waApp .chat-contact').isVisible()&&await page.locator('#waApp .chat-area').isVisible(),'desktop split inbox panels');
   await capture('inbox_desktop');
   await go('/admin/whatsapp/flow-studio/edit/88');
   ok(await page.locator('.fs-app').count()===1&&await page.locator('#fsScreenList').count()===1,'actual Flow editor canvas preserved');
   ok(await page.locator('#fsPhoneBody').isVisible()&&await page.locator('#fsName').isVisible(),'Flow canvas and editable title available');
   ok(await noOverflow(),'Flow editor desktop no page overflow');
   await capture('flow_studio_desktop');
   await page.locator('.fs-body').scrollIntoViewIfNeeded();await capture('flow_canvas_desktop');
   await page.setViewportSize({width:390,height:844});
   await go('/admin/dashboard?fixture_role=owner');
   ok(await page.locator('#tap-admin-nav').getAttribute('aria-hidden')==='true','mobile navigation starts closed');
   ok(await noOverflow(),'mobile dashboard no page overflow');
   await capture('business_dashboard_mobile');
   await page.locator('#tap-nav-toggle').click();
   ok(await page.locator('#tap-admin-nav').getAttribute('aria-hidden')===null,'mobile nav opens');
   ok(await page.evaluate(()=>document.getElementById('tap-main').inert),'mobile drawer isolates main');
   ok(await page.locator('#tap-nav-close').evaluate(e=>document.activeElement===e),'drawer moves focus');
   await capture('mobile_navigation');
   await page.keyboard.press('Escape');
   ok(await page.locator('#tap-admin-nav').getAttribute('aria-hidden')==='true'&&await page.locator('#tap-nav-toggle').evaluate(e=>document.activeElement===e),'Escape restores focus');
   await page.locator('#tap-nav-toggle').click();await page.locator('#tap-nav-backdrop').click({position:{x:370,y:100}});
   ok(await page.locator('#tap-admin-nav').getAttribute('aria-hidden')==='true','backdrop closes drawer');
   await go('/admin/whatsapp/campaigns');
   ok(await noOverflow(),'mobile campaign table no document overflow');
   const overflow=await page.locator('.table-responsive').evaluate(e=>e.scrollWidth>e.clientWidth);
   ok(overflow,'mobile campaign table scrolls within wrapper');
   await capture('campaigns_mobile');
   await go('/admin/whatsapp/campaigns/add');
   ok(await page.locator('#waCampaignForm input[name="name"]').isVisible()&&await noOverflow(),'mobile campaign form accessible');
   await capture('campaign_form_mobile');
   await go('/admin/whatsapp');
   ok(await page.locator('#waApp .chat-contact').isVisible()&&await page.locator('#waApp .chat-area').isVisible(),'mobile inbox panels retained');
   ok(await noOverflow(),'mobile inbox no document overflow');
   await capture('inbox_mobile');
   await go('/admin/whatsapp/flow-studio/edit/88');
   ok(await page.locator('.fs-app').isVisible()&&await page.locator('#fsPhoneBody').isVisible(),'mobile Flow canvas retained');
   ok(await noOverflow(),'mobile Flow editor no document overflow');
   await capture('flow_studio_mobile');
   await page.locator('#fsPhoneBody').scrollIntoViewIfNeeded();await capture('flow_canvas_mobile');
   ok(fixtureErrors.length===0,'no PHP fixture errors: '+JSON.stringify(fixtureErrors));
   ok(browserErrors.length===0,'no browser script exceptions: '+JSON.stringify(browserErrors));
   console.log('Authenticated admin browser fixture: '+checks+' checks passed');
 }catch(err){console.error('Browser checks completed before failure:',checks,err);console.error({fixtureErrors,browserErrors});await page.screenshot({path:path.join(screens,'failure.png')}).catch(()=>{});throw err;}
 finally{await browser.close();server.close();}
})().catch(e=>{console.error(e);server.close();process.exitCode=1});
