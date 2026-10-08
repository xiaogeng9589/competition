<script setup lang="ts">
  interface FamilyMember {
    patient_id: number
    relationship: string
    name: string
    phone?: string
  }

  defineProps<{
    familyMembers: FamilyMember[]
    canEditFamily: boolean
    saving: boolean
  }>()

  const emit = defineEmits<{
    addMember: []
    removeMember: [member: FamilyMember]
  }>()

  function maskPhone(phone?: string) {
    return phone?.replace(/^(\d{3})\d{4}(\d{4})$/, '$1****$2') || '未记录手机号'
  }
</script>

<template>
  <div class="profile-details">
    <section class="detail-section art-card-sm family" aria-labelledby="patient-family-heading">
      <header class="section-heading">
        <span class="section-icon"><ArtSvgIcon icon="ri:group-line" /></span>
        <h3 id="patient-family-heading">家庭成员</h3>
        <span v-if="familyMembers.length" class="member-count">{{ familyMembers.length }} 人</span>
        <ElButton
          v-if="canEditFamily"
          class="add-member"
          type="primary"
          text
          :disabled="saving"
          @click="emit('addMember')"
        >
          <ArtSvgIcon icon="ri:add-line" />
          <span>添加成员</span>
        </ElButton>
      </header>
      <div v-if="familyMembers.length" class="family-list">
        <div v-for="member in familyMembers" :key="member.patient_id" class="family-row">
          <span class="family-avatar"><ArtSvgIcon icon="ri:user-3-line" /></span>
          <div class="family-details">
            <div class="family-name">
              <strong>{{ member.name }}</strong>
              <ElTag size="small" type="info" effect="plain">{{ member.relationship }}</ElTag>
            </div>
            <span>{{ maskPhone(member.phone) }}</span>
          </div>
          <ElButton
            v-if="canEditFamily"
            text
            :disabled="saving"
            @click="emit('removeMember', member)"
            >解除关联</ElButton
          >
        </div>
      </div>
      <div v-else class="family-empty">
        <span class="empty-icon"><ArtSvgIcon icon="ri:group-line" /></span>
        <div>
          <p>暂无家庭成员</p>
          <span>{{ canEditFamily ? '关联已有患者，方便查看家庭关系' : '尚未关联家庭成员' }}</span>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped lang="scss">
  .profile-details {
    display: grid;
    align-content: start;
    align-items: start;
    flex: 0 0 auto;
    gap: 16px;
    height: auto;
    min-width: 0;
  }

  .detail-section {
    height: auto;
    min-width: 0;
    padding: 16px;
    background: var(--el-bg-color);
  }

  .section-heading {
    display: flex;
    gap: 10px;
    align-items: center;
    min-height: 32px;
    margin-bottom: 12px;

    h3 {
      margin: 0;
      font-size: 15px;
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }

  .section-icon,
  .family-avatar,
  .empty-icon {
    display: grid;
    flex-shrink: 0;
    place-items: center;
    width: 32px;
    height: 32px;
    font-size: 18px;
    color: var(--el-color-primary);
    background: var(--el-color-primary-light-9);
    border-radius: 10px;
  }

  .member-count {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .add-member {
    gap: 4px;
    margin-left: auto;
  }

  .family-list {
    display: grid;
    gap: 10px;
  }

  .family-row {
    display: flex;
    gap: 12px;
    align-items: center;
    padding: 14px;
    background: var(--el-fill-color-light);
    border-radius: 8px;
  }

  .family-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
  }

  .family-details {
    display: grid;
    flex: 1;
    gap: 6px;
    min-width: 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    overflow-wrap: anywhere;
  }

  .family-name {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;

    strong {
      font-size: 14px;
      color: var(--el-text-color-primary);
    }
  }

  .family-empty {
    display: flex;
    gap: 14px;
    align-items: center;
    padding: 12px 16px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    background: var(--el-fill-color-light);
    border-radius: 8px;

    p {
      margin: 0 0 5px;
      font-size: 14px;
      color: var(--el-text-color-regular);
    }
  }

  .empty-icon {
    width: 42px;
    height: 42px;
    font-size: 22px;
    color: var(--el-text-color-placeholder);
    background: var(--el-bg-color);
  }

  @media (width <= 720px) {
    .detail-section {
      padding: 16px;
    }

    .family-row {
      flex-wrap: wrap;
    }
  }
</style>
