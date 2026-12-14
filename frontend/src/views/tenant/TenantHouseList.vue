<template>
  <div>
    <h2 class="title">房源浏览</h2>

    <div class="toolbar">
      <input v-model.trim="query.keyword" placeholder="搜索标题/城市/地址" @keyup.enter="load(1)" />
      <button class="btn-search" @click="load(1)">搜索</button>
    </div>

    <div class="cards" v-if="list.length">
      <router-link
        v-for="item in list"
        :key="item.id"
        :to="`/tenant/houses/${item.id}`"
        class="card"
      >
        <div class="card-img">
          <img v-if="item.main_image" :src="mainImageUrl(item)" alt="" class="cover" />
          <div v-else class="no-img">暂无图片</div>
        </div>
        <div class="card-body">
          <div class="card-title">{{ item.title }}</div>
          <div class="card-loc">{{ item.city }} · {{ item.address }}</div>
          <div class="card-meta">{{ item.room_type }} · {{ item.area }}㎡</div>
          <div class="card-rent"><span class="num">¥{{ item.rent }}</span>/月</div>
        </div>
      </router-link>
    </div>
    <div v-else class="empty">暂无可用房源</div>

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
import { tenantHouseList } from '../../api/tenant'
import Pagination from '../../components/Pagination.vue'

const API_BASE = import.meta.env.VITE_API_BASE_URL || '/backend'

const list = ref([])
const total = ref(0)
const message = ref('')
const query = reactive({ keyword: '', page: 1, page_size: 9 })

function mainImageUrl(item) {
  if (!item.main_image) return ''
  const base = API_BASE === '/backend' ? '' : API_BASE
  return base + item.main_image
}

async function load(page) {
  query.page = page || 1
  message.value = ''
  try {
    const res = await tenantHouseList({
      keyword: query.keyword || undefined,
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
.toolbar { display: flex; gap: 8px; margin-bottom: 16px; }
.toolbar input { padding: 7px 10px; border: 1px solid #d0d7de; border-radius: 6px; width: 260px; }
.btn-search { padding: 7px 16px; border: none; border-radius: 6px; cursor: pointer; background: #2e8b57; color: #fff; }
.cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
.card {
  display: block;
  background: #fff;
  border: 1px solid #e0e0e0;
  border-radius: 10px;
  overflow: hidden;
  text-decoration: none;
  color: inherit;
  transition: all 0.2s;
}
.card:hover { box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08); transform: translateY(-2px); border-color: #2e8b57; }
.card-img { height: 140px; background: #f1f3f4; }
.cover { width: 100%; height: 100%; object-fit: cover; }
.no-img { display: flex; align-items: center; justify-content: center; height: 100%; color: #b0b6c0; font-size: 13px; }
.card-body { padding: 12px 14px; }
.card-title { font-size: 15px; font-weight: 600; margin-bottom: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.card-loc { color: #5f6368; font-size: 12px; margin-bottom: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.card-meta { color: #8a8f98; font-size: 12px; margin-bottom: 8px; }
.card-rent { font-size: 13px; color: #5f6368; }
.num { color: #d93025; font-weight: 700; font-size: 18px; }
.empty { color: #8a8f98; padding: 40px; text-align: center; }
.msg { color: #c5221f; font-size: 13px; margin-top: 12px; }
</style>