<template>
  <div>
    <Navbar />
    <div class="container">
      <div class="card">
        <h2 class="mb-3">Submit New ICT Service Request</h2>
        <p class="mb-3" style="color: #666; font-size: 14px;">
          Fill out the form below to submit your ICT service request. No registration required.
        </p>

        <div v-if="success" class="alert alert-success">
          Request submitted successfully! Ticket Number: <strong>{{ ticketNumber }}</strong>
          <br>
          <router-link to="/dashboard" v-if="authStore.isAuthenticated">View My Requests</router-link>
        </div>

        <div v-if="error" class="alert alert-error">
          {{ error }}
        </div>

        <form v-if="!success" @submit.prevent="handleSubmit">
          <div class="row">
            <div class="col-2">
              <div class="form-group">
                <label for="first_name">First Name *</label>
                <input
                  type="text"
                  id="first_name"
                  v-model="formData.first_name"
                  required
                  placeholder="Enter first name"
                />
              </div>
            </div>

            <div class="col-2">
              <div class="form-group">
                <label for="last_name">Last Name *</label>
                <input
                  type="text"
                  id="last_name"
                  v-model="formData.last_name"
                  required
                  placeholder="Enter last name"
                />
              </div>
            </div>
          </div>

          <div class="form-group">
            <label for="email">Email Address *</label>
            <input
              type="email"
              id="email"
              v-model="formData.email"
              required
              placeholder="Enter email address"
            />
          </div>

          <div class="form-group">
            <label for="division">Division/Section/Unit *</label>
            <select id="division" v-model="formData.division" required>
              <option value="">Select Division</option>
              <option value="AD-Proper">AD-Proper</option>
              <option value="AD-Personnel Section">AD-Personnel Section</option>
              <option value="AD-AMS">AD-AMS</option>
              <option value="AD-GSU">AD-GSU</option>
              <option value="AD-Procurement">AD-Procurement</option>
              <option value="AD-Payroll">AD-Payroll</option>
              <option value="CLMD">CLMD</option>
              <option value="COA">COA</option>
              <option value="ESSD">ESSD</option>
              <option value="FD">FD</option>
              <option value="FTAD">FTAD</option>
              <option value="QAD">QAD</option>
              <option value="ORD-Proper">ORD-Proper</option>
              <option value="ORD-ICTU">ORD-ICTU</option>
              <option value="ORD-Legal">ORD-Legal</option>
              <option value="ORD-PAU">ORD-PAU</option>
              <option value="PPRD">PPRD</option>
            </select>
          </div>

          <div class="form-group">
            <label for="ict_task_requested">ICT Task Requested / Problem Encountered *</label>
            <select id="ict_task_requested" v-model="formData.ict_task_requested" required>
              <option value="">Select Task/Problem</option>
              <option value="ICT Device/Equipment Inspection">ICT Device/Equipment Inspection</option>
              <option value="IT Hardware Installation">IT Hardware Installation</option>
              <option value="IT Hardware Troubleshooting">IT Hardware Troubleshooting</option>
              <option value="IT Software Installation">IT Software Installation</option>
              <option value="IT Software Troubleshooting">IT Software Troubleshooting</option>
              <option value="IT Technical Support/Assistance">IT Technical Support/Assistance</option>
              <option value="IT Network Troubleshooting">IT Network Troubleshooting</option>
              <option value="Printer Troubleshooting">Printer Troubleshooting</option>
              <option value="Virus/Malware Removal">Virus/Malware Removal</option>
              <option value="Others">Others</option>
            </select>
          </div>

          <div class="form-group">
            <label for="description">Describe Shortly the ICT Problem Encountered / Task Requested *</label>
            <textarea
              id="description"
              v-model="formData.description"
              required
              rows="5"
              placeholder="Please provide a detailed description of your request or problem..."
            ></textarea>
          </div>

          <div class="flex gap-2">
            <button type="submit" class="btn btn-primary" :disabled="loading">
              {{ loading ? 'Submitting...' : 'Submit Request' }}
            </button>
            <router-link :to="authStore.isAuthenticated ? '/dashboard' : '/'" class="btn btn-secondary">
              Cancel
            </router-link>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useServiceRequestStore } from '../stores/serviceRequest'
import Navbar from '../components/Navbar.vue'

const authStore = useAuthStore()
const serviceRequestStore = useServiceRequestStore()

const formData = ref({
  first_name: '',
  last_name: '',
  email: '',
  division: '',
  ict_task_requested: '',
  description: ''
})

const loading = ref(false)
const error = ref('')
const success = ref(false)
const ticketNumber = ref('')

onMounted(() => {
  // Pre-fill with user data
  if (authStore.user) {
    formData.value.first_name = authStore.user.first_name
    formData.value.last_name = authStore.user.last_name
    formData.value.email = authStore.user.email
    formData.value.division = authStore.user.division || ''
  }
})

const handleSubmit = async () => {
  loading.value = true
  error.value = ''

  const result = await serviceRequestStore.createRequest(formData.value)

  if (result.success) {
    success.value = true
    ticketNumber.value = result.data.ticket_number
    // Reset form
    formData.value.ict_task_requested = ''
    formData.value.description = ''
  } else {
    error.value = result.message
  }

  loading.value = false
}
</script>
