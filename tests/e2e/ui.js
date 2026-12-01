const { chromium } = require('playwright');
let failed = 0;
(async () => {
  const b = await chromium.launch();
  for (const [base, sel, val] of [['http://localhost:8080/', '#tipo_danno', 'capitozzatura'], ['http://localhost:8081/', '#tipo_rifiuto', 'ingombranti']]) {
    const p = await b.newPage({ viewport: { width: 1280, height: 900 } });
    const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('dialog', d => { errs.push('DIALOG ' + d.message()); d.dismiss(); });
    const csp = []; p.on('console', m => { if (/Content Security Policy/i.test(m.text())) csp.push(m.text().slice(0, 200)); });
    let api = null; p.on('response', async r => { if (r.url().includes('process_report')) { api = r.status() + ' ' + (await r.text()).slice(0, 120); } });
    await p.goto(base + 'segnala'); await p.waitForTimeout(2000);
    await p.fill('#nome', 'Test'); await p.fill('#cognome', 'Interfaccia'); await p.fill('#codice_fiscale', 'RSSMRA80A01H501U');
    if (await p.isVisible('#accettoTermini')) await p.check('#accettoTermini');
    await p.click('#step1 button:has-text("Avanti")'); await p.waitForTimeout(800);
    await p.fill('#indirizzo', '<img src=x onerror="window.__inj=1"></script><script>window.__inj=2</script>Via di prova 1, Milano');
    await p.evaluate(() => { document.getElementById('lat').value = '45.47'; document.getElementById('lng').value = '9.18'; });
    await p.selectOption(sel, val).catch(e => errs.push('select ' + e.message.slice(0, 80)));
    await p.fill('#note', 'Prova da interfaccia');
    await p.click('#step2 button:has-text("Avanti")'); await p.waitForTimeout(800);
    errs.push('step3 visible=' + await p.isVisible('#step3'));
    const fi = await p.$('input[type=file]'); if (fi) await fi.setInputFiles(require('path').join(__dirname, '../../deploy/test-results/test.jpg')); else errs.push('no file input');
    if (await p.$('altcha-widget')) {
      await p.click('altcha-widget input[type=checkbox]');
      await p.waitForFunction(() => { const f = document.querySelector('input[name=altcha]'); return f && f.value; }, null, { timeout: 30000 });
    }
    await p.click('#btnSubmit'); await p.waitForTimeout(5000);
    await p.screenshot({ path: require('path').join(__dirname, '../../deploy/test-results/ui_') + base.slice(-5, -1) + '.png' });
    const token = (await p.innerText('body')).match(/(LINFA|PP)-\d{4}-\d{5}/)?.[0];
    // visitor form on the public report page
    const v = await b.newPage({ viewport: { width: 1280, height: 900 } });
    const external = new Set(); v.on('request', r => { const h = new URL(r.url()).hostname; if (h !== 'localhost') external.add(h); });
    v.on('dialog', d => d.accept());
    v.on('console', m => { if (/Content Security Policy/i.test(m.text())) csp.push(m.text().slice(0, 200)); });
    let vis = null; v.on('response', async r => { if (r.url().includes('send_email_visitor')) vis = r.status() + ' ' + (await r.text()).slice(0, 140); });
    await v.goto(base + token); await v.waitForTimeout(1500);
    // the address above carries markup: it must reach the page as text only
    const inj = await v.evaluate(() => ({ flag: window.__inj, img: !!document.querySelector('img[src="x"]'), ld: [...document.querySelectorAll('script[type="application/ld+json"]')].every(s => { try { JSON.parse(s.textContent); return true; } catch (e) { return false; } }) }));
    if (inj.flag !== undefined || inj.img || !inj.ld) { console.log('FAIL address rendered as markup', base, JSON.stringify(inj)); failed++; }
    if (await v.$('#vis_nome')) {
      await v.fill('#vis_nome', 'Visitatore'); await v.fill('#vis_cognome', 'Prova'); await v.fill('#vis_cf', 'VRDLGU80A01F205T');
      if (await v.$('#vis_email')) await v.fill('#vis_email', 'visitatore@example.test');
      if (await v.$('altcha-widget')) {
        await v.click('altcha-widget input[type=checkbox]');
        await v.waitForFunction(() => { const f = document.querySelector('input[name=altcha]'); return f && f.value; }, null, { timeout: 30000 });
      }
      await v.click('#visitorEmailBtn'); await v.waitForTimeout(3000);
    } else vis = 'form not shown';
    console.log(base, '| visitor:', vis, '| external hosts:', [...external]);
    if (!vis || !vis.startsWith('200')) { console.log('FAIL visitor email', base); failed++; }
    if (!api || !api.startsWith('200')) { console.log('FAIL submission', base); failed++; }
    if (csp.length) { console.log('FAIL refused by the Content-Security-Policy', base, [...new Set(csp)]); failed++; }
    console.log(base, '| api:', api, '| errs:', errs, '| url:', p.url(), '| text:', (await p.innerText('body')).replace(/\s+/g, ' ').match(/(LINFA|PP)-\d{4}-\d{5}[^.]{0,80}/)?.[0]);
  }
  await b.close();
  process.exitCode = failed ? 1 : 0;
})();
