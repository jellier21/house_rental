<template>
  <div>
    <h2 class="title">我的租赁</h2>

    <!-- 当前租赁 -->
    <h3 class="section">当前租赁</h3>
    <div v-if="current" class="current-card">
      <div class="cur-top">
        <span class="house">{{ current.house_title }}</span>
        <StatusBadge :value="current.display_status || current.status" />
      </div>
      <div class="cur-row"><span class="label">房东</span>{{ current.landlord_name }}（{{ current.landlord_phone }}）</div>
      <div class="cur-row"><span class="label">地址</span>{{ current.city }} {{ current.address }}</div>
      <div class="cur-row"><span class="label">租期</span>{{ current.start_date }} ~ {{ current.end_date }}</div>
      <div class="cur-row"><span class="label">租金</span>¥{{ current.rent_amount }}/月 · 押金 ¥{{ current.deposit_amount }}</div>
      <div class="cur-row"><span class="label">剩余</span>{{ current.remaining_days >= 0 ? current.remaining_days + ' 天' : '已过期' }}</div>
      <p v-if="current.display_status === '已到期'" class="expired-tip">
        该租约已到期，请前往「退房」提交退房申请。
        <router-link to="/tenant/checkout">去退房</router-link>
      </p>
    </div>
    <div v-else class="no-current">当前没有租赁中的房源</div>

    <!-- 历史租赁 -->
    <h3 class="section">历史租赁</h3>
    <table class="table" v-if="historyList.length">
      <thead>
        <tr>
          <th>房源</th>
          <th>城市</th>
          <th>房东</th>
          <th>租期</th>
          <th>租金</th>
          <th>状态</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in historyList" :key="item.id">
          <td>{{ item.house_title }}</td>
          <td>{{ item.city }}</td>
          <td>{{ item.landlord_name }}</td>
          <td>{{ item.start_date }} ~ {{ item.end_date }}</td>
          <td>¥{{ item.rent_amount }}/月</td>
          <td><StatusBadge :value="item.display_status || item.status" /></td>
        </tr>
      </tbody>
    </table>
    <div v-else class="no-history">暂无历史租赁</div>

    <Pagination
      :total="historyTotal"
      :page="historyPage"
      page-size="10"
      @change="loadHistory"
    />

    <p v-if="message" class="msg">{{ message }}</p>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { tenantCurrentRental, tenantRentalHistory } from '../../api/tenant'
import StatusBadge from '../../components/StatusBadge.vue'
import Pagination from '../../components/Pagination.vue'

const current = ref(null)
const historyList = ref([])
const historyTotal = ref(0)
const historyPage = ref(1)
const message = ref('')

async function loadCurrent() {
  try {
    const res = await tenantCurrentRental()
    // current_rental 返回单个对象（或 null）
    current.value = res.data
  } catch (e) {
    message.value = e.message
  }
}

async function loadHistory(page) {
  historyPage.value = page || 1
  try {
    const res = await tenantRentalHistory({ page: historyPage.value, page_size: 10 })
    historyList.value = res.data.list
    historyTotal.value = res.data.total
  } catch (e) {
    message.value = e.message
  }
}

onMounted(() => {
  loadCurrent()
  loadHistory(1)
})
</script>

<style scoped>
.title { margin: 0 0 16px; }
.section { margin: 20px 0 12px; font-size: 16px; color: #3c4043; border-left: 3px solid #2e8b57; padding-left: 8px; }
.current-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 10px; padding: 18px 20px; }
.cur-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.house { font-size: 16px; font-weight: 600; }
.cur-row { font-size: 14px; margin: 6px 0; color: #3c4043; }
.cur-row .label { color: #5f6368; width: 70px; display: inline-block; }
.expired-tip { color: #c5221f; font-size: 13px; background: #fce8e6; padding: 8px 12px; border-radius: 6px; margin-top: 10px; }
.expired-tip a { color: #c5221f; font-weight: 600; }
.no-current, .no-history { color: #8a8f98; padding: 24px; text-align: center; background: #fff; border: 1px dashed #e0e0e0; border-radius: 8px; }
.table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e0e0e0; }
.table th, .table td { padding: 10px 12px; text-align: left; font-size: 13px; border-bottom: 1px solid #f0f0f0; }
.table th { background: #f8f9fa; color: #5f6368; font-weight: 600; }
.msg { color: #c5221f; font-size: 13px; margin-top: 12px; }
</style>