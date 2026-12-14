<template>
  <div>
    <h2 class="title">租赁管理</h2>

    <div class="toolbar">
      <select v-model="query.type" @change="load(1)">
        <option value="">全部租赁</option>
        <option value="active">当前租赁中</option>
        <option value="expiring">即将到期（≤30天）</option>
        <option value="expired">已到期</option>
        <option value="checkout_pending">退房处理中</option>
        <option value="completed">已完成</option>
      </select>
    </div>

    <table class="table" v-if="list.length">
      <thead>
        <tr>
          <th>ID</th>
          <th>房源</th>
          <th>租客</th>
          <th>联系电话</th>
          <th>起租日</th>
          <th>到期日</th>
          <th>剩余</th>
          <th>状态</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in list" :key="item.id">
          <td>{{ item.id }}</td>
          <td>{{ item.house_title }}</td>
          <td>{{ item.tenant_name }}</td>
          <td>{{ item.tenant_phone || '-' }}</td>
          <td>{{ item.start_date }}</td>
          <td>{{ item.end_date }}</td>
          <td :class="{ 'expired': item.remaining_days < 0 }">
            {{ item.remaining_days >= 0 ? item.remaining_days + ' 天' : '已到期' }}
          </td>
          <td><StatusBadge :value="item.display_status || item.status" /></td>
        </tr>
      </tbody>
    </table>
    <div v-else class="empty">暂无租赁记录</div>

    <Pagination
      :total="total"
      :page="query.page"
      :page-size="query.page_size"
      @change="load"
      @size-change="(s) => { query.page_size = s; load(1) }"
    />

    <p v-if="message" class="msg">{{ message }}</p>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'
import { landlordRentalList } from '../../api/landlord'
import StatusBadge from '../../components/StatusBadge.vue'
import Pagination from '../../components/Pagination.vue'

const list = ref([])
const total = ref(0)
const message = ref('')
const query = reactive({ type: '', page: 1, page_size: 10 })

async function load(page) {
  query.page = page || 1
  message.value = ''
  try {
    const res = await landlordRentalList({
      type: query.type || undefined,
      page: query.page,
      page_size: query.page_size
    })
    list.value = res.data.list
    total.value = res.data.total
  } catch (e) {
    message.value = e.message
  }
}

onMounted(() => load(1))
</script>

<style scoped>
.title { margin: 0 0 16px; }
.toolbar { margin-bottom: 16px; }
.toolbar select { padding: 7px; border: 1px solid #d0d7de; border-radius: 6px; }
.table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e0e0e0; }
.table th, .table td { padding: 10px 12px; text-align: left; font-size: 13px; border-bottom: 1px solid #f0f0f0; }
.table th { background: #f8f9fa; color: #5f6368; font-weight: 600; }
.expired { color: #c5221f; font-weight: 600; }
.empty { color: #8a8f98; padding: 32px; text-align: center; }
.msg { color: #c5221f; font-size: 13px; margin-top: 12px; }
</style>