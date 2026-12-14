<template>
  <div>
    <h2 class="title">退房申请</h2>

    <div class="row">
      <!-- 左侧：当前租赁信息 + 提交退房 -->
      <div class="left">
        <h3 class="section">当前租约</h3>
        <div v-if="current" class="current-card">
          <div class="cur-top">
            <span class="house">{{ current.house_title }}</span>
            <StatusBadge :value="current.display_status || current.status" />
          </div>
          <div class="cur-row"><span class="label">地址</span>{{ current.city }} {{ current.address }}</div>
          <div class="cur-row"><span class="label">租期</span>{{ current.start_date }} ~ {{ current.end_date }}</div>
          <div class="cur-row"><span class="label">租金</span>¥{{ current.rent_amount }}/月</div>

          <!-- 已提交退房：提示处理中 -->
          <div v-if="current.status === 'checkout_pending'" class="pending-tip">
            你已提交退房申请，正在等待房主处理，可稍后刷新查看结果。
          </div>

          <!-- 可退房：显示表单 -->
          <div v-else class="apply-box">
            <div class="field">
              <label>退房原因</label>
              <textarea v-model.trim="reason" maxlength="500" placeholder="请填写退房原因"></textarea>
            </div>
            <p v-if="checkoutMsg" class="msg">{{ checkoutMsg }}</p>
            <button class="btn-submit" :disabled="submitting" @click="submitCheckout">
              {{ submitting ? '提交中…' : '提交退房申请' }}
            </button>
          </div>
        </div>
        <div v-else class="no-current">当前没有可退房的租赁</div>
      </div>

      <!-- 右侧：退房历史（本会话提交过的记录） -->
      <div class="right">
        <h3 class="section">退房记录</h3>
        <div v-for="co in records" :key="co.id" class="co-item">
          <div class="co-top">
            <span>{{ co.house_title }} · {{ co.created_at }}</span>
            <StatusBadge :value="co.status" />
          </div>
          <div class="co-reason">原因：{{ co.reason || '-' }}</div>
          <div v-if="co.landlord_remark" class="co-remark">房主备注：{{ co.landlord_remark }}</div>
          <div v-if="co.handled_at" class="co-time">处理时间：{{ co.handled_at }}</div>
        </div>
        <div v-if="records.length === 0" class="no-current">暂无退房记录</div>
        <p class="hint">说明：为便于查看，本页记录你本次会话内提交过的退房申请。历史退房可在「我的租赁 - 历史租赁」中查看已完成记录。</p>
      </div>
    </div>

    <p v-if="message" class="msg">{{ message }}</p>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import {
  tenantCurrentRental,
  tenantCheckoutAdd,
  tenantCheckoutDetail
} from '../../api/tenant'
import StatusBadge from '../../components/StatusBadge.vue'

const current = ref(null)
const reason = ref('')
const submitting = ref(false)
const checkoutMsg = ref('')
const message = ref('')
// 本会话内提交过的退房申请（含处理结果）
const records = ref([])

async function loadCurrent() {
  try {
    const res = await tenantCurrentRental()
    current.value = res.data
    // 若当前租约是退房处理中，尝试拉取详情补充到记录
    if (res.data && res.data.status === 'checkout_pending') {
      // checkout_detail 需要 checkout_id，这里不硬猜；仅展示处理中状态
    }
  } catch (e) {
    message.value = e.message
  }
}

async function submitCheckout() {
  checkoutMsg.value = ''
  if (!reason.value.trim()) {
    checkoutMsg.value = '请填写退房原因'
    return
  }
  submitting.value = true
  try {
    const res = await tenantCheckoutAdd(reason.value)
    const checkoutId = res.data.checkout_id
    // 提交后立即拉详情用于展示
    const detail = await tenantCheckoutDetail(checkoutId)
    records.value = [detail.data, ...records.value]
    reason.value = ''
    await loadCurrent()
    window.alert('退房申请已提交，请等待房主处理')
  } catch (e) {
    checkoutMsg.value = e.message
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  loadCurrent()
})
</script>

<style scoped>
.title { margin: 0 0 16px; }
.row { display: flex; gap: 24px; align-items: flex-start; flex-wrap: wrap; }
.left, .right { flex: 1; min-width: 320px; }
.section { margin: 0 0 12px; font-size: 15px; color: #3c4043; border-left: 3px solid #2e8b57; padding-left: 8px; }
.current-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 10px; padding: 18px 20px; }
.cur-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.house { font-size: 15px; font-weight: 600; }
.cur-row { font-size: 14px; margin: 6px 0; color: #3c4043; }
.cur-row .label { color: #5f6368; width: 70px; display: inline-block; }
.apply-box { margin-top: 16px; }
.field label { display: block; margin-bottom: 6px; font-size: 13px; color: #5f6368; text-align: left; }
.field textarea { width: 100%; box-sizing: border-box; padding: 8px 10px; border: 1px solid #d0d7de; border-radius: 6px; resize: vertical; min-height: 80px; }
.btn-submit { margin-top: 8px; padding: 9px 18px; background: #c5221f; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; }
.btn-submit:disabled { opacity: 0.6; cursor: not-allowed; }
.pending-tip { color: #b06000; font-size: 13px; background: #fef7e0; padding: 8px 12px; border-radius: 6px; margin-top: 12px; }
.co-item { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 12px 16px; margin-bottom: 10px; }
.co-top { display: flex; justify-content: space-between; align-items: center; font-size: 13px; }
.co-reason { font-size: 13px; color: #3c4043; margin-top: 6px; }
.co-remark { font-size: 12px; color: #b06000; margin-top: 4px; }
.co-time { font-size: 12px; color: #8a8f98; margin-top: 4px; }
.no-current { color: #8a8f98; padding: 24px; text-align: center; background: #fff; border: 1px dashed #e0e0e0; border-radius: 8px; font-size: 13px; }
.msg { color: #c5221f; font-size: 13px; margin-top: 8px; }
.hint { color: #8a8f98; font-size: 12px; margin-top: 12px; line-height: 1.6; }
</style>