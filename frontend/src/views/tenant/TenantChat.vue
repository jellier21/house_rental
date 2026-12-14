<template>
  <div>
    <h2 class="title">消息中心（与房主沟通）</h2>
<!--    <p class="tip">聊天基于数据库轮询刷新（每 5 秒），打开会话自动把对方未读标记为已读。</p>-->

    <!-- 发起会话：从"我的申请"里选房主（有申请即有业务关系，后端才允许发消息） -->
    <div class="start-row" v-if="startable.length">
      <span class="start-label">发起会话：</span>
      <button v-for="p in startable" :key="p.id" type="button" class="start-btn"
              :class="{ active: currentLandlordId === p.id }" @click="startChat(p)">
        {{ p.name }}（{{ p.house_title }}）
      </button>
    </div>
    <p class="tip" v-else>提交租房申请后，即可在此与对应房主发起会话。</p>

    <ChatPanel
      ref="panelRef"
      my-role="tenant"
      other-id-key="landlord_id"
      other-name-key="landlord_name"
      :selected-name="currentLandlordName"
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
  tenantConversationList,
  tenantMessageList,
  tenantMessageSend,
  tenantApplicationList
} from '../../api/tenant'

const conversations = ref([])
const messages = ref([])
const loading = ref(false)
const currentLandlordId = ref(null)
const currentLandlordName = ref('')
const startable = ref([])   // 可发起会话的房主（来自我的申请，去重）
const panelRef = ref(null)
let timer = null

async function loadConversations() {
  try {
    const res = await tenantConversationList()
    conversations.value = res.data.list || []
  } catch (e) {
    // 401 全局处理；网络错误静默
  }
}

// 会话列表基于消息表聚合：没发过消息就不存在会话，
// 因此从申请列表生成"可发起对象"（提交申请即建立业务关系）
async function loadStartable() {
  try {
    const res = await tenantApplicationList({ page: 1, page_size: 50 })
    const seen = new Map()
    for (const a of (res.data.list || [])) {
      if (a.landlord_id && !seen.has(a.landlord_id)) {
        seen.set(a.landlord_id, {
          id: a.landlord_id,
          name: a.landlord_name || '房主',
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
  currentLandlordId.value = person.id
  currentLandlordName.value = person.name
  // 打开面板（内部会 emit select → onSelectConv → 加载消息）；
  // 此时还没有任何消息，消息区显示"还没有消息，发一条吧"，发出首条后会话进入左侧列表
  panelRef.value && panelRef.value.openConversation(person.id)
}

async function openConversation(landlordId) {
  currentLandlordId.value = landlordId
  await loadMessages()
}

function onSelectConv(landlordId) {
  currentLandlordId.value = landlordId
  const conv = conversations.value.find((c) => c.landlord_id === landlordId)
  // 点已有会话时用会话里的名字；找不到说明是刚发起的，保留 startChat 设置的名字
  if (conv) currentLandlordName.value = conv.landlord_name
  loadMessages()
}

async function loadMessages() {
  if (!currentLandlordId.value) return
  loading.value = true
  try {
    const res = await tenantMessageList({ landlord_id: currentLandlordId.value, page: 1, page_size: 50 })
    messages.value = res.data.list || []
  } catch (e) {
    messages.value = []
  } finally {
    loading.value = false
    panelRef.value && panelRef.value.scrollBottom()
  }
}

async function sendMessage(landlordId, content) {
  try {
    await tenantMessageSend(landlordId, content)
    await loadMessages()
    return true
  } catch (e) {
    window.alert(e.message)
    return false
  }
}

function startPolling() {
  stopPolling()
  timer = setInterval(async () => {
    await loadConversations()
    if (currentLandlordId.value) {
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