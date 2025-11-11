<template>
  <div>
    <Navbar />
    <div class="container">
      <div v-if="loading" class="loading">Loading...</div>

      <div v-else-if="request">
        <div class="flex justify-between items-center mb-3">
          <h2>Request Details</h2>
          <router-link to="/dashboard" class="btn btn-secondary">
            Back to Dashboard
          </router-link>
        </div>

        <div class="row">
          <!-- Request Information -->
          <div class="col-2" style="flex: 0 0 65%;">
            <div class="card">
              <div class="flex justify-between items-center mb-3">
                <h3>{{ request.ticket_number }}</h3>
                <div>
                  <span :class="`badge badge-${request.status}`">{{ request.status }}</span>
                </div>
              </div>

              <div class="mb-3">
                <strong>ICT Task/Problem:</strong>
                <p>{{ request.ict_task_requested }}</p>
              </div>

              <div class="mb-3">
                <strong>Description:</strong>
                <p style="white-space: pre-wrap;">{{ request.description }}</p>
              </div>

              <div class="row mb-3">
                <div class="col-2">
                  <strong>Requester:</strong>
                  <p>{{ request.first_name }} {{ request.last_name }}</p>
                </div>
                <div class="col-2">
                  <strong>Email:</strong>
                  <p>{{ request.email }}</p>
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-2">
                  <strong>Division:</strong>
                  <p>{{ request.division }}</p>
                </div>
                <div class="col-2">
                  <strong>Date Submitted:</strong>
                  <p>{{ formatDate(request.created_at) }}</p>
                </div>
              </div>

              <div v-if="request.resolved_at" class="mb-3">
                <strong>Date Resolved:</strong>
                <p>{{ formatDate(request.resolved_at) }}</p>
              </div>

              <div v-if="request.closed_at" class="mb-3">
                <strong>Date Closed:</strong>
                <p>{{ formatDate(request.closed_at) }}</p>
              </div>
            </div>

            <!-- Activity Log -->
            <div class="card mt-3">
              <h3 class="mb-3">Activity Log</h3>
              <div v-if="request.activities && request.activities.length > 0">
                <div
                  v-for="activity in request.activities"
                  :key="activity.id"
                  style="padding: 12px; border-left: 3px solid #4CAF50; margin-bottom: 12px; background-color: #f8f9fa;"
                >
                  <div style="display: flex; justify-between; margin-bottom: 4px;">
                    <strong>{{ activity.user?.first_name }} {{ activity.user?.last_name }}</strong>
                    <span style="font-size: 12px; color: #757575;">
                      {{ formatDate(activity.created_at) }}
                    </span>
                  </div>
                  <p style="margin: 0; color: #555;">
                    {{ activity.action }}: {{ activity.description }}
                  </p>
                  <div v-if="activity.changes" style="margin-top: 8px; font-size: 13px;">
                    <div v-for="(change, field) in activity.changes" :key="field" style="margin-bottom: 4px;">
                      <strong style="text-transform: capitalize;">{{ formatFieldName(field) }}:</strong>
                      <span style="color: #d32f2f;">{{ formatValue(field, change.from) }}</span>
                      →
                      <span style="color: #388e3c;">{{ formatValue(field, change.to) }}</span>
                    </div>
                  </div>
                </div>
              </div>
              <div v-else class="empty-state">
                <p>No activity yet</p>
              </div>
            </div>
          </div>

          <!-- Management Panel (IT Personnel / Admin) -->
          <div class="col-2" style="flex: 0 0 33%;" v-if="authStore.isAdmin || authStore.isITPersonnel">
            <div class="card">
              <h3 class="mb-3">Manage Request</h3>

              <div v-if="updateSuccess" class="alert alert-success mb-3">
                Request updated successfully!
              </div>

              <div v-if="updateError" class="alert alert-error mb-3">
                {{ updateError }}
              </div>

              <div class="form-group">
                <label>Status</label>
                <select v-model="updateData.status">
                  <option value="pending">Pending</option>
                  <option value="in_progress">In Progress</option>
                  <option value="resolved">Resolved</option>
                  <option value="closed">Closed</option>
                </select>
              </div>

              <div class="form-group">
                <label>Assign To</label>
                <select v-model="updateData.assigned_to">
                  <option :value="null">Unassigned</option>
                  <option
                    v-for="personnel in itPersonnel"
                    :key="personnel.id"
                    :value="personnel.id"
                  >
                    {{ personnel.first_name }} {{ personnel.last_name }}
                  </option>
                </select>
              </div>

              <button @click="handleUpdate" class="btn btn-primary btn-block" :disabled="updating">
                {{ updating ? 'Updating...' : 'Update Request' }}
              </button>

              <hr style="margin: 20px 0;" />

              <div class="form-group">
                <label>Add Note</label>
                <textarea
                  v-model="noteText"
                  rows="3"
                  placeholder="Add a note to this request..."
                ></textarea>
              </div>

              <button @click="handleAddNote" class="btn btn-info btn-block" :disabled="addingNote">
                {{ addingNote ? 'Adding...' : 'Add Note' }}
              </button>

              <hr style="margin: 20px 0;" v-if="authStore.isAdmin" />

              <button
                v-if="authStore.isAdmin"
                @click="handleDelete"
                class="btn btn-danger btn-block"
                :disabled="deleting"
              >
                {{ deleting ? 'Deleting...' : 'Delete Request' }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useServiceRequestStore } from '../stores/serviceRequest'
import { useUserStore } from '../stores/user'
import Navbar from '../components/Navbar.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const serviceRequestStore = useServiceRequestStore()
const userStore = useUserStore()

const request = ref(null)
const loading = ref(true)
const updating = ref(false)
const addingNote = ref(false)
const deleting = ref(false)
const updateSuccess = ref(false)
const updateError = ref('')
const noteText = ref('')
const itPersonnel = ref([])

const updateData = ref({
  status: '',
  assigned_to: null
})

onMounted(async () => {
  await fetchRequest()
  if (authStore.isAdmin || authStore.isITPersonnel) {
    await fetchITPersonnel()
  }
})

const fetchRequest = async () => {
  loading.value = true
  const result = await serviceRequestStore.fetchRequest(route.params.id)
  if (result.success) {
    request.value = result.data
    updateData.value = {
      status: request.value.status,
      assigned_to: request.value.assigned_to?.id || null
    }
  }
  loading.value = false
}

const fetchITPersonnel = async () => {
  const result = await userStore.fetchITPersonnel()
  if (result.success) {
    itPersonnel.value = result.data
  }
}

const handleUpdate = async () => {
  updating.value = true
  updateSuccess.value = false
  updateError.value = ''

  const result = await serviceRequestStore.updateRequest(route.params.id, updateData.value)

  if (result.success) {
    updateSuccess.value = true
    request.value = result.data
    await fetchRequest() // Reload to get updated activities
    setTimeout(() => {
      updateSuccess.value = false
    }, 3000)
  } else {
    updateError.value = result.message
  }

  updating.value = false
}

const handleAddNote = async () => {
  if (!noteText.value.trim()) return

  addingNote.value = true
  const result = await serviceRequestStore.addNote(route.params.id, noteText.value)

  if (result.success) {
    noteText.value = ''
    await fetchRequest() // Reload to show new note
  }

  addingNote.value = false
}

const handleDelete = async () => {
  if (!confirm('Are you sure you want to delete this request? This action cannot be undone.')) {
    return
  }

  deleting.value = true
  const result = await serviceRequestStore.deleteRequest(route.params.id)

  if (result.success) {
    router.push('/requests')
  }

  deleting.value = false
}

const formatDate = (dateString) => {
  const date = new Date(dateString)
  return date.toLocaleString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const formatFieldName = (field) => {
  // Convert snake_case to readable format
  return field.replace(/_/g, ' ')
}

const formatValue = (field, value) => {
  if (value === null || value === undefined) {
    return 'None'
  }

  // Format status values
  if (field === 'status') {
    return value.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase())
  }

  // Format assigned_to values (user IDs)
  if (field === 'assigned_to') {
    if (value === null) return 'Unassigned'
    // Try to find the user name from IT personnel list
    const personnel = itPersonnel.value.find(p => p.id === value)
    if (personnel) {
      return `${personnel.first_name} ${personnel.last_name}`
    }
    return `User #${value}`
  }

  return value
}
</script>
