import { createRouter, createWebHistory } from 'vue-router'
import { state, isLoggedIn } from '../stores/auth'

const routes = [
  {
    path: '/',
    name: 'home',
    component: () => import('../views/Home.vue')
  },
  // ---------- 管理员 ----------
  // 旧独立登录页已合并到统一登录页（Home.vue），保留重定向使老链接可用
  {
    path: '/admin/login',
    redirect: { path: '/', query: { role: 'admin' } }
  },
  {
    path: '/admin',
    component: () => import('../views/admin/AdminIndex.vue'),
    meta: { requiresRole: 'admin' },
    children: [
      {
        path: '',
        redirect: '/admin/landlords'
      },
      {
        path: 'landlords',
        name: 'adminLandlords',
        component: () => import('../views/admin/LandlordList.vue'),
        meta: { requiresRole: 'admin' }
      },
      {
        path: 'landlords/new',
        name: 'adminLandlordNew',
        component: () => import('../views/admin/LandlordForm.vue'),
        meta: { requiresRole: 'admin' }
      },
      {
        path: 'landlords/:id/edit',
        name: 'adminLandlordEdit',
        component: () => import('../views/admin/LandlordForm.vue'),
        props: true,
        meta: { requiresRole: 'admin' }
      }
    ]
  },
  // ---------- 房主 ----------
  {
    path: '/landlord/login',
    redirect: { path: '/', query: { role: 'landlord' } }
  },
  {
    path: '/landlord',
    component: () => import('../views/landlord/LandlordIndex.vue'),
    meta: { requiresRole: 'landlord' },
    children: [
      { path: '', redirect: '/landlord/houses' },
      {
        path: 'profile',
        name: 'landlordProfile',
        component: () => import('../views/landlord/LandlordProfile.vue'),
        meta: { requiresRole: 'landlord' }
      },
      {
        path: 'houses',
        name: 'landlordHouses',
        component: () => import('../views/landlord/LandlordHouseList.vue'),
        meta: { requiresRole: 'landlord' }
      },
      {
        path: 'houses/new',
        name: 'landlordHouseNew',
        component: () => import('../views/landlord/LandlordHouseForm.vue'),
        meta: { requiresRole: 'landlord' }
      },
      {
        path: 'houses/:id/edit',
        name: 'landlordHouseEdit',
        component: () => import('../views/landlord/LandlordHouseForm.vue'),
        props: true,
        meta: { requiresRole: 'landlord' }
      },
      {
        path: 'applications',
        name: 'landlordApplications',
        component: () => import('../views/landlord/LandlordApplications.vue'),
        meta: { requiresRole: 'landlord' }
      },
      {
        path: 'rentals',
        name: 'landlordRentals',
        component: () => import('../views/landlord/LandlordRentals.vue'),
        meta: { requiresRole: 'landlord' }
      },
      {
        path: 'checkouts',
        name: 'landlordCheckouts',
        component: () => import('../views/landlord/LandlordCheckouts.vue'),
        meta: { requiresRole: 'landlord' }
      },
      {
        path: 'chat',
        name: 'landlordChat',
        component: () => import('../views/landlord/LandlordChat.vue'),
        meta: { requiresRole: 'landlord' }
      }
    ]
  },
  // ---------- 租客 ----------
  {
    path: '/tenant/login',
    redirect: { path: '/', query: { role: 'tenant' } }
  },
  {
    path: '/tenant/register',
    redirect: { path: '/', query: { role: 'tenant', mode: 'register' } }
  },
  {
    path: '/tenant',
    component: () => import('../views/tenant/TenantIndex.vue'),
    meta: { requiresRole: 'tenant' },
    children: [
      { path: '', redirect: '/tenant/houses' },
      {
        path: 'profile',
        name: 'tenantProfile',
        component: () => import('../views/tenant/TenantProfile.vue'),
        meta: { requiresRole: 'tenant' }
      },
      {
        path: 'houses',
        name: 'tenantHouses',
        component: () => import('../views/tenant/TenantHouseList.vue'),
        meta: { requiresRole: 'tenant' }
      },
      {
        path: 'houses/:id',
        name: 'tenantHouseDetail',
        component: () => import('../views/tenant/TenantHouseDetail.vue'),
        props: true,
        meta: { requiresRole: 'tenant' }
      },
      {
        path: 'applications',
        name: 'tenantApplications',
        component: () => import('../views/tenant/TenantApplications.vue'),
        meta: { requiresRole: 'tenant' }
      },
      {
        path: 'rental',
        name: 'tenantRental',
        component: () => import('../views/tenant/TenantRental.vue'),
        meta: { requiresRole: 'tenant' }
      },
      {
        path: 'checkout',
        name: 'tenantCheckout',
        component: () => import('../views/tenant/TenantCheckout.vue'),
        meta: { requiresRole: 'tenant' }
      },
      {
        path: 'chat',
        name: 'tenantChat',
        component: () => import('../views/tenant/TenantChat.vue'),
        meta: { requiresRole: 'tenant' }
      }
    ]
  },
  // 兜底：任何未匹配路由回首页
  {
    path: '/:pathMatch(.*)*',
    redirect: '/'
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

// 全局前置守卫：按目标路由 meta.requiresRole 控制访问
router.beforeEach((to) => {
  // 公开页面：放行
  if (to.meta.public) {
    return true
  }

  const needRole = to.meta.requiresRole
  // 需要登录的角色页面
  if (needRole) {
    // 未登录（前端内存态）→ 回首页（首页显示各入口，登录后跳转）
    if (!isLoggedIn()) {
      return { path: '/' }
    }
    // 已登录但角色不符 → 回自己角色的首页
    if (state.role !== needRole) {
      return { path: '/' + state.role }
    }
    return true
  }

  // 其余（默认放行，如首页）
  return true
})

// 全局后置守卫：application-wide 401 时清理前端登录态（配合 http.js 的响应拦截）
// 实际 401 处理在 http.js 拦截器中 Promise.reject，这里仅在页面路由跳转时兜底清理。
export default router