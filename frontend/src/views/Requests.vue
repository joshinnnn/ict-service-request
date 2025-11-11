<template>
  <div>
    <Navbar />
    <div class="container">
      <div class="card">
        <div class="flex justify-between items-center mb-3">
          <h2>Service Requests</h2>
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
              placeholder="Search..."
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
          <div class="col-3" v-if="authStore.isITPersonnel">
            <label style="display: flex; align-items: center; gap: 8px;">
              <input type="checkbox" v-model="filters.my_requests" @change="applyFilters" />
              My Assigned Requests
            </label>
          </div>
        </div>

        <div v-if="loading" class="loading">Loading...</div>

        <div v-else-if="requests.length === 0" class="empty-state">
          <h3>No Requests Found</h3>
          <p>No service requests match your filters.</p>
        </div>

        <div v-else>
          <table>
            <thead>
              <tr>
                <th>Ticket #</th>
                <th>Requester</th>
                <th>Division</th>
                <th>Task/Problem</th>
                <th>Status</th>
                <th v-if="authStore.isAdmin || authStore.isITPersonnel">Assigned To</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="request in requests" :key="request.id">
                <td>{{ request.ticket_number }}</td>
                <td>{{ request.first_name }} {{ request.last_name }}</td>
                <td>{{ request.division }}</td>
                <td>{{ request.ict_task_requested }}</td>
                <td><span :class="`badge badge-${request.status}`">{{ request.status }}</span></td>
                <td v-if="authStore.isAdmin || authStore.isITPersonnel">
                  {{ request.assigned_to ? getAssignedName(request.assigned_to) : 'Unassigned' }}
                </td>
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
import { useAuthStore } from '../stores/auth'
import { useServiceRequestStore } from '../stores/serviceRequest'
import { useUserStore } from '../stores/user'
import Navbar from '../components/Navbar.vue'

const authStore = useAuthStore()
const serviceRequestStore = useServiceRequestStore()
const userStore = useUserStore()

const requests = ref([])
const loading = ref(true)
const pagination = ref({})

const filters = ref({
  search: '',
  status: '',
  my_requests: false,
  page: 1
})

let searchTimeout = null

onMounted(async () => {
  if (authStore.isAdmin || authStore.isITPersonnel) {
    await userStore.fetchITPersonnel()
  }
  await fetchRequests()
})

const fetchRequests = async () => {
  loading.value = true
  const result = await serviceRequestStore.fetchRequests(filters.value)
  if (result.success) {
    requests.value = serviceRequestStore.requests
    pagination.value = serviceRequestStore.pagination
  }
  loading.value = false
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

const getAssignedName = (assignedToObj) => {
  if (!assignedToObj) return 'Unassigned'
  return typeof assignedToObj === 'object'
    ? `${assignedToObj.first_name} ${assignedToObj.last_name}`
    : 'Unassigned'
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
