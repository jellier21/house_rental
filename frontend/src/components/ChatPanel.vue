<template>
  <div class="chat-panel">
    <!-- 左侧：会话列表 -->
    <div class="conv-list">
      <div class="conv-item" v-for="conv in conversations" :key="conv[otherIdKey]"
           :class="{ active: currentId === conv[otherIdKey] }"
           @click="openConversation(conv[otherIdKey])">
        <div class="conv-top">
          <span class="conv-name">{{ conv[otherNameKey] }}</span>
          <span v-if="conv.unread_count > 0" class="unread">{{ conv.unread_count }}</span>
        </div>
        <div class="conv-last">{{ conv.last_message || '（无消息）' }}</div>
        <div class="conv-time">{{ formatTime(conv.last_time) }}</div>
      </div>
      <div v-if="conversations.length === 0" class="empty">暂无会话</div>
    </div>

    <!-- 右侧：消息区 -->
    <div class="msg-area">
      <div class="msg-header" v-if="currentOtherName">{{ currentOtherName }}</div>
      <div v-else class="msg-header muted">选择一个会话开始聊天</div>

      <div class="msg-list" ref="listRef">
        <div v-for="msg in messages" :key="msg.id" class="msg-row"
             :class="isMine(msg) ? 'mine' : 'theirs'">
          <div class="msg-bubble">
            <div class="msg-meta">{{ msg.sender === 'landlord' ? '房东' : '租客' }} · {{ formatTime(msg.created_at) }}</div>
            <div class="msg-content">{{ msg.content }}</div>
          </div>
        </div>
        <div v-if="messages.length === 0 && currentId" class="empty">还没有消息，发一条吧</div>
      </div>

      <div class="msg-input" v-if="currentId">
        <textarea v-model="draft" placeholder="请输入消息（最多 500 字）" maxlength="500"
                  @keydown.enter.prevent="send"></textarea>
        <button :disabled="!draft.trim()" @click="send">发送</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'

/**
 * 聊天面板（房主/租客两端复用）
 * 通过 props 传入对方字段键名（landlord 视角对方是 tenant，租客视角对方是 landlord）
 * 与收发接口函数，由父页面提供。
 */
const props = defineProps({
  // 对方信息字段名（会话列表中）
  otherIdKey: { type: String, default: 'tenant_id' },   // landlord 视角 'tenant_id'；租客 'landlord_id'
  otherNameKey: { type: String, default: 'tenant_name' },
  // 当前用户角色
  myRole: { type: String, required: true },             // 'landlord' | 'tenant'
  // 尚未产生会话（还没发过消息）时由父页面传入对方名字，用于头部显示；
  // 已有会话时优先进 conversations 查找，此值仅作兜底
  selectedName: { type: String, default: '' },
  conversations: { type: Array, default: () => [] },
  messages: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
  // 回调：切换会话 / 发送
  onOpen: { type: Function, default: null },
  onSend: { type: Function, default: null }
})

const emit = defineEmits(['select'])

const currentId = ref(null)
const draft = ref('')
const listRef = ref(null)

const currentOtherName = computed(() => {
  if (!currentId.value) return ''
  const conv = props.conversations.find((c) => c[props.otherIdKey] === currentId.value)
  // 已有会话用会话数据；尚未产生会话（刚发起、还没发消息）用父页面传入的名字
  return conv ? conv[props.otherNameKey] : (props.selectedName || '')
})

function isMine(msg) {
  return msg.sender === props.myRole
}

function openConversation(id) {
  currentId.value = id
  emit('select', id)
}

function formatTime(str) {
  if (!str) return ''
  const d = new Date(str.replace(/-/g, '/')) // Safari 兼容
  if (isNaN(d.getTime())) return str
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}`
}

async function send() {
  const content = draft.value.trim()
  if (!content || !currentId.value) return
  if (typeof props.onSend === 'function') {
    const ok = await props.onSend(currentId.value, content)
    if (ok) draft.value = ''
  }
}

// 消息更新后滚动到底部
async function scrollBottom() {
  await nextTick()
  if (listRef.value) {
    listRef.value.scrollTop = listRef.value.scrollHeight
  }
}

defineExpose({ currentId, scrollBottom, openConversation })

onMounted(() => {
  scrollBottom()
})
</script>

<style scoped>
.chat-panel {
  display: flex;
  height: 520px;
  border: 1px solid #e0e0e0;
  border-radius: 8px;
  overflow: hidden;
}
.conv-list {
  width: 240px;
  border-right: 1px solid #eee;
  overflow-y: auto;
  background: #fafafa;
}
.conv-item {
  padding: 12px;
  border-bottom: 1px solid #f0f0f0;
  cursor: pointer;
}
.conv-item:hover { background: #f0f4ff; }
.conv-item.active { background: #e6f0ff; }
.conv-top { display: flex; justify-content: space-between; align-items: center; }
.conv-name { font-weight: 600; font-size: 14px; }
.unread {
  background: #e0245e; color: #fff; border-radius: 9px;
  padding: 0 7px; font-size: 12px; line-height: 18px;
}
.conv-last { color: #8a8f98; font-size: 12px; margin-top: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.conv-time { color: #b0b6c0; font-size: 11px; margin-top: 2px; }
.msg-area { flex: 1; display: flex; flex-direction: column; }
.msg-header { padding: 12px 16px; border-bottom: 1px solid #eee; font-weight: 600; }
.msg-list { flex: 1; overflow-y: auto; padding: 16px; }
.msg-row { margin-bottom: 12px; display: flex; }
.msg-row.mine { justify-content: flex-end; }
.msg-row.theirs { justify-content: flex-start; }
.msg-bubble { max-width: 70%; background: #f1f3f4; border-radius: 8px; padding: 8px 12px; }
.msg-row.mine .msg-bubble { background: #1a73e8; color: #fff; }
.msg-meta { font-size: 11px; color: #9aa0a6; margin-bottom: 4px; }
.msg-row.mine .msg-meta { color: #d5e3ff; }
.msg-content { font-size: 14px; word-break: break-word; }
.msg-input { display: flex; gap: 8px; padding: 12px; border-top: 1px solid #eee; }
.msg-input textarea { flex: 1; resize: none; height: 56px; padding: 8px; border: 1px solid #d0d7de; border-radius: 6px; }
.msg-input button { padding: 0 20px; background: #1a73e8; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
.msg-input button:disabled { opacity: 0.5; cursor: not-allowed; }
.empty { color: #b0b6c0; text-align: center; padding: 24px; }
.muted { color: #b0b6c0; }
</style>