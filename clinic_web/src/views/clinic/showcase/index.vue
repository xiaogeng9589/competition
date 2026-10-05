<template>
  <div class="clinic-management-ui">
    <header class="top-bar">
      <div class="brand-area">
        <div class="brand-logo">
          <ArtSvgIcon icon="ri:mountain-line" />
        </div>
        <div class="clinic-current">
          <span>当前门店</span>
          <strong>阳光社区诊所</strong>
        </div>
        <ElButton class="store-switch" link>
          <ArtSvgIcon icon="ri:arrow-down-s-line" />
        </ElButton>
      </div>

      <div class="top-actions">
        <ElButton v-for="item in topActions" :key="item" class="icon-button" text>
          <ArtSvgIcon :icon="item" />
        </ElButton>
        <ElAvatar :size="36" class="user-avatar">林</ElAvatar>
      </div>
    </header>

    <main class="workspace">
      <aside class="icon-rail">
        <div class="rail-top">
          <button
            v-for="item in railItems"
            :key="item.icon"
            class="rail-button"
            :class="{ active: item.active }"
            type="button"
            :aria-label="item.label"
          >
            <ArtSvgIcon :icon="item.icon" />
          </button>
        </div>
        <div class="rail-bottom">
          <button class="rail-button" type="button" aria-label="帮助">
            <ArtSvgIcon icon="ri:question-line" />
          </button>
          <button class="rail-button" type="button" aria-label="返回">
            <ArtSvgIcon icon="ri:reply-line" />
          </button>
        </div>
      </aside>

      <aside class="module-sidebar">
        <button
          v-for="item in moduleMenus"
          :key="item.label"
          class="module-item"
          :class="{ active: item.active }"
          type="button"
        >
          <ArtSvgIcon :icon="item.icon" />
          <span>{{ item.label }}</span>
        </button>
      </aside>

      <section class="content-panel">
        <section class="summary-panel">
          <h1>诊所管理</h1>
          <div class="metric-grid">
            <article v-for="item in metrics" :key="item.label" class="metric-card">
              <div class="metric-icon" :class="item.theme">
                <ArtSvgIcon :icon="item.icon" />
              </div>
              <div>
                <span>{{ item.label }}</span>
                <strong>{{ item.value }}</strong>
                <small
                  >同比 <em>↑ {{ item.delta }}</em></small
                >
              </div>
            </article>
          </div>
        </section>

        <section class="table-panel">
          <ElTabs v-model="activeTab" class="management-tabs app-tab-header">
            <ElTabPane v-for="tab in tabs" :key="tab" :label="tab" :name="tab" />
          </ElTabs>

          <div class="toolbar">
            <div class="toolbar-left">
              <ElInput
                v-model="keyword"
                class="search-input"
                placeholder="请输入科室名称搜索"
                clearable
              />
              <label class="field-label">状态:</label>
              <ElSelect v-model="status" class="filter-select">
                <ElOption label="全部状态" value="all" />
                <ElOption label="启用" value="enabled" />
                <ElOption label="停用" value="disabled" />
              </ElSelect>
              <label class="field-label">类型:</label>
              <ElSelect v-model="departmentType" class="filter-select">
                <ElOption label="全部类型" value="all" />
                <ElOption label="临床科室" value="clinical" />
                <ElOption label="医技科室" value="medical" />
                <ElOption label="辅助科室" value="support" />
              </ElSelect>
            </div>

            <div class="toolbar-actions">
              <ElButton>重置</ElButton>
              <ElButton type="primary">
                <ArtSvgIcon icon="ri:add-line" />
                新建科室
              </ElButton>
              <ElButton class="square-action">
                <ArtSvgIcon icon="ri:refresh-line" />
              </ElButton>
              <ElButton class="square-action">
                <ArtSvgIcon icon="ri:settings-3-line" />
              </ElButton>
            </div>
          </div>

          <ElTable :data="departmentRows" class="department-table" height="470">
            <ElTableColumn prop="name" label="科室名称" min-width="130" />
            <ElTableColumn prop="type" label="科室类型" min-width="130" />
            <ElTableColumn prop="owner" label="负责人" min-width="110" />
            <ElTableColumn prop="staff" label="医护人员" min-width="110" />
            <ElTableColumn label="状态" width="110">
              <template #default="{ row }">
                <ElTag :type="row.status === '启用' ? 'success' : 'danger'" effect="light">
                  {{ row.status }}
                </ElTag>
              </template>
            </ElTableColumn>
            <ElTableColumn prop="sort" label="排序" width="100" />
            <ElTableColumn prop="createdAt" label="创建时间" min-width="180" />
            <ElTableColumn label="操作" width="150" align="center" fixed="right">
              <template #default>
                <div class="row-actions">
                  <ElButton class="table-action edit" text>
                    <ArtSvgIcon icon="ri:pencil-line" />
                  </ElButton>
                  <ElButton class="table-action delete" text>
                    <ArtSvgIcon icon="ri:delete-bin-5-line" />
                  </ElButton>
                </div>
              </template>
            </ElTableColumn>
          </ElTable>

          <footer class="table-footer">
            <span>共 8 条</span>
            <ElPagination
              layout="prev, pager, next, sizes, jumper"
              :total="8"
              :page-size="20"
              :page-sizes="[20, 50, 100]"
              background
            />
          </footer>
        </section>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
  import { ref } from 'vue'

  defineOptions({ name: 'ClinicManagementUi' })

  const activeTab = ref('科室管理')
  const keyword = ref('')
  const status = ref('all')
  const departmentType = ref('all')

  const topActions = [
    'ri:fullscreen-line',
    'ri:translate-2',
    'ri:notification-3-line',
    'ri:folder-2-line',
    'ri:settings-3-line',
    'ri:moon-line'
  ]

  const railItems = [
    { icon: 'ri:home-5-line', label: '首页' },
    { icon: 'ri:hospital-line', label: '诊所管理', active: true },
    { icon: 'ri:stethoscope-line', label: '诊疗' },
    { icon: 'ri:calendar-2-line', label: '排班' },
    { icon: 'ri:user-heart-line', label: '人员' },
    { icon: 'ri:bill-line', label: '价格' },
    { icon: 'ri:archive-line', label: '库存' },
    { icon: 'ri:shield-check-line', label: '合规' },
    { icon: 'ri:user-line', label: '个人' }
  ]

  const moduleMenus = [
    { label: '诊所管理', icon: 'ri:hospital-line', active: true },
    { label: '科室管理', icon: 'ri:node-tree' },
    { label: '人员管理', icon: 'ri:user-3-line' },
    { label: '排班设置', icon: 'ri:calendar-check-line' },
    { label: '角色权限', icon: 'ri:group-line' },
    { label: '服务项目', icon: 'ri:service-line' },
    { label: '价格管理', icon: 'ri:price-tag-3-line' },
    { label: '设备管理', icon: 'ri:device-line' },
    { label: '耗材管理', icon: 'ri:box-3-line' },
    { label: '诊所信息', icon: 'ri:file-list-3-line' },
    { label: '业务设置', icon: 'ri:settings-5-line' },
    { label: '数据统计', icon: 'ri:bar-chart-box-line' }
  ]

  const metrics = [
    { label: '科室数量', value: 8, delta: 2, icon: 'ri:building-4-line', theme: 'blue' },
    { label: '人员总数', value: 24, delta: 5, icon: 'ri:group-line', theme: 'green' },
    { label: '在岗人员', value: 18, delta: 3, icon: 'ri:user-follow-line', theme: 'orange' },
    { label: '服务项目', value: 56, delta: 8, icon: 'ri:clipboard-line', theme: 'purple' },
    { label: '设备数量', value: 32, delta: 4, icon: 'ri:device-line', theme: 'cyan' }
  ]

  const tabs = [
    '科室管理',
    '人员管理',
    '排班设置',
    '角色权限',
    '服务项目',
    '设备管理',
    '耗材管理',
    '诊所信息',
    '业务设置'
  ]

  const departmentRows = [
    ['内科', '临床科室', '张医生', '5人', '启用', 1],
    ['外科', '临床科室', '李医生', '4人', '启用', 2],
    ['妇科', '临床科室', '王医生', '3人', '启用', 3],
    ['儿科', '临床科室', '刘医生', '3人', '启用', 4],
    ['检验科', '医技科室', '赵医生', '2人', '启用', 5],
    ['影像科', '医技科室', '孙医生', '2人', '停用', 6],
    ['药房', '辅助科室', '周药师', '4人', '启用', 7],
    ['护理部', '辅助科室', '陈护士长', '5人', '启用', 8]
  ].map(([name, type, owner, staff, status, sort]) => ({
    name,
    type,
    owner,
    staff,
    status,
    sort,
    createdAt: '2026-01-25 22:09:52'
  }))
</script>

<style scoped lang="scss">
  .clinic-management-ui {
    min-width: 1280px;
    min-height: 100vh;
    color: #101828;
    background:
      radial-gradient(circle at 8% 0%, rgb(219 230 255 / 55%), transparent 28%),
      linear-gradient(180deg, #f8fbff 0%, #f3f6fb 100%);
  }

  .top-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 72px;
    padding: 0 18px 0 16px;
  }

  .brand-area,
  .top-actions,
  .workspace,
  .toolbar,
  .toolbar-left,
  .toolbar-actions,
  .row-actions {
    display: flex;
    align-items: center;
  }

  .brand-logo {
    display: grid;
    width: 48px;
    height: 48px;
    margin-right: 18px;
    color: #fff;
    place-items: center;
    background: linear-gradient(135deg, #5b86ff 0%, #4164df 100%);
    border-radius: 50%;
    box-shadow: 0 12px 22px rgb(65 100 223 / 24%);

    :deep(.svg-icon) {
      width: 22px;
      height: 22px;
    }
  }

  .clinic-current {
    display: grid;
    gap: 3px;

    span {
      font-size: 12px;
      color: #7783a0;
    }

    strong {
      font-size: 16px;
      font-weight: 700;
      color: #111936;
    }
  }

  .store-switch {
    margin-left: 4px;
    color: #7180a5;
  }

  .top-actions {
    gap: 10px;
  }

  .icon-button {
    width: 30px;
    height: 30px;
    padding: 0;
    color: #536283;
    border-radius: 10px;
  }

  .user-avatar {
    margin-left: 4px;
    font-weight: 700;
    background: linear-gradient(135deg, #d8b3a3, #8d5c4b);
  }

  .workspace {
    gap: 10px;
    align-items: stretch;
    height: calc(100vh - 78px);
    min-height: 780px;
    padding: 0 16px 14px;
  }

  .icon-rail,
  .module-sidebar,
  .summary-panel,
  .table-panel {
    border: 1px solid rgb(208 216 231 / 72%);
    box-shadow: 0 14px 34px rgb(47 70 112 / 8%);
  }

  .icon-rail {
    display: flex;
    flex: 0 0 58px;
    flex-direction: column;
    justify-content: space-between;
    padding: 14px 9px;
    background: rgb(255 255 255 / 86%);
    border-radius: 18px;
  }

  .rail-top,
  .rail-bottom {
    display: grid;
    gap: 14px;
  }

  .rail-button {
    display: grid;
    width: 38px;
    height: 38px;
    color: #657492;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 14px;
    place-items: center;

    &.active {
      color: #fff;
      background: #262a5f;
      box-shadow: 0 10px 20px rgb(38 42 95 / 24%);
    }
  }

  .module-sidebar {
    flex: 0 0 170px;
    padding: 54px 12px 18px;
    background: rgb(255 255 255 / 82%);
    border-radius: 12px;
  }

  .module-item {
    display: flex;
    gap: 12px;
    align-items: center;
    width: 100%;
    height: 44px;
    padding: 0 14px;
    margin-bottom: 4px;
    font-size: 14px;
    color: #60708f;
    cursor: pointer;
    background: transparent;
    border: 0;
    border-radius: 0;

    &.active {
      position: relative;
      color: #4775ff;
      background: linear-gradient(90deg, #edf4ff 0%, #f8fbff 100%);

      &::before {
        position: absolute;
        top: 9px;
        left: 0;
        width: 3px;
        height: 26px;
        content: '';
        background: #4775ff;
        border-radius: 3px;
      }
    }
  }

  .content-panel {
    display: grid;
    flex: 1;
    grid-template-rows: 188px minmax(0, 1fr);
    gap: 12px;
    min-width: 0;
  }

  .summary-panel,
  .table-panel {
    background: rgb(255 255 255 / 88%);
    border-radius: 12px;
  }

  .summary-panel {
    padding: 22px 26px;

    h1 {
      margin: 0 0 20px;
      font-size: 18px;
      font-weight: 700;
      color: #111936;
    }
  }

  .metric-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(170px, 1fr));
    gap: 30px;
  }

  .metric-card {
    display: flex;
    gap: 24px;
    align-items: center;
    min-height: 94px;
    padding: 20px 22px;
    background: linear-gradient(180deg, #fff 0%, #fbfdff 100%);
    border: 1px solid #e4eaf4;
    border-radius: 16px;

    span,
    small {
      display: block;
      color: #66728d;
    }

    strong {
      display: block;
      margin: 6px 0 5px;
      font-size: 24px;
      line-height: 1;
      color: #111936;
    }

    em {
      font-style: normal;
      color: #0fb66b;
    }
  }

  .metric-icon {
    display: grid;
    flex: 0 0 58px;
    width: 58px;
    height: 58px;
    font-size: 28px;
    border-radius: 12px;
    place-items: center;

    &.blue {
      color: #2f6df6;
      background: #e9f0ff;
    }

    &.green {
      color: #11b96f;
      background: #e8f8f0;
    }

    &.orange {
      color: #ff8908;
      background: #fff1e2;
    }

    &.purple {
      color: #8b5cf6;
      background: #f0e9ff;
    }

    &.cyan {
      color: #12b8d7;
      background: #e6f9fc;
    }
  }

  .table-panel {
    overflow: hidden;
  }

  .management-tabs {
    padding: 0 24px;
    border-bottom: 1px solid #e7edf6;

    :deep(.el-tabs__header) {
      margin: 0;
    }

    :deep(.el-tabs__nav-wrap::after) {
      display: none;
    }

    :deep(.el-tabs__item) {
      height: 56px;
      padding: 0 24px 0 0;
      font-size: 14px;
      color: #1d2b45;
    }

    :deep(.el-tabs__item.is-active) {
      font-weight: 700;
      color: #356dff;
    }
  }

  .toolbar {
    justify-content: space-between;
    padding: 18px 24px 14px;
  }

  .toolbar-left {
    gap: 14px;
  }

  .search-input {
    width: 300px;
  }

  .filter-select {
    width: 178px;
  }

  .field-label {
    font-size: 14px;
    color: #34415a;
  }

  .toolbar-actions {
    gap: 10px;
  }

  .square-action {
    width: 36px;
    padding: 0;
  }

  .department-table {
    width: calc(100% - 48px);
    margin: 0 24px;
    border-radius: 8px;

    :deep(.el-table__header th) {
      height: 42px;
      font-weight: 700;
      color: #1f2a44;
      background: #f3f6fb;
    }

    :deep(.el-table__row) {
      height: 48px;
      color: #2f3a54;
    }

    :deep(.el-table__cell) {
      border-color: #e9eef6;
    }
  }

  .table-action {
    width: 28px;
    height: 28px;
    padding: 0;
    border-radius: 8px;

    &.edit {
      color: #3b82f6;
      background: #e7f2ff;
    }

    &.delete {
      color: #ff5b64;
      background: #ffecee;
    }
  }

  .table-footer {
    display: flex;
    gap: 18px;
    align-items: center;
    justify-content: center;
    height: 58px;
    font-size: 14px;
    color: #334155;
  }
</style>
