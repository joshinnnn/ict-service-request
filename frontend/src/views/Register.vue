<template>
  <div class="container" style="max-width: 600px; margin-top: 50px;">
    <div class="card">
      <h2 class="text-center mb-3">Create Account</h2>

      <div v-if="error" class="alert alert-error">
        {{ error }}
      </div>

      <form @submit.prevent="handleRegister">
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

        <div class="row">
          <div class="col-2">
            <div class="form-group">
              <label for="password">Password *</label>
              <input
                type="password"
                id="password"
                v-model="formData.password"
                required
                minlength="8"
                placeholder="Minimum 8 characters"
              />
            </div>
          </div>

          <div class="col-2">
            <div class="form-group">
              <label for="password_confirmation">Confirm Password *</label>
              <input
                type="password"
                id="password_confirmation"
                v-model="formData.password_confirmation"
                required
                minlength="8"
                placeholder="Re-enter password"
              />
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block" :disabled="loading">
          {{ loading ? 'Creating Account...' : 'Register' }}
        </button>
      </form>

      <div class="text-center mt-3">
        <p>Already have an account? <router-link to="/login">Login here</router-link></p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '../stores/auth'

const authStore = useAuthStore()

const formData = ref({
  first_name: '',
  last_name: '',
  email: '',
  division: '',
  password: '',
  password_confirmation: ''
})

const loading = ref(false)
const error = ref('')

const handleRegister = async () => {
  loading.value = true
  error.value = ''

  if (formData.value.password !== formData.value.password_confirmation) {
    error.value = 'Passwords do not match'
    loading.value = false
    return
  }

  const result = await authStore.register(formData.value)

  if (!result.success) {
    error.value = result.message
  }

  loading.value = false
}
</script>
