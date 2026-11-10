const { test } = require('node:test')
const assert = require('node:assert/strict')
const fs = require('node:fs')
const path = require('node:path')
const vm = require('node:vm')
const ts = require('typescript')
const root = path.resolve(__dirname, '../miniprogram')
function load(file, wx = {}) {
  const exports = {}
  vm.runInNewContext(ts.transpileModule(fs.readFileSync(path.join(root, file), 'utf8'), {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2020 }
  }).outputText, { exports, wx, Error, Promise })
  return exports
}
test('forms reject empty descriptions and invalid booking dates', () => {
  const { validateForm, localDate } = load('utils/forms.ts')
  assert.ok(validateForm('appointment', '测试', '2026-11-09', '2026-11-10', '2026-11-24'))
  assert.ok(validateForm('appointment', '测试', '2026-11-25', '2026-11-10', '2026-11-24'))
  assert.equal(validateForm('appointment', '测试', '2026-11-24', '2026-11-10', '2026-11-24'), '')
  assert.ok(validateForm('question', '  ', '', '', ''))
  assert.equal(validateForm('question', '需要帮助', '', '', ''), '')
  assert.equal(localDate(new Date(2026, 0, 2)), '2026-01-02')
})
test('expired session is cleared without replaying a write', async () => {
  let removed = false, calls = 0
  const api = load('api/portal.ts', {
    getStorageSync: () => 'expired', removeStorageSync: () => { removed = true },
    request: o => { calls++; o.success({ statusCode: 401, data: { msg: '登录过期' } }) }
  })
  await assert.rejects(api.request('/items', 'POST', {}), /登录过期/)
  assert.equal(removed, true); assert.equal(calls, 1)
})
test('network failure is surfaced and login saves the returned session', async () => {
  const api = load('api/portal.ts', { getStorageSync: () => '', request: o => o.fail() })
  await assert.rejects(api.request('/me'), /无法连接/)
  let stored
  const auth = load('api/portal.ts', {
    getStorageSync: () => '', setStorageSync: (_, v) => { stored = v },
    request: o => o.success({ statusCode: 200, data: { data: { token: 'server-session' } } })
  })
  await auth.login('demo', 'password'); assert.equal(stored, 'server-session')
})
test('all pages, TDesign imports and tab icons resolve', () => {
  const app = JSON.parse(fs.readFileSync(path.join(root, 'app.json')))
  for (const page of app.pages) {
    for (const ext of ['ts', 'json', 'wxml', 'wxss']) assert.ok(fs.existsSync(path.join(root, `${page}.${ext}`)), `${page}.${ext}`)
    assert.ok(!fs.readFileSync(path.join(root, page + '.wxml'), 'utf8').includes('&amp;&amp;'))
    const config = JSON.parse(fs.readFileSync(path.join(root, page + '.json')))
    for (const [tag, src] of Object.entries(config.usingComponents || {})) {
      if (tag.startsWith('t-')) assert.ok(fs.existsSync(path.join(root, 'miniprogram_npm', src + '.json')), src)
    }
  }
  for (const tab of app.tabBar.list) {
    assert.ok(fs.existsSync(path.join(root, tab.iconPath)))
    assert.ok(fs.existsSync(path.join(root, tab.selectedIconPath)))
  }
})
