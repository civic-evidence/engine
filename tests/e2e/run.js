const { chromium } = require('playwright');
const fs = require('fs');
const axe = fs.readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
// Third line, when present: password of the LINFA administrator after the reset test of smoke.sh
const [adminUser, adminPw, linfaPw] = fs.readFileSync(require('path').join(__dirname, '../../deploy/env/test-admin.txt'), 'utf8').trim().split('\n');
const last = (k) => { try { return fs.readFileSync(require('path').join(__dirname, '../../deploy/test-results/last_' + k), 'utf8').split(' ')[0]; } catch (e) { return ''; } };
const apps = {
  linfa: { base: 'http://localhost:8080/', pages: ['', 'segnala', 'mappa', 'guida', 'cosa-scrivere', 'riferimenti', 'termini', 'comune', 'taglio-alberi', last('LINFA'), 'admin/'] },
  segnala: { base: 'http://localhost:8081/', pages: ['', 'segnala', 'mappa', 'guida', 'riferimenti', 'termini', last('PP'), 'admin/'] },
};
(async () => {
  const browser = await chromium.launch();
  const out = {};
  for (const [name, a] of Object.entries(apps)) {
    out[name] = { pages: {}, external: new Set(), admin: {} };
    const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
    const page = await ctx.newPage();
    let errs = [];
    page.on('console', m => { if (m.type() === 'error') errs.push(m.text().slice(0, 160)); });
    page.on('pageerror', e => errs.push('JS: ' + e.message.slice(0, 160)));
    page.on('request', r => { const u = new URL(r.url()); if (!['localhost'].includes(u.hostname) && !u.protocol.startsWith('data')) out[name].external.add(u.hostname); });
    page.on('requestfailed', r => errs.push('FAIL ' + r.url().slice(0, 120)));
    for (const p of a.pages) {
      errs = [];
      const resp = await page.goto(a.base + p, { waitUntil: 'load', timeout: 30000 }).catch(e => null);
      await page.waitForTimeout(1200);
      const html = await page.content();
      const phpErr = /<b>(Warning|Fatal error|Notice|Deprecated)<\/b>/.test(html);
      // evaluated, not injected as a script element: the Content-Security-Policy refuses inline scripts
      await page.evaluate(axe);
      const res = await page.evaluate(async () => { const r = await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21aa'] }); return r.violations.map(v => `${v.impact}:${v.id}(${v.nodes.length})`); });
      out[name].pages[p || '/'] = { status: resp ? resp.status() : 'ERR', phpErr, errors: [...new Set(errs)], axe: res };
    }
    // admin login
    await page.goto(a.base + 'admin/');
    await page.fill('input[name=email], input[type=email]', adminUser);
    await page.fill('input[name=password]', name === 'linfa' && linfaPw ? linfaPw : adminPw);
    await Promise.all([page.waitForLoadState('load'), page.click('button[type=submit], input[type=submit]')]);
    await page.waitForTimeout(1000);
    const body = await page.content();
    out[name].admin.loggedIn = /logout|esci|Logout|Esci/.test(body);
    out[name].admin.phpErr = /<b>(Warning|Fatal error|Notice|Deprecated)<\/b>/.test(body);
    out[name].admin.text = (await page.innerText('body')).replace(/\s+/g, ' ').slice(0, 300);
    // admin area: tab buttons work without inline event attributes and nothing is refused by the Content-Security-Policy
    errs = [];
    out[name].admin.tabs = true;
    if (await page.$('.tab-btn')) {
      await page.click('.tab-btn:has-text("Enti PEC")'); await page.waitForTimeout(300);
      out[name].admin.tabs = await page.evaluate(() => { const t = document.getElementById('tab-pec'); return !!t && t.classList.contains('active'); });
    }
    out[name].admin.errors = [...new Set(errs)];
    await page.screenshot({ path: require('path').join(__dirname, '../../deploy/test-results/') + `admin_${name}.png`, fullPage: false });
    await ctx.close();
    out[name].external = [...out[name].external];
  }
  await browser.close();
  fs.writeFileSync(require('path').join(__dirname, '../../deploy/test-results/e2e.json'), JSON.stringify(out, null, 1));
  // Failures: page status, PHP errors, JavaScript errors (missing images excepted), axe violations, admin login
  const failures = [];
  for (const [name, v] of Object.entries(out)) {
    if (!v.admin.loggedIn) failures.push(`${name}: admin login failed`);
    if (!v.admin.tabs) failures.push(`${name}: admin tab buttons do not respond`);
    for (const e of v.admin.errors || []) if (!/404 \(Not Found\)/.test(e)) failures.push(`${name} admin: ${e}`);
    for (const [pg, r] of Object.entries(v.pages)) {
      if (r.status !== 200) failures.push(`${name} ${pg}: HTTP ${r.status}`);
      if (r.phpErr) failures.push(`${name} ${pg}: PHP error in page`);
      for (const e of r.errors) if (!/404 \(Not Found\)/.test(e)) failures.push(`${name} ${pg}: ${e}`);
      for (const a of r.axe) failures.push(`${name} ${pg}: axe ${a}`);
    }
  }
  failures.forEach(f => console.log('FAIL ' + f));
  console.log(failures.length ? `${failures.length} failures` : 'pages, accessibility and admin: ok');
  process.exitCode = failures.length ? 1 : 0;
})();
