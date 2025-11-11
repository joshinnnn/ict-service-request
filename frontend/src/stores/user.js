import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'

export const useUserStore = defineStore('user', () => {
  const users = ref([])
  const itPersonnel = ref([])
  const currentUser = ref(null)
  const loading = ref(false)
  const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0
  })

  async function fetchUsers(filters = {}) {
    loading.value = true
    try {
      const response = await api.get('/users', { params: filters })
      users.value = response.data.data || []
      pagination.value = {
        current_page: response.data.current_page || 1,
        last_page: response.data.last_page || 1,
        per_page: response.data.per_page || 15,
        total: response.data.total || 0
      }
      return { success: true }
    } catch (error) {
      console.error('Fetch users error:', error)
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to fetch users'
      }
    } finally {
      loading.value = false
    }
  }

  async function fetchUser(id) {
    loading.value = true
    try {
      const response = await api.get(`/users/${id}`)
      currentUser.value = response.data
      return { success: true, data: response.data }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to fetch user'
      }
    } finally {
      loading.value = false
    }
  }

  async function createUser(userData) {
    loading.value = true
    try {
      const response = await api.post('/users', userData)
      users.value.unshift(response.data.data)
      return { success: true, data: response.data.data }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to create user',
        errors: error.response?.data?.errors
      }
    } finally {
      loading.value = false
    }
  }

  async function updateUser(id, updates) {
    loading.value = true
    try {
      const response = await api.put(`/users/${id}`, updates)
      const index = users.value.findIndex(u => u.id === id)
      if (index !== -1) {
        users.value[index] = response.data.data
      }
      return { success: true, data: response.data.data }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to update user',
        errors: error.response?.data?.errors
      }
    } finally {
      loading.value = false
    }
  }

  async function deleteUser(id) {
    loading.value = true
    try {
      await api.delete(`/users/${id}`)
      users.value = users.value.filter(u => u.id !== id)
      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to delete user'
      }
    } finally {
      loading.value = false
    }
  }

  async function fetchITPersonnel() {
    try {
      const response = await api.get('/users/it-personnel')
      itPersonnel.value = response.data
      return { success: true, data: response.data }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to fetch IT personnel'
      }
    }
  }

  return {
    users,
    itPersonnel,
    currentUser,
    loading,
    pagination,
    fetchUsers,
    fetchUser,
    createUser,
    updateUser,
    deleteUser,
    fetchITPersonnel
  }
})
