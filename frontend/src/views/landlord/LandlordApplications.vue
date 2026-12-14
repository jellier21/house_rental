<template>
  <div>
    <h2 class="title">租房申请</h2>

    <div class="toolbar">
      <select v-model="query.status" @change="load(1)">
        <option value="">全部状态</option>
        <option value="pending">待处理</option>
        <option value="approved">已通过</option>
        <option value="rejected">已拒绝</option>
        <option value="cancelled">已取消</option>
      </select>
    </div>

    <table class="table" v-if="list.length">
      <thead>
        <tr>
          <th>ID</th>
          <th>房源</th>
          <th>租客</th>
          <th>联系电话</th>
          <th>期望入住</th>
          <th>租期</th>
          <th>留言</th>
          <th>状态</th>
          <th>操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in list" :key="item.id">
          <td>{{ item.id }}</td>
          <td>{{ item.house_title }}</td>
          <td>{{ item.tenant_name }}</td>
          <td>{{ item.tenant_phone || '-' }}</td>
          <td>{{ item.expected_move_in_date }}</td>
          <td>{{ item.rental_months }} 个月</td>
          <td class="msg-cell">{{ item.message || '-' }}</td>
          <td><StatusBadge :value="item.status" /></td>
          <td class="ops">
            <template v-if="item.status === 'pending'">
              <button class="btn-ok" @click="handle(item, 'approve')">同意</button>
              <button class="btn-danger" @click="handle(item, 'reject')">拒绝</button>
            </template>
            <span v-else class="remark">{{ item.landlord_remark || '' }}</span>
          </td>
        </tr>
      </tbody>
    </table>
    <div v-else class="empty">暂无申请</div>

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
import { landlordApplicationList, landlordApplicationHandle } from '../../api/landlord'
import StatusBadge from '../../components/StatusBadge.vue'
import Pagination from '../../components/Pagination.vue'

const list = ref([])
const total = ref(0)
const message = ref('')
const query = reactive({ status: '', page: 1, page_size: 10 })

async function load(page) {
  query.page = page || 1
  message.value = ''
  try {
    const res = await landlordApplicationList({
      status: query.status || undefined,
      page: query.page,
      page_size: query.page_size
    })
    list.value = res.data.list
    total.value = res.data.total
  } catch (e) {
    message.value = e.message
  }
}

async function handle(item, action) {
  const actionText = action === 'approve' ? '同意' : '拒绝'
  let remark = ''
  if (action === 'reject') {
    remark = window.prompt('请填写拒绝理由（可留空）', '') || ''
  }
  if (!window.confirm(`确定要${actionText}租客「${item.tenant_name}」对「${item.house_title}」的申请吗？`)) {
    return
  }
  message.value = ''
  try {
    await landlordApplicationHandle({
      application_id: item.id,
      action,
      remark: remark || undefined
    })
    await load(query.page)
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
.msg-cell { max-width: 160px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ops { display: flex; gap: 8px; align-items: center; }
.btn-ok { background: #e6f4ea; color: #137333; border: none; padding: 4px 10px; border-radius: 5px; cursor: pointer; font-size: 12px; }
.btn-danger { background: #fce8e6; color: #c5221f; border: none; padding: 4px 10px; border-radius: 5px; cursor: pointer; font-size: 12px; }
.remark { color: #5f6368; font-size: 12px; }
.empty { color: #8a8f98; padding: 32px; text-align: center; }
.msg { color: #c5221f; font-size: 13px; margin-top: 12px; }
</style>