<template>
  <div>
    <h2 class="title">我的房屋</h2>

    <div class="toolbar">
      <input v-model.trim="query.keyword" placeholder="搜索标题" @keyup.enter="load(1)" />
      <select v-model="query.status" @change="load(1)">
        <option value="">全部状态</option>
        <option value="available">可租</option>
        <option value="rented">已出租</option>
        <option value="offline">已下架</option>
      </select>
      <button class="btn-search" @click="load(1)">搜索</button>
      <router-link to="/landlord/houses/new" class="btn-add">+ 发布房源</router-link>
    </div>

    <table class="table" v-if="list.length">
      <thead>
        <tr>
          <th>ID</th>
          <th>标题</th>
          <th>城市/地址</th>
          <th>户型</th>
          <th>面积</th>
          <th>租金</th>
          <th>状态</th>
          <th>操作</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in list" :key="item.id">
          <td>{{ item.id }}</td>
          <td class="title-cell">
            <img v-if="item.main_image" :src="mainImageUrl(item)" class="thumb" alt="" />
            <span>{{ item.title }}</span>
          </td>
          <td>{{ item.city }} {{ item.address }}</td>
          <td>{{ item.room_type }}</td>
          <td>{{ item.area }}㎡</td>
          <td>¥{{ item.rent }}</td>
          <td><StatusBadge :value="item.status" /></td>
          <td class="ops">
            <router-link :to="`/landlord/houses/${item.id}/edit`" class="link">编辑</router-link>
            <button
              v-if="item.status === 'available'"
              class="btn-warn"
              @click="toggleStatus(item, 'offsale')"
            >下架</button>
            <button
              v-if="item.status === 'offline'"
              class="btn-ok"
              @click="toggleStatus(item, 'onsale')"
            >上架</button>
            <button
              v-if="item.status !== 'rented'"
              class="btn-danger"
              @click="remove(item)"
            >删除</button>
          </td>
        </tr>
      </tbody>
    </table>
    <div v-else class="empty">暂无房屋</div>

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
import { landlordHouseList, landlordHouseStatus, landlordHouseDelete } from '../../api/landlord'
import StatusBadge from '../../components/StatusBadge.vue'
import Pagination from '../../components/Pagination.vue'

const API_BASE = import.meta.env.VITE_API_BASE_URL || '/backend'

const list = ref([])
const total = ref(0)
const message = ref('')
const query = reactive({ keyword: '', status: '', page: 1, page_size: 10 })

// 展示图片：路径是 /uploads/houses/xxx，前面拼接后端基础地址
function mainImageUrl(item) {
  if (!item.main_image) return ''
  const base = API_BASE === '/backend' ? '' : API_BASE
  return base + item.main_image
}

async function load(page) {
  query.page = page || 1
  message.value = ''
  try {
    const res = await landlordHouseList({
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
  const text = action === 'offsale' ? '下架' : '上架'
  if (!window.confirm(`确定要${text}「${item.title}」吗？`)) return
  message.value = ''
  try {
    await landlordHouseStatus(item.id, action)
    await load(query.page)
  } catch (e) {
    message.value = e.message
  }
}

async function remove(item) {
  if (!window.confirm(`确定要删除「${item.title}」吗？删除后不可恢复。`)) return
  message.value = ''
  try {
    await landlordHouseDelete(item.id)
    await load(query.page)
  } catch (e) {
    message.value = e.message
  }
}

onMounted(() => load(1))
</script>

<style scoped>
.title { margin: 0 0 16px; }
.toolbar { display: flex; gap: 8px; margin-bottom: 16px; align-items: center; }
.toolbar input { padding: 7px 10px; border: 1px solid #d0d7de; border-radius: 6px; width: 220px; }
.toolbar select { padding: 7px; border: 1px solid #d0d7de; border-radius: 6px; }
.btn-search, .btn-add { padding: 7px 14px; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; text-decoration: none; }
.btn-search { background: #e8f0fe; color: #1a73e8; }
.btn-add { background: #1a73e8; color: #fff; }
.table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid #e0e0e0; }
.table th, .table td { padding: 10px 12px; text-align: left; font-size: 13px; border-bottom: 1px solid #f0f0f0; }
.table th { background: #f8f9fa; color: #5f6368; font-weight: 600; }
.title-cell { display: flex; align-items: center; gap: 8px; }
.thumb { width: 40px; height: 30px; object-fit: cover; border-radius: 4px; }
.ops { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.link { color: #1a73e8; text-decoration: none; }
.link:hover { text-decoration: underline; }
.btn-danger { background: #fce8e6; color: #c5221f; border: none; padding: 4px 10px; border-radius: 5px; cursor: pointer; font-size: 12px; }
.btn-warn { background: #fef7e0; color: #b06000; border: none; padding: 4px 10px; border-radius: 5px; cursor: pointer; font-size: 12px; }
.btn-ok { background: #e6f4ea; color: #137333; border: none; padding: 4px 10px; border-radius: 5px; cursor: pointer; font-size: 12px; }
.empty { color: #8a8f98; padding: 32px; text-align: center; }
.msg { color: #c5221f; font-size: 13px; margin-top: 12px; }
</style>