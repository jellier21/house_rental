<template>
  <div>
    <h2 class="title">消息中心（与租客沟通）</h2>
<!--    <p class="tip">聊天基于数据库轮询刷新（每 5 秒），打开会话自动把对方未读标记为已读。</p>-->

    <!-- 发起会话：从"租房申请"里选租客（有申请即有业务关系，后端才允许发消息） -->
    <div class="start-row" v-if="startable.length">
      <span class="start-label">发起会话：</span>
      <button v-for="p in startable" :key="p.id" type="button" class="start-btn"
              :class="{ active: currentTenantId === p.id }" @click="startChat(p)">
        {{ p.name }}（{{ p.house_title }}）
      </button>
    </div>
    <p class="tip" v-else>处理租房申请后，即可在此与对应租客发起会话。</p>

    <ChatPanel
      ref="panelRef"
      my-role="landlord"
      other-id-key="tenant_id"
      other-name-key="tenant_name"
      :selected-name="currentTenantName"
      :conversations="conversations"
      :messages="messages"
      :loading="loading"
      :on-open="openConversation"
      :on-send="sendMessage"
      @select="onSelectConv"
    />
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import ChatPanel from '../../components/ChatPanel.vue'
import {
  landlordConversationList,
  landlordMessageList,
  landlordMessageSend,
  landlordApplicationList
} from '../../api/landlord'

const conversations = ref([])
const messages = ref([])
const loading = ref(false)
const currentTenantId = ref(null)
const currentTenantName = ref('')
const startable = ref([])   // 可发起会话的租客（来自租房申请，去重）
const panelRef = ref(null)
let timer = null

// 拉会话列表
async function loadConversations() {
  try {
    const res = await landlordConversationList()
    conversations.value = res.data.list || []
  } catch (e) {
    // 401 已全局处理；网络错误静默，轮询下轮重试
  }
}

// 会话列表基于消息表聚合：没发过消息就不存在会话，
// 因此从申请列表生成"可发起对象"（存在申请即建立业务关系）
async function loadStartable() {
  try {
    const res = await landlordApplicationList({ page: 1, page_size: 50 })
    const seen = new Map()
    for (const a of (res.data.list || [])) {
      if (a.tenant_id && !seen.has(a.tenant_id)) {
        seen.set(a.tenant_id, {
          id: a.tenant_id,
          name: a.tenant_name || '租客',
          house_title: a.house_title || ''
        })
      }
    }
    startable.value = [...seen.values()]
  } catch (e) {
    // 未登录/网络错误由拦截器统一处理
  }
}

function startChat(person) {
  currentTenantId.value = person.id
  currentTenantName.value = person.name
  // 打开面板（内部会 emit select → onSelectConv → 加载消息）
  panelRef.value && panelRef.value.openConversation(person.id)
}

// 切换会话（打开即标已读，拉消息）
async function openConversation(tenantId) {
  currentTenantId.value = tenantId
  await loadMessages()
}

function onSelectConv(tenantId) {
  currentTenantId.value = tenantId
  const conv = conversations.value.find((c) => c.tenant_id === tenantId)
  // 点已有会话时用会话里的名字；找不到说明是刚发起的，保留 startChat 设置的名字
  if (conv) currentTenantName.value = conv.tenant_name
  loadMessages()
}

async function loadMessages() {
  if (!currentTenantId.value) return
  loading.value = true
  try {
    const res = await landlordMessageList({ tenant_id: currentTenantId.value, page: 1, page_size: 50 })
    messages.value = res.data.list || []
  } catch (e) {
    messages.value = []
  } finally {
    loading.value = false
    panelRef.value && panelRef.value.scrollBottom()
  }
}

// 发送消息，成功返回 true
async function sendMessage(tenantId, content) {
  try {
    await landlordMessageSend(tenantId, content)
    await loadMessages()
    return true
  } catch (e) {
    window.alert(e.message)
    return false
  }
}

// 轮询：刷新会话列表 + 当前会话消息（保持未读变化可见）
function startPolling() {
  stopPolling()
  timer = setInterval(async () => {
    await loadConversations()
    if (currentTenantId.value) {
      await loadMessages()
    }
  }, 5000)
}

function stopPolling() {
  if (timer) {
    clearInterval(timer)
    timer = null
  }
}

onMounted(async () => {
  await Promise.all([loadConversations(), loadStartable()])
  startPolling()
})

onBeforeUnmount(stopPolling)
</script>

<style scoped>
.title { margin: 0 0 8px; }
.tip { color: #8a8f98; font-size: 12px; margin: 0 0 12px; }
.start-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 12px; }
.start-label { color: #5f6368; font-size: 13px; }
.start-btn {
  padding: 4px 12px; border: 1px solid #d0d7de; border-radius: 16px;
  background: #fff; color: #202124; font-size: 13px; cursor: pointer;
}
.start-btn:hover { border-color: #1a73e8; color: #1a73e8; }
.start-btn.active { background: #e6f0ff; border-color: #1a73e8; color: #1a73e8; }
</style>