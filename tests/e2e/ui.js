const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  for (const [base, sel, val] of [['http://localhost:8080/', '#tipo_danno', 'capitozzatura'], ['http://localhost:8081/', '#tipo_rifiuto', 'ingombranti']]) {
    const p = await b.newPage({ viewport: { width: 1280, height: 900 } });
    const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('dialog', d => { errs.push('DIALOG ' + d.message()); d.dismiss(); });
    let api = null; p.on('response', async r => { if (r.url().includes('process_report')) { api = r.status() + ' ' + (await r.text()).slice(0, 120); } });
    await p.goto(base + 'segnala'); await p.waitForTimeout(2000);
    await p.fill('#nome', 'Test'); await p.fill('#cognome', 'Interfaccia'); await p.fill('#codice_fiscale', 'RSSMRA80A01H501U');
    await p.check('#accettoTermini').catch(e => errs.push('terms ' + e.message.slice(0, 80)));
    await p.click('#step1 button:has-text("Avanti")'); await p.waitForTimeout(800);
    await p.fill('#indirizzo', 'Via di prova 1, Milano');
    await p.evaluate(() => { document.getElementById('lat').value = '45.47'; document.getElementById('lng').value = '9.18'; });
    await p.selectOption(sel, val).catch(e => errs.push('select ' + e.message.slice(0, 80)));
    await p.fill('#note', 'Prova da interfaccia');
    await p.click('#step2 button:has-text("Avanti")'); await p.waitForTimeout(800);
    errs.push('step3 visible=' + await p.isVisible('#step3'));
    const fi = await p.$('input[type=file]'); if (fi) await fi.setInputFiles(require('path').join(__dirname, '../../deploy/test-results/test.jpg')); else errs.push('no file input');
    await p.click('#btnSubmit'); await p.waitForTimeout(5000);
    await p.screenshot({ path: require('path').join(__dirname, '../../deploy/test-results/ui_') + base.slice(-5, -1) + '.png' });
    console.log(base, '| api:', api, '| errs:', errs, '| url:', p.url(), '| text:', (await p.innerText('body')).replace(/\s+/g, ' ').match(/(LINFA|PP)-2026-\d{5}[^.]{0,80}/)?.[0]);
  }
  await b.close();
})();
