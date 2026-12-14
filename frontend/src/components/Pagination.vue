<template>
  <div class="pagination" v-if="total > 0">
    <span class="page-info">共 {{ total }} 条</span>
    <button :disabled="page <= 1" @click="change(page - 1)">上一页</button>
    <span class="page-num">{{ page }} / {{ pageCount }}</span>
    <button :disabled="page >= pageCount" @click="change(page + 1)">下一页</button>
    <select :value="pageSize" @change="changeSize($event.target.value)">
      <option :value="10">10/页</option>
      <option :value="20">20/页</option>
      <option :value="50">50/页</option>
    </select>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  total: { type: Number, default: 0 },
  page: { type: Number, default: 1 },
  pageSize: { type: Number, default: 10 }
})

const emit = defineEmits(['change', 'size-change'])

const pageCount = computed(() => {
  if (props.total === 0) return 1
  return Math.ceil(props.total / props.pageSize)
})

function change(p) {
  if (p < 1 || p > pageCount.value || p === props.page) return
  emit('change', p)
}

function changeSize(size) {
  emit('size-change', Number(size))
}
</script>

<style scoped>
.pagination {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 16px;
  font-size: 14px;
}
.pagination button {
  padding: 4px 12px;
  border: 1px solid #d0d7de;
  background: #fff;
  border-radius: 4px;
  cursor: pointer;
}
.pagination button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.pagination select {
  padding: 4px;
  border: 1px solid #d0d7de;
  border-radius: 4px;
}
.page-info,
.page-num {
  color: #57606a;
}
</style>