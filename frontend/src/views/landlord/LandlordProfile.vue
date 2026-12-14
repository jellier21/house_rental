<template>
  <div>
    <h2 class="title">个人资料</h2>
    <div class="page">
      <div class="card">
        <form @submit.prevent="submit">
          <div class="field">
            <label>用户名</label>
            <input :value="username" disabled />
            <small class="tip">用户名不可修改</small>
          </div>
          <div class="field">
            <label>姓名</label>
            <input v-model.trim="form.name" placeholder="姓名" />
          </div>
          <div class="field">
            <label>手机号</label>
            <input v-model.trim="form.phone" placeholder="手机号" />
          </div>
          <div class="field">
            <label>邮箱</label>
            <input v-model.trim="form.email" placeholder="邮箱" />
          </div>
          <div class="field divider"></div>
          <div class="field">
            <label>原密码（修改密码时必填）</label>
            <input v-model="form.old_password" type="password" placeholder="输入原密码" autocomplete="current-password" />
          </div>
          <div class="field">
            <label>新密码（留空则不修改）</label>
            <input v-model="form.password" type="password" placeholder="6-32 位" autocomplete="new-password" />
          </div>
          <p class="tip-block note">注意：保存时姓名/手机/邮箱会以当前填写的值覆盖，请保留原值后再修改个别字段。</p>
          <p v-if="error" class="error">{{ error }}</p>
          <button type="submit" :disabled="loading">{{ loading ? '保存中…' : '保存' }}</button>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'
import { landlordProfile, landlordProfileUpdate } from '../../api/landlord'
import { state } from '../../stores/auth'

const username = ref('')
const error = ref('')
const loading = ref(false)
const form = reactive({ name: '', phone: '', email: '', password: '', old_password: '' })

onMounted(async () => {
  try {
    const res = await landlordProfile()
    username.value = res.data.username
    form.name = res.data.name || ''
    form.phone = res.data.phone || ''
    form.email = res.data.email || ''
  } catch (e) {
    error.value = e.message
  }
})

async function submit() {
  error.value = ''
  // 改密码时必须填原密码
  if (form.password && !form.old_password) {
    error.value = '修改密码必须填写原密码'
    return
  }
  loading.value = true
  try {
    const res = await landlordProfileUpdate({
      name: form.name,
      phone: form.phone,
      email: form.email,
      password: form.password || undefined,
      old_password: form.password ? form.old_password : undefined
    })
    state.name = form.name
    // 清空密码框
    form.password = ''
    form.old_password = ''
    // 简单反馈
    window.alert(res.message || '修改成功')
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
@import '../../styles/form.css';
.title { margin: 0 0 16px; }
.tip { color: #8a8f98; font-size: 12px; display: block; margin-top: 4px; }
.note { color: #b06000; font-size: 13px; background: #fef7e0; padding: 8px; border-radius: 6px; }
.divider { border-top: 1px solid #eee; margin: 20px 0; }
.tip-block { margin-top: 8px; }
</style>