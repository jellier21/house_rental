<template>
  <div class="page">
    <div class="card" style="max-width: 640px">
      <h2>{{ isEdit ? '编辑房源' : '发布房源' }}</h2>

      <!-- 出租状态提示：已出租只可改描述与主图 -->
      <p v-if="isRented" class="note">该房源正在出租中，仅可修改描述与主图（防止绕过租赁快照）。</p>

      <form @submit.prevent="submit">
        <div class="grid">
          <div class="field">
            <label>标题 *</label>
            <input v-model.trim="form.title" :disabled="isRented" placeholder="如：阳光花园两室一厅" maxlength="100" />
          </div>
          <div class="field">
            <label>户型 *</label>
            <input v-model.trim="form.room_type" :disabled="isRented" placeholder="如一室一厅 / 两室一厅" maxlength="30" />
          </div>
        </div>
        <div class="grid">
          <div class="field">
            <label>城市 *</label>
            <input v-model.trim="form.city" :disabled="isRented" placeholder="如：北京" maxlength="50" />
          </div>
          <div class="field">
            <label>地址 *</label>
            <input v-model.trim="form.address" :disabled="isRented" placeholder="详细地址" maxlength="255" />
          </div>
        </div>
        <div class="grid">
          <div class="field">
            <label>租金（元/月）*</label>
            <input v-model.number="form.rent" type="number" min="0" :disabled="isRented" placeholder="0-99999999" />
          </div>
          <div class="field">
            <label>押金（元）</label>
            <input v-model.number="form.deposit" type="number" min="0" :disabled="isRented" placeholder="0-99999999" />
          </div>
        </div>
        <div class="field">
          <label>面积（㎡）</label>
          <input v-model.number="form.area" type="number" min="0" :disabled="isRented" placeholder="0-9999" />
        </div>
        <div class="field">
          <label>房屋描述</label>
          <textarea v-model.trim="form.description" placeholder="朝向、装修、配套、交通等"></textarea>
        </div>

        <!-- 图片上传：编辑态可先上传再保存；新增态保存后回到编辑页上传 -->
        <div class="field">
          <label>主图</label>
          <div class="img-row">
            <img v-if="prevSrc" :src="prevSrc" class="preview" alt="主图预览" />
            <div>
              <input type="file" accept="image/*" @change="onFileChange" :disabled="!isEdit" />
              <small class="tip">
                {{ isEdit ? '支持 jpg/png/gif/webp，≤2MB；上传后立即生效' : '发布保存后到编辑页上传主图' }}
              </small>
              <button v-if="pendingFile && isEdit" type="button" class="btn-upload" @click="uploadImage">上传并设为封面</button>
            </div>
          </div>
          <p v-if="uploadMsg" class="error">{{ uploadMsg }}</p>
        </div>

        <p v-if="error" class="error">{{ error }}</p>
        <button type="submit" :disabled="loading">{{ loading ? '保存中…' : isEdit ? '保存修改' : '发布' }}</button>
      </form>

      <div v-if="isRented" class="rented-lock">
        <p>当前状态：<StatusBadge :value="houseStatus" /></p>
      </div>

      <router-link to="/landlord/houses" class="back">← 返回我的房屋</router-link>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  landlordHouseAdd,
  landlordHouseUpdate,
  landlordHouseDetail,
  landlordHouseImageUpload
} from '../../api/landlord'
import StatusBadge from '../../components/StatusBadge.vue'

const API_BASE = import.meta.env.VITE_API_BASE_URL || '/backend'

const props = defineProps({ id: { type: String, default: '' } })
const router = useRouter()

const isEdit = ref(false)
const isRented = ref(false)
const houseStatus = ref('')
const loading = ref(false)
const error = ref('')
const form = reactive({
  title: '', city: '', address: '', room_type: '', rent: '',
  deposit: '', area: '', description: '', main_image: ''
})

// 图片上传态
const pendingFile = ref(null)
const localPreview = ref('')   // 本地选中文件的预览
const uploadMsg = ref('')

// 预览：优先本地选中的文件，否则用已保存的主图
const prevSrc = computed(() => {
  if (localPreview.value) return localPreview.value
  if (!form.main_image) return ''
  const base = API_BASE === '/backend' ? '' : API_BASE
  return base + form.main_image
})

onMounted(async () => {
  if (!props.id) return
  isEdit.value = true
  try {
    const res = await landlordHouseDetail(props.id)
    const d = res.data
    form.title = d.title
    form.city = d.city
    form.address = d.address
    form.room_type = d.room_type
    form.rent = d.rent
    form.deposit = d.deposit
    form.area = d.area
    form.description = d.description || ''
    form.main_image = d.main_image || ''
    isRented.value = d.status === 'rented'
    houseStatus.value = d.status
  } catch (e) {
    error.value = e.message
    router.push('/landlord/houses')
  }
})

function onFileChange(e) {
  pendingFile.value = e.target.files[0] || null
  uploadMsg.value = ''
  if (pendingFile.value) {
    localPreview.value = URL.createObjectURL(pendingFile.value)
  } else {
    localPreview.value = ''
  }
}

async function uploadImage() {
  if (!pendingFile.value) return
  uploadMsg.value = ''
  try {
    // 编辑态必然有 props.id；上传接口会立即更新 houses.main_image
    const res = await landlordHouseImageUpload(props.id, pendingFile.value)
    form.main_image = res.data.path
    pendingFile.value = null
    localPreview.value = ''
    window.alert('主图已上传并生效')
  } catch (e) {
    uploadMsg.value = e.message
  }
}

async function submit() {
  error.value = ''
  if (!form.title || !form.city || !form.address || !form.room_type || form.rent === '') {
    error.value = '请填写标题、城市、地址、户型、租金'
    return
  }
  loading.value = true
  const payload = {
    title: form.title,
    city: form.city,
    address: form.address,
    room_type: form.room_type,
    rent: form.rent,
    deposit: form.deposit || 0,
    area: form.area || 0,
    description: form.description
  }
  // 编辑态带回 main_image；新增态由后端默认为空（发布后到编辑页上传）
  if (isEdit.value && form.main_image) {
    payload.main_image = form.main_image
  }
  try {
    if (isEdit.value) {
      await landlordHouseUpdate({ house_id: props.id, ...payload })
    } else {
      await landlordHouseAdd(payload)
    }
    router.push('/landlord/houses')
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
@import '../../styles/form.css';
.note {
  color: #b06000; background: #fef7e0; padding: 8px 12px;
  border-radius: 6px; font-size: 13px; margin-bottom: 16px;
}
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.img-row { display: flex; gap: 12px; align-items: flex-start; }
.preview { width: 120px; height: 90px; object-fit: cover; border-radius: 6px; border: 1px solid #e0e0e0; }
.tip { color: #8a8f98; font-size: 12px; display: block; margin-top: 4px; }
.btn-upload { margin-top: 8px; padding: 6px 12px; background: #1a73e8; color: #fff; border: none; border-radius: 5px; cursor: pointer; font-size: 13px; }
.rented-lock { margin-top: 12px; }
.back { display: inline-block; margin-top: 16px; color: #5f6368; font-size: 13px; text-decoration: none; }
.back:hover { color: #1a73e8; }
</style>