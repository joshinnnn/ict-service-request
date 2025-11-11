import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../services/api'

export const useServiceRequestStore = defineStore('serviceRequest', () => {
  const requests = ref([])
  const currentRequest = ref(null)
  const statistics = ref(null)
  const loading = ref(false)
  const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0
  })

  async function fetchRequests(filters = {}) {
    loading.value = true
    try {
      const response = await api.get('/service-requests', { params: filters })
      requests.value = response.data.data
      pagination.value = {
        current_page: response.data.current_page,
        last_page: response.data.last_page,
        per_page: response.data.per_page,
        total: response.data.total
      }
      return { success: true }
    } catch (error) {
      console.error('Fetch requests error:', error)
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to fetch requests'
      }
    } finally {
      loading.value = false
    }
  }

  async function fetchRequest(id) {
    loading.value = true
    try {
      const response = await api.get(`/service-requests/${id}`)
      currentRequest.value = response.data
      return { success: true, data: response.data }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to fetch request'
      }
    } finally {
      loading.value = false
    }
  }

  async function createRequest(requestData) {
    loading.value = true
    try {
      const response = await api.post('/service-requests', requestData)
      return { success: true, data: response.data.data }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to create request',
        errors: error.response?.data?.errors
      }
    } finally {
      loading.value = false
    }
  }

  async function updateRequest(id, updates) {
    loading.value = true
    try {
      const response = await api.put(`/service-requests/${id}`, updates)
      currentRequest.value = response.data.data
      // Update in list if exists
      const index = requests.value.findIndex(r => r.id === id)
      if (index !== -1) {
        requests.value[index] = response.data.data
      }
      return { success: true, data: response.data.data }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to update request'
      }
    } finally {
      loading.value = false
    }
  }

  async function deleteRequest(id) {
    loading.value = true
    try {
      await api.delete(`/service-requests/${id}`)
      requests.value = requests.value.filter(r => r.id !== id)
      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to delete request'
      }
    } finally {
      loading.value = false
    }
  }

  async function fetchStatistics(filters = {}) {
    try {
      const response = await api.get('/service-requests/statistics', { params: filters })
      statistics.value = response.data
      return { success: true, data: response.data }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to fetch statistics'
      }
    }
  }

  async function addNote(id, note) {
    loading.value = true
    try {
      await api.post(`/service-requests/${id}/notes`, { description: note })
      return { success: true }
    } catch (error) {
      return {
        success: false,
        message: error.response?.data?.message || 'Failed to add note'
      }
    } finally {
      loading.value = false
    }
  }

  return {
    requests,
    currentRequest,
    statistics,
    loading,
    pagination,
    fetchRequests,
    fetchRequest,
    createRequest,
    updateRequest,
    deleteRequest,
    fetchStatistics,
    addNote
  }
})
