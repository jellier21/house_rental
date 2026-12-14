<template>
  <div v-if="house">
    <h2 class="title">{{ house.title }}</h2>
    <p class="back-link"><router-link to="/tenant/houses">← 返回房源列表</router-link></p>

    <div class="detail">
      <div class="left">
        <div class="img-box">
          <img v-if="house.main_image" :src="mainImageUrl(house)" alt="" class="big-img" />
          <div v-else class="no-img">暂无图片</div>
        </div>
        <table class="info-table">
          <tbody>
            <tr><td class="label">城市</td><td>{{ house.city }}</td></tr>
            <tr><td class="label">地址</td><td>{{ house.address }}</td></tr>
            <tr><td class="label">户型</td><td>{{ house.room_type }}</td></tr>
            <tr><td class="label">面积</td><td>{{ house.area }}㎡</td></tr>
            <tr><td class="label">租金</td><td class="rent">¥{{ house.rent }} / 月</td></tr>
            <tr><td class="label">押金</td><td>¥{{ house.deposit }}</td></tr>
            <tr><td class="label">发布房主</td><td>{{ house.landlord_name }}（{{ house.landlord_phone }}）</td></tr>
          </tbody>
        </table>
        <div class="desc-title">房源描述</div>
        <p class="desc">{{ house.description || '暂无描述' }}</p>
      </div>

      <!-- 申请表单 -->
      <div class="right">
        <div class="apply-card">
          <h3>申请租房</h3>
          <div class="field">
            <label>期望入住日期</label>
            <input v-model="form.expected_move_in_date" type="date" :min="today" />
          </div>
          <div class="field">
            <label>租期（1-60 个月）</label>
            <input v-model.number="form.rental_months" type="number" min="1" max="60" placeholder="如 12" />
          </div>
          <div class="field">
            <label>申请说明（选填）</label>
            <textarea v-model.trim="form.message" maxlength="500" placeholder="收入、职业、入住时间等"></textarea>
          </div>
          <p v-if="applyMsg" class="msg">{{ applyMsg }}</p>
          <button class="btn-apply" :disabled="applying" @click="submitApplication">
            {{ applying ? '提交中…' : '提交申请' }}
          </button>
        </div>
      </div>
    </div>
  </div>
  <div v-else class="loading">加载中…</div>
</template>

<script setup>
import { reactive, ref, computed, onMounted } from 'vue'
import { tenantHouseDetail, tenantApplicationAdd } from '../../api/tenant'

const API_BASE = import.meta.env.VITE_API_BASE_URL || '/backend'

const props = defineProps({ id: { type: String, required: true } })
const house = ref(null)
const applying = ref(false)
const applyMsg = ref('')
const form = reactive({ expected_move_in_date: '', rental_months: '', message: '' })

const today = new Date().toISOString().slice(0, 10)
const mainImageUrl = (item) => (API_BASE === '/backend' ? '' : API_BASE) + item.main_image

onMounted(async () => {
  try {
    const res = await tenantHouseDetail(props.id)
    house.value = res.data
  } catch (e) {
    applyMsg.value = e.message
    house.value = null
  }
})

async function submitApplication() {
  applyMsg.value = ''
  if (!form.expected_move_in_date) {
    applyMsg.value = '请选择期望入住日期'
    return
  }
  if (!form.rental_months || form.rental_months < 1 || form.rental_months > 60) {
    applyMsg.value = '租期需在 1-60 个月之间'
    return
  }
  applying.value = true
  try {
    await tenantApplicationAdd({
      house_id: props.id,
      expected_move_in_date: form.expected_move_in_date,
      rental_months: form.rental_months,
      message: form.message
    })
    window.alert('申请已提交，请等待房主处理')
    form.expected_move_in_date = ''
    form.rental_months = ''
    form.message = ''
  } catch (e) {
    applyMsg.value = e.message
  } finally {
    applying.value = false
  }
}
</script>

<style scoped>
.title { margin: 0 0 8px; }
.back-link { margin: 0 0 16px; }
.back-link a { color: #5f6368; text-decoration: none; font-size: 13px; }
.back-link a:hover { color: #2e8b57; }
.detail { display: flex; gap: 24px; align-items: flex-start; }
.left { flex: 1; background: #fff; border: 1px solid #e0e0e0; border-radius: 10px; padding: 20px; }
.img-box { height: 220px; border-radius: 8px; overflow: hidden; background: #f1f3f4; }
.big-img { width: 100%; height: 100%; object-fit: cover; }
.no-img { display: flex; align-items: center; justify-content: center; height: 100%; color: #b0b6c0; }
.info-table { width: 100%; margin-top: 16px; border-collapse: collapse; }
.info-table td { padding: 8px 12px; font-size: 14px; border-bottom: 1px solid #f5f5f5; }
.info-table .label { color: #5f6368; width: 90px; }
.rent { color: #d93025; font-weight: 700; font-size: 18px; }
.desc-title { margin-top: 18px; font-weight: 600; font-size: 15px; border-left: 3px solid #2e8b57; padding-left: 8px; }
.desc { color: #3c4043; line-height: 1.7; font-size: 14px; }
.right { width: 320px; }
.apply-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 10px; padding: 20px; }
.apply-card h3 { margin: 0 0 16px; }
.field { margin-bottom: 14px; }
.field label { display: block; margin-bottom: 6px; font-size: 13px; color: #5f6368; }
.field input, .field textarea {
  width: 100%; box-sizing: border-box; padding: 8px 10px;
  border: 1px solid #d0d7de; border-radius: 6px; font-size: 14px;
}
.field textarea { resize: vertical; min-height: 72px; }
.btn-apply { width: 100%; padding: 10px; background: #2e8b57; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 15px; }
.btn-apply:disabled { opacity: 0.6; cursor: not-allowed; }
.msg, .applyMsg { color: #c5221f; font-size: 13px; margin: 8px 0 0; }
.loading { color: #8a8f98; padding: 40px; text-align: center; }
</style>