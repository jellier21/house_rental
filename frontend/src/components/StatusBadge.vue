<template>
  <span class="badge" :class="type">{{ text }}</span>
</template>

<script setup>
import { computed } from 'vue'

// 状态字典：把后端状态值映射为中文 label + 样式类别
const STATUS_MAP = {
  // 通用账号
  '1': { text: '启用', type: 'success' },
  '0': { text: '禁用', type: 'danger' },
  // 房屋状态
  available: { text: '可租', type: 'success' },
  rented: { text: '已出租', type: 'warning' },
  offline: { text: '已下架', type: 'muted' },
  deleted: { text: '已删除', type: 'danger' },
  // 租房申请
  pending: { text: '待处理', type: 'warning' },
  approved: { text: '已通过', type: 'success' },
  rejected: { text: '已拒绝', type: 'danger' },
  cancelled: { text: '已取消', type: 'muted' },
  // 租赁
  active: { text: '租赁中', type: 'success' },
  checkout_pending: { text: '退房处理中', type: 'warning' },
  completed: { text: '已完成', type: 'muted' },
  // 显示状态（动态计算）
  已到期: { text: '已到期', type: 'danger' },
  即将到期: { text: '即将到期', type: 'warning' },
  租赁中: { text: '租赁中', type: 'success' },
  退房处理中: { text: '退房处理中', type: 'warning' },
  已完成: { text: '已完成', type: 'muted' },
  // 退房申请
  // 聊天发送者
  landlord: { text: '房主', type: 'info' },
  tenant: { text: '租客', type: 'info' }
}

const props = defineProps({
  value: { type: [String, Number], default: '' }
})

const text = computed(() => {
  const hit = STATUS_MAP[props.value]
  return hit ? hit.text : String(props.value)
})

const type = computed(() => {
  const hit = STATUS_MAP[props.value]
  return hit ? hit.type : 'muted'
})
</script>

<style scoped>
.badge {
  display: inline-block;
  padding: 2px 10px;
  border-radius: 10px;
  font-size: 12px;
  line-height: 18px;
  white-space: nowrap;
}
.success { background: #e6f4ea; color: #137333; }
.warning { background: #fef7e0; color: #b06000; }
.danger { background: #fce8e6; color: #c5221f; }
.muted { background: #f1f3f4; color: #5f6368; }
.info { background: #e8f0fe; color: #1a73e8; }
</style>