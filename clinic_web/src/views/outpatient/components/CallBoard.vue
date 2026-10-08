<template>
  <ElDialog
    v-model="visible"
    title="门诊叫号看板"
    width="800px"
    class="call-board-dialog"
    destroy-on-close
    append-to-body
  >
    <ElScrollbar class="app-dialog-scroll" max-height="calc(85dvh - 160px)"
      ><div class="call-board-container" v-loading="loading">
        <!-- 医生/科室信息头部 -->
        <div class="board-header">
          <div class="doctor-info">
            <ElAvatar :size="60" class="doctor-avatar">
              <ElIcon :size="30"><UserFilled /></ElIcon>
            </ElAvatar>
            <div class="info-text">
              <div class="name-row">
                <span class="doctor-name">{{ doctorName || '当前医生' }}</span>
                <ElTag size="small" type="success" effect="dark" class="status-tag">坐诊中</ElTag>
              </div>
              <div class="dept-row">
                <span class="dept-name">{{ departmentName || '全科室' }}</span>
                <span class="time-display">{{ currentTime }}</span>
              </div>
            </div>
          </div>

          <div class="queue-stats">
            <div class="stat-item">
              <span class="stat-label">等待就诊</span>
              <span class="stat-val waiting">{{ waitingCount }}</span>
              <span class="stat-unit">人</span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat-item">
              <span class="stat-label">今日已诊</span>
              <span class="stat-val completed">{{ completedCount }}</span>
              <span class="stat-unit">人</span>
            </div>
          </div>
        </div>

        <!-- 当前叫号展示大屏区域 -->
        <div class="current-call-display">
          <div class="call-status">请以下患者到诊室就诊</div>
          <div class="calling-patient" v-if="currentPatient">
            <div class="queue-no">{{ currentPatient.queueNo || '--' }}号</div>
            <div class="patient-name">{{ maskName(currentPatient.name) }}</div>
          </div>
          <div class="calling-empty" v-else>
            <span>当前暂无呼叫患者</span>
          </div>
        </div>

        <!-- 等候队列 -->
        <div class="queue-section">
          <div class="section-title">等候队列</div>
          <div class="queue-list" v-if="waitingPatients.length > 0">
            <div
              v-for="(patient, index) in waitingPatients"
              :key="patient.registerId || index"
              class="queue-item"
              @click="handleCallPatient(patient)"
            >
              <div class="queue-item-left">
                <span class="index-num">{{ index + 1 }}</span>
                <span class="queue-item-no">{{ patient.queueNo || '--' }}号</span>
              </div>
              <span class="queue-item-name">{{ maskName(patient.name) }}</span>
              <span class="queue-item-time">等候: {{ getWaitDuration(patient.registerTime) }}</span>
            </div>
          </div>
          <ElEmpty v-else description="当前无人排队" :image-size="60" />
        </div> </div
    ></ElScrollbar>
  </ElDialog>
</template>

<script setup lang="ts">
  import { ref, computed, watch } from 'vue'
  import { UserFilled } from '@element-plus/icons-vue'
  import { fetchSearchRegisters, fetchCallRegister } from '@/api/register'
  import { useUserStore } from '@/store/modules/user'
  import { ElMessage, ElMessageBox } from 'element-plus'

  const emit = defineEmits(['call-success'])

  const userStore = useUserStore()

  const visible = ref(false)
  const loading = ref(false)
  const currentTime = ref('')
  let timer: ReturnType<typeof setInterval> | null = null

  // 诊所和医生信息
  // @ts-expect-error ignore type error
  const doctorName = computed(() => userStore.info?.real_name || userStore.info?.name || '')
  const departmentName = ref('')

  // 队列数据
  const patientList = ref<any[]>([])

  // 正在就诊的患者 (简单逻辑: 状态为"就诊中"的第一个患者或者最新的一条记录)
  const currentPatient = computed(() => {
    return patientList.value.find((p) => p.rawStatus === 2 || p.rawStatus === 5) || null
  })

  // 正在等候的患者
  const waitingPatients = computed(() => {
    return patientList.value.filter((p) => p.rawStatus === 1)
  })

  // 统计信息
  const waitingCount = computed(() => waitingPatients.value.length)
  const completedCount = computed(() => {
    return patientList.value.filter((p) => p.rawStatus === 3).length
  })

  // 暴露打开弹窗方法
  const open = () => {
    visible.value = true
    fetchQueueData()
    startClock()
  }

  // 关闭时清理定时器
  watch(visible, (val) => {
    if (!val && timer) {
      clearInterval(timer)
      timer = null
    }
  })

  // 格式化日期信息
  function formatDate(date: Date): string {
    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
  }

  // 掩码患者姓名 (显示姓氏 + *)
  const maskName = (name: string) => {
    if (!name) return '--'
    if (name.length <= 1) return name
    if (name.length === 2) return name.charAt(0) + '*'
    return name.charAt(0) + '*'.repeat(name.length - 2) + name.charAt(name.length - 1)
  }

  // 计算等待时间
  const getWaitDuration = (registerTime: string) => {
    if (!registerTime) return '--'
    const regTime = new Date(registerTime).getTime()
    const now = new Date().getTime()
    const diff = Math.max(0, now - regTime)

    // 转成分钟
    const mins = Math.floor(diff / 60000)
    if (mins < 60) {
      return `${mins}分钟`
    } else {
      const hours = Math.floor(mins / 60)
      const remainMins = mins % 60
      return `${hours}小时${remainMins}分钟`
    }
  }

  // 时钟
  const startClock = () => {
    const updateTime = () => {
      const now = new Date()
      currentTime.value = now.toLocaleTimeString('zh-CN', { hour12: false })
    }
    updateTime()
    timer = setInterval(updateTime, 1000)
  }

  // 获取排队数据 (复用挂号列表接口，只取当天的)
  const fetchQueueData = async () => {
    if (loading.value) return
    loading.value = true

    try {
      const today = formatDate(new Date())
      const params: any = {
        size: 200, // 取足够多能够覆盖一天
        start_date: today,
        end_date: today
      }

      const response: any = await fetchSearchRegisters(params)
      const rawList = response?.list || []

      // 取出当天第一条记录里的科室名称
      if (rawList.length > 0 && !departmentName.value) {
        departmentName.value = rawList[0]?.department?.name || ''
      }

      patientList.value = rawList.map((register: any) => ({
        id: register.patient.id,
        registerId: register.id,
        name: register.patient.name,
        queueNo: register.queue_no,
        registerTime: register.register_time,
        rawStatus: register.status
      }))
    } catch (error) {
      console.error('获取排队数据失败:', error)
    } finally {
      loading.value = false
    }
  }

  // 叫号患者
  const handleCallPatient = (patient: any) => {
    if (!patient.registerId) return
    ElMessageBox.confirm(
      `是否叫号该患者 ${patient.name}（${patient.queueNo || '--'}号）？`,
      '提示',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )
      .then(async () => {
        try {
          loading.value = true
          await fetchCallRegister(patient.registerId)
          ElMessage.success('叫号成功')
          loading.value = false
          await fetchQueueData()
          emit('call-success', patient)
        } catch (error) {
          console.error('叫号失败:', error)
          loading.value = false
        }
      })
      .catch(() => {})
  }

  defineExpose({ open })
</script>

<style scoped lang="scss">
  .call-board-container {
    padding: 0 10px 10px;

    .board-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: linear-gradient(to right, var(--el-color-primary-light-9), #ffffff);
      padding: 20px;
      border-radius: 12px;
      margin-bottom: 24px;
      border: 1px solid var(--el-border-color-lighter);

      .doctor-info {
        display: flex;
        align-items: center;
        gap: 16px;

        .doctor-avatar {
          background: var(--el-color-primary);
          color: white;
        }

        .info-text {
          .name-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;

            .doctor-name {
              font-size: 24px;
              font-weight: 600;
              color: var(--el-text-color-primary);
            }
          }

          .dept-row {
            display: flex;
            align-items: center;
            gap: 16px;

            .dept-name {
              font-size: 16px;
              color: var(--el-text-color-regular);
              background: var(--el-fill-color);
              padding: 2px 10px;
              border-radius: 14px;
            }

            .time-display {
              font-family: monospace;
              font-size: 18px;
              color: var(--el-color-primary);
              font-weight: 600;
            }
          }
        }
      }

      .queue-stats {
        display: flex;
        align-items: center;
        background: white;
        padding: 12px 24px;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);

        .stat-item {
          display: flex;
          flex-direction: column;
          align-items: center;

          .stat-label {
            font-size: 13px;
            color: var(--el-text-color-secondary);
            margin-bottom: 4px;
          }

          .stat-val {
            font-size: 28px;
            font-weight: bold;
            line-height: 1;

            &.waiting {
              color: var(--el-color-danger);
            }
            &.completed {
              color: var(--el-color-success);
            }
          }

          .stat-unit {
            font-size: 12px;
            color: var(--el-text-color-placeholder);
            margin-top: 4px;
          }
        }

        .stat-divider {
          width: 1px;
          height: 40px;
          background: var(--el-border-color-light);
          margin: 0 24px;
        }
      }
    }

    .current-call-display {
      background: linear-gradient(135deg, var(--el-color-primary) 0%, #3a6df0 100%);
      border-radius: 16px;
      padding: 30px;
      text-align: center;
      color: white;
      margin-bottom: 24px;
      box-shadow: 0 8px 20px rgba(var(--el-color-primary-rgb), 0.3);

      .call-status {
        font-size: 18px;
        opacity: 0.9;
        margin-bottom: 16px;
        letter-spacing: 2px;
      }

      .calling-patient {
        display: flex;
        align-items: baseline;
        justify-content: center;
        gap: 24px;

        .queue-no {
          font-size: 56px;
          font-weight: bold;
          font-family: 'Arial', sans-serif;
          color: #ffda00;
          text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .patient-name {
          font-size: 48px;
          font-weight: 600;
          letter-spacing: 4px;
        }
      }

      .calling-empty {
        font-size: 24px;
        padding: 20px 0;
        opacity: 0.8;
      }
    }

    .queue-section {
      background: var(--el-bg-color);
      border-radius: 12px;
      border: 1px solid var(--el-border-color-lighter);

      .section-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--el-text-color-primary);
        padding: 16px 20px;
        border-bottom: 1px solid var(--el-border-color-lighter);
        display: flex;
        align-items: center;
        gap: 8px;

        &::before {
          content: '';
          width: 4px;
          height: 16px;
          background: var(--el-color-primary);
          border-radius: 2px;
        }
      }

      .queue-list {
        padding: 12px 20px;
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;

        .queue-item {
          display: flex;
          align-items: center;
          justify-content: space-between;
          padding: 12px 16px;
          background: var(--el-fill-color-light);
          border-radius: 8px;
          transition: all 0.2s;
          cursor: pointer;

          &:hover {
            background: var(--el-color-primary-light-9);
            transform: translateY(-2px);
          }

          .queue-item-left {
            display: flex;
            align-items: center;
            gap: 12px;

            .index-num {
              width: 24px;
              height: 24px;
              background: var(--el-color-info-light-7);
              color: var(--el-text-color-regular);
              border-radius: 50%;
              display: flex;
              align-items: center;
              justify-content: center;
              font-size: 12px;
              font-weight: bold;
            }

            .queue-item-no {
              font-size: 18px;
              font-weight: bold;
              color: var(--el-color-primary);
            }
          }

          .queue-item-name {
            flex: 1;
            margin: 0 16px;
            font-size: 16px;
            font-weight: 500;
            color: var(--el-text-color-primary);
          }

          .queue-item-time {
            font-size: 13px;
            color: var(--el-text-color-secondary);
          }
        }
      }
    }
  }
</style>
