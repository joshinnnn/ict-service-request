import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api'
import router from '../router'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('token') || null)

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin = computed(() => user.value?.role?.name === 'admin')
  const isITPersonnel = computed(() => user.value?.role?.name === 'it_personnel')
  const isUser = computed(() => user.value?.role?.name === 'user')

  async function register(userData) {
    try {
      const response = await api.post('/register', userData)
      setAuthData(response.data)
      router.push('/dashboard')
      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Registration failed'
      }
    }
  }

  async function login(credentials) {
    try {
      const response = await api.post('/login', credentials)
      setAuthData(response.data)
      router.push('/dashboard')
      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Login failed'
      }
    }
  }

  async function passwordlessLogin(email) {
    try {
      const response = await api.post('/passwordless-login', { email })
      setAuthData(response.data)
      router.push('/dashboard')
      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Passwordless login failed'
      }
    }
  }

  async function logout() {
    try {
      await api.post('/logout')
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      clearAuthData()
      router.push('/login')
    }
  }

  async function checkAuth() {
    if (!token.value) return

    try {
      const response = await api.get('/me')
      user.value = response.data.user
    } catch (error) {
      clearAuthData()
    }
  }

  function setAuthData(data) {
    user.value = data.user
    token.value = data.token
    localStorage.setItem('token', data.token)
    localStorage.setItem('user', JSON.stringify(data.user))
  }

  function clearAuthData() {
    user.value = null
    token.value = null
    localStorage.removeItem('token')
    localStorage.removeItem('user')
  }

  // Initialize user from localStorage
  const storedUser = localStorage.getItem('user')
  if (storedUser) {
    try {
      user.value = JSON.parse(storedUser)
    } catch (error) {
      console.error('Error parsing stored user:', error)
    }
  }

  return {
    user,
    token,
    isAuthenticated,
    isAdmin,
    isITPersonnel,
    isUser,
    register,
    login,
    passwordlessLogin,
    logout,
    checkAuth
  }
})
