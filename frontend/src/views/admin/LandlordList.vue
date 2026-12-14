<template>
  <div>
    <h2 class="title">房主管理</h2>

    <!-- 搜索/筛选 -->
    <div class="toolbar">
      <input v-model.trim="query.keyword" placeholder="搜索用户名/姓名/手机" @keyup.enter="load(1)" />
      <select v-model="query.status" @change="load(1)">
        <option value="">全部状态</option>
        <option value="1">启用</option>
        <option value="0">禁用</option>
      </select>
      <button class="btn-search" @click="load(1)">搜索</button>
      <router-link to="/admin/landlords/new" class="btn-add">+ 添加房主</router-link>
    </div>

    <!-- 列表 -->
    <table class="table" v-if="list.length">
      <thead>
        <tr>
          <th>ID</th>
          <th>用户名</th>
          <th>姓名</th>
          <th>手机</th>
          <th>邮箱</th>
          <th>状态</th>
          <th>创建时间</th>
          <th>操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in list" :key="item.id">
          <td>{{ item.id }}</td>
          <td>{{ item.username }}</td>
          <td>{{ item.name || '-' }}</td>
          <td>{{ item.phone || '-' }}</td>
          <td>{{ item.email || '-' }}</td>
          <td><StatusBadge :value="item.status" /></td>
          <td>{{ item.created_at }}</td>
          <td class="ops">
            <router-link :to="`/admin/landlords/${item.id}/edit`" class="link">编辑</router-link>
            <button
              v-if="item.status === 1"
              class="btn-danger"
              @click="toggleStatus(item, 'disable')"
            >禁用</button>
            <button
              v-else
              class="btn-ok"
              @click="toggleStatus(item, 'enable')"
            >恢复</button>
          </td>
        </tr>
      </tbody>
    </table>
    <div v-else class="empty">暂无房主</div>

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
import { landlordList, landlordStatus } from '../../api/admin'
import StatusBadge from '../../components/StatusBadge.vue'
import Pagination from '../../components/Pagination.vue'

const list = ref([])
const total = ref(0)
const message = ref('')
const query = reactive({ keyword: '', status: '', page: 1, page_size: 10 })

async function load(page) {
  query.page = page || 1
  try {
    const res = await landlordList({
      keyword: query.keyword || undefined,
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

async function toggleStatus(item, action) {
  if (!window.confirm(`确定要${action === 'disable' ? '禁用' : '恢复'}房主「${item.name || item.username}」吗？`)) {
    return
  }
  message.value = ''
  try {
    await landlordStatus(item.id, action)
    await load(query.page)
  } catch (e) {
    message.value = e.message
  }
}

onMounted(() => load(1))
</script>

<style scoped>
.title { margin: 0 0 16px; }
.toolbar {
  display: flex;
  gap: 8px;
  margin-bottom: 16px;
  align-items: center;
}
.toolbar input {
  padding: 7px 10px;
  border: 1px solid #d0d7de;
  border-radius: 6px;
  width: 220px;
}
.toolbar select {
  padding: 7px;
  border: 1px solid #d0d7de;
  border-radius: 6px;
}
.btn-search, .btn-add {
  padding: 7px 14px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  text-decoration: none;
}
.btn-search { background: #e8f0fe; color: #1a73e8; }
.btn-add { background: #1a73e8; color: #fff; }
.table {
  width: 100%;
  border-collapse: collapse;
  background: #fff;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  overflow: hidden;
}
.table th, .table td {
  padding: 10px 12px;
  text-align: left;
  font-size: 13px;
  border-bottom: 1px solid #f0f0f0;
}
.table th { background: #f8f9fa; color: #5f6368; font-weight: 600; }
.ops { display: flex; gap: 8px; align-items: center; }
.link { color: #1a73e8; text-decoration: none; }
.link:hover { text-decoration: underline; }
.btn-danger {
  background: #fce8e6; color: #c5221f;
  border: none; padding: 4px 10px; border-radius: 5px; cursor: pointer; font-size: 12px;
}
.btn-ok {
  background: #e6f4ea; color: #137333;
  border: none; padding: 4px 10px; border-radius: 5px; cursor: pointer; font-size: 12px;
}
.empty { color: #8a8f98; padding: 32px; text-align: center; }
.msg { color: #c5221f; font-size: 13px; margin-top: 12px; }
</style>