<template>
  <div class="page">
    <div class="card">
      <h2>{{ isEdit ? '编辑房主' : '添加房主' }}</h2>
      <form @submit.prevent="submit">
        <div class="field">
          <label>用户名</label>
          <input v-model.trim="form.username" :disabled="isEdit" placeholder="3-20 位字母/数字/下划线" />
          <small v-if="isEdit" class="tip">用户名不可修改</small>
        </div>
        <div class="field">
          <label>{{ isEdit ? '重置密码（留空则不修改）' : '密码' }}</label>
          <input v-model="form.password" type="password" placeholder="6-32 位" autocomplete="new-password" />
        </div>
        <div class="field">
          <label>姓名</label>
          <input v-model.trim="form.name" placeholder="房主姓名（选填）" />
        </div>
        <div class="field">
          <label>手机号</label>
          <input v-model.trim="form.phone" placeholder="手机号（选填）" />
        </div>
        <div class="field">
          <label>邮箱</label>
          <input v-model.trim="form.email" placeholder="邮箱（选填）" />
        </div>
        <p v-if="error" class="error">{{ error }}</p>
        <button type="submit" :disabled="loading">{{ loading ? '保存中…' : '保存' }}</button>
      </form>
      <router-link to="/admin/landlords" class="back">← 返回房主列表</router-link>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { landlordAdd, landlordUpdate, landlordDetail } from '../../api/admin'

const props = defineProps({ id: { type: String, default: '' } })
const router = useRouter()

const isEdit = ref(false)
const loading = ref(false)
const error = ref('')
const form = reactive({ username: '', password: '', name: '', phone: '', email: '' })

onMounted(async () => {
  if (props.id) {
    isEdit.value = true
    try {
      const res = await landlordDetail(props.id)
      const d = res.data
      form.username = d.username
      form.name = d.name || ''
      form.phone = d.phone || ''
      form.email = d.email || ''
    } catch (e) {
      error.value = e.message
      router.push('/admin/landlords')
    }
  }
})

async function submit() {
  error.value = ''
  if (!isEdit.value) {
    if (!form.username || !form.password) {
      error.value = '请输入用户名和密码'
      return
    }
  }
  loading.value = true
  try {
    if (isEdit.value) {
      await landlordUpdate({
        landlord_id: props.id,
        name: form.name,
        phone: form.phone,
        email: form.email,
        password: form.password || undefined
      })
    } else {
      await landlordAdd(form)
    }
    router.push('/admin/landlords')
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
@import '../../styles/form.css';
.tip { color: #8a8f98; font-size: 12px; display: block; margin-top: 4px; }
</style>