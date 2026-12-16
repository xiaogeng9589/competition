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
  }).outputText, { exports, wx, Error, Promise, encodeURIComponent })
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
test('format helpers mask phone, compute weekday, decorate register and check history', () => {
  const { maskPhone, weekdayLabel, decorateRegister, isPositiveHistory } = load('utils/format.ts')
  assert.equal(maskPhone('19900000901'), '199****0901')
  assert.equal(weekdayLabel('2026-11-30'), '周一')
  const reg = decorateRegister({
    visit_date: '2026-11-30',
    period_label: '上午',
    visit_time: null,
    status: 1
  })
  assert.equal(reg.tone, 'primary')
  assert.ok(reg.whenLabel.includes('11-30 周一 上午'))
  assert.equal(isPositiveHistory('无已知过敏史'), false)
  assert.equal(isPositiveHistory('青霉素'), true)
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
test('register and profile API helpers send expected methods and surface validation errors', async () => {
  const calls = []
  const api = load('api/portal.ts', {
    getStorageSync: () => 'tok',
    request: o => {
      calls.push({ url: o.url, method: o.method, data: o.data })
      if (o.url.endsWith('/profile')) {
        o.success({ statusCode: 200, data: { data: { profile: { name: '小禾', allergy_history: '青霉素' } } } })
      } else if (o.url.endsWith('/registers')) {
        o.success({ statusCode: 422, data: { errors: { visit_date: ['您当天已预约该医生，请勿重复挂号'] } } })
      } else {
        o.success({ statusCode: 200, data: { data: { register: { id: 9, status: 4 } } } })
      }
    }
  })
  const updated = await api.updateProfile({ allergy_history: '青霉素' })
  assert.equal(updated.profile.allergy_history, '青霉素')
  assert.equal(calls[0].method, 'PUT')
  await assert.rejects(
    api.createRegister({ doctor_id: 3, visit_date: '2026-11-29', time_period: 'am' }),
    /请勿重复挂号/
  )
  const cancelled = await api.cancelRegister(9)
  assert.equal(cancelled.register.status, 4)
  assert.ok(calls[2].url.endsWith('/registers/9/cancel'))
})
test('asset URL resolver and photo labels handle relative and absolute paths', () => {
  const { resolveAssetUrl, photoTypeLabel } = load('api/portal.ts', {})
  assert.equal(resolveAssetUrl(''), '')
  assert.equal(resolveAssetUrl('/storage/avatars/1/doc.jpg'), 'http://127.0.0.1:3006/storage/avatars/1/doc.jpg')
  assert.equal(resolveAssetUrl('https://cdn.example.com/a.png'), 'https://cdn.example.com/a.png')
  assert.equal(photoTypeLabel('front'), '门面照片')
  assert.equal(photoTypeLabel('interior'), '室内照片')
  assert.equal(photoTypeLabel('other'), '其他照片')
})
test('all pages, TDesign imports, tab icons and UI regression guards pass', () => {
  const app = JSON.parse(fs.readFileSync(path.join(root, 'app.json'), 'utf8'))
  const forbiddenTags = ['<t-button', '<t-input', '<t-cell', '<t-tag', '<t-empty', '<t-checkbox', '<t-textarea']
  const checkFiles = []
  for (const page of app.pages) {
    for (const ext of ['ts', 'json', 'wxml', 'wxss']) {
      assert.ok(fs.existsSync(path.join(root, `${page}.${ext}`)), `${page}.${ext}`)
    }
    checkFiles.push(`${page}.wxml`, `${page}.json`, `${page}.ts`)
    const config = JSON.parse(fs.readFileSync(path.join(root, page + '.json'), 'utf8'))
    for (const [tag, src] of Object.entries(config.usingComponents || {})) {
      if (tag.startsWith('t-')) assert.ok(fs.existsSync(path.join(root, 'miniprogram_npm', src + '.json')), src)
    }
  }
  const compDir = path.join(root, 'components')
  for (const name of fs.readdirSync(compDir)) {
    const sub = path.join(compDir, name)
    if (!fs.statSync(sub).isDirectory()) continue
    checkFiles.push(`components/${name}/${name}.wxml`, `components/${name}/${name}.json`, `components/${name}/${name}.ts`)
    const config = JSON.parse(fs.readFileSync(path.join(sub, `${name}.json`), 'utf8'))
    for (const [tag, src] of Object.entries(config.usingComponents || {})) {
      if (tag.startsWith('t-')) assert.ok(fs.existsSync(path.join(root, 'miniprogram_npm', src + '.json')), src)
    }
  }
  for (const rel of checkFiles) {
    const content = fs.readFileSync(path.join(root, rel), 'utf8')
    assert.ok(!content.includes('桂诊云'), `forbidden brand name in ${rel}`)
    assert.ok(!content.includes('&amp;'), `forbidden HTML entity &amp; in ${rel}`)
    if (rel.endsWith('.wxml')) {
      for (const tag of forbiddenTags) {
        assert.ok(!content.includes(tag), `forbidden tag ${tag} in ${rel}`)
      }
    }
  }
  for (const tab of app.tabBar.list) {
    assert.ok(fs.existsSync(path.join(root, tab.iconPath)))
    assert.ok(fs.existsSync(path.join(root, tab.selectedIconPath)))
  }
})

test('AI and human replies share doctor identity and retain per-message source after handoff', () => {
  let page
  const file = path.join(root, 'pages/ai-doctor/ai-doctor')
  const api = load('api/portal.ts')
  vm.runInNewContext(ts.transpileModule(fs.readFileSync(file + '.ts', 'utf8'), {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2020 }
  }).outputText, { exports: {}, require: () => api, Page: config => { page = config } })
  page.setData = patch => Object.assign(page.data, patch)
  page.applyPayload({
    session: { status: 'human_active' },
    doctor: { name: '林医生', avatar: 'https://example.org/doctor.jpg' },
    messages: [
      { id: 1, sender_type: 'ai', sender_name: '林医生的 AI 助手' },
      { id: 2, sender_type: 'ai', sender_name: '林医生' },
      { id: 3, sender_type: 'staff', sender_name: '林医生' }
    ]
  })
  const messages = page.data.messages
  assert.ok(messages.every(m => m.senderLabel === '林医生' && m.senderAvatar === page.data.doctorAvatar))
  assert.deepEqual(Array.from(messages, m => m.sender_type), ['ai', 'ai', 'staff'])
  assert.match(fs.readFileSync(file + '.wxml', 'utf8'), /wx:if="{{item.sender_type === 'ai'}}" class="ai-reply-tag">AI 回复/)
})

test('simulator recovers an empty home stack once and preserves launch parameters', () => {
  const source = ts.transpileModule(fs.readFileSync(path.join(root, 'app.ts'), 'utf8'), {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2020 }
  }).outputText
  function launch(platform, path, pages) {
    let app
    const timers = []
    const urls = []
    vm.runInNewContext(source, {
      App: options => { app = options },
      wx: { getDeviceInfo: () => ({ platform }), reLaunch: opts => urls.push(opts.url) },
      getCurrentPages: () => pages,
      setTimeout: callback => timers.push(callback)
    })
    app.onLaunch({ path, query: { clinic_id: '3', scene: 'c=3&from=入口' } })
    assert.ok(timers.length <= 1)
    if (timers.length) timers.shift()()
    assert.equal(timers.length, 0)
    return urls
  }
  const home = 'pages/index/index'
  assert.deepEqual(launch('devtools', home, []), [
    '/' + home + '?clinic_id=3&scene=' + encodeURIComponent('c=3&from=入口')
  ])
  assert.deepEqual(launch('devtools', home, [{ route: home }]), [])
  assert.deepEqual(launch('devtools', home, [{ route: 'pages/visits/visits' }]), [])
  assert.deepEqual(launch('devtools', 'pages/register/register', []), [])
  for (const platform of ['ios', 'android']) assert.deepEqual(launch(platform, home, []), [])
})
