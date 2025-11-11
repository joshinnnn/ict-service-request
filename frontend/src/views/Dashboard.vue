<template>
  <div>
    <Navbar />
    <div class="container">
      <h2 class="mb-3">Dashboard</h2>

      <div class="row mb-3">
        <div class="col-4">
          <div class="stats-card">
            <h3>{{ stats?.total || 0 }}</h3>
            <p>Total Requests</p>
          </div>
        </div>
        <div class="col-4">
          <div class="stats-card" style="border-left: 4px solid #ff9800;">
            <h3>{{ stats?.pending || 0 }}</h3>
            <p>Pending</p>
          </div>
        </div>
        <div class="col-4">
          <div class="stats-card" style="border-left: 4px solid #2196F3;">
            <h3>{{ stats?.in_progress || 0 }}</h3>
            <p>In Progress</p>
          </div>
        </div>
        <div class="col-4">
          <div class="stats-card" style="border-left: 4px solid #4CAF50;">
            <h3>{{ stats?.resolved || 0 }}</h3>
            <p>Resolved</p>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="flex justify-between items-center mb-3">
          <h3>My Requests</h3>
          <router-link to="/requests/new" class="btn btn-primary">
            New Request
          </router-link>
        </div>

        <!-- Filters -->
        <div class="row mb-3">
          <div class="col-3">
            <input
              type="text"
              v-model="filters.search"
              placeholder="Search by ticket, task, or description..."
              @input="handleSearch"
            />
          </div>
          <div class="col-3">
            <select v-model="filters.status" @change="applyFilters">
              <option value="">All Statuses</option>
              <option value="pending">Pending</option>
              <option value="in_progress">In Progress</option>
              <option value="resolved">Resolved</option>
              <option value="closed">Closed</option>
            </select>
          </div>
        </div>

        <div v-if="loading" class="loading">Loading...</div>

        <div v-else-if="requests.length === 0" class="empty-state">
          <h3>No Requests Found</h3>
          <p>No service requests match your filters.</p>
          <router-link to="/requests/new" class="btn btn-primary mt-2">
            Submit a Request
          </router-link>
        </div>

        <div v-else>
        <table>
          <thead>
            <tr>
              <th>Ticket #</th>
              <th>Task/Problem</th>
              <th>Status</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="request in requests" :key="request.id">
              <td>{{ request.ticket_number }}</td>
              <td>{{ request.ict_task_requested }}</td>
              <td><span :class="`badge badge-${request.status}`">{{ request.status }}</span></td>
              <td>{{ formatDate(request.created_at) }}</td>
              <td>
                <router-link :to="`/requests/${request.id}`" class="btn btn-info btn-sm">
                  View
                </router-link>
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Pagination -->
        <div v-if="pagination.last_page > 1" class="flex justify-between items-center mt-3">
          <button
            @click="changePage(pagination.current_page - 1)"
            :disabled="pagination.current_page === 1"
            class="btn btn-secondary btn-sm"
          >
            Previous
          </button>
          <span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span>
          <button
            @click="changePage(pagination.current_page + 1)"
            :disabled="pagination.current_page === pagination.last_page"
            class="btn btn-secondary btn-sm"
          >
            Next
          </button>
        </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useServiceRequestStore } from '../stores/serviceRequest'
import Navbar from '../components/Navbar.vue'

const serviceRequestStore = useServiceRequestStore()

const { requests, loading, pagination } = storeToRefs(serviceRequestStore)
const stats = ref(null)

const filters = ref({
  search: '',
  status: '',
  page: 1
})

let searchTimeout = null

onMounted(async () => {
  await Promise.all([
    fetchRequests(),
    fetchStatistics()
  ])
})

const fetchRequests = async () => {
  const result = await serviceRequestStore.fetchRequests(filters.value)
  if (!result.success) {
    console.error('Failed to fetch requests:', result.message)
  }
}

const fetchStatistics = async () => {
  const result = await serviceRequestStore.fetchStatistics()
  if (result.success) {
    stats.value = result.data
  }
}

const applyFilters = () => {
  filters.value.page = 1
  fetchRequests()
}

const handleSearch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    applyFilters()
  }, 500)
}

const changePage = (page) => {
  filters.value.page = page
  fetchRequests()
}

const formatDate = (dateString) => {
  const date = new Date(dateString)
  return date.toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}
</script>
