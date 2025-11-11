<template>
  <div>
    <Navbar />
    <div class="container">
      <div class="card">
        <div class="flex justify-between items-center mb-3">
          <h2>User Management</h2>
          <button @click="showModal = true" class="btn btn-primary">
            Add User
          </button>
        </div>

        <!-- Filters -->
        <div class="row mb-3">
          <div class="col-3">
            <input
              type="text"
              v-model="filters.search"
              placeholder="Search users..."
              @input="handleSearch"
            />
          </div>
          <div class="col-3">
            <select v-model="filters.role_id" @change="applyFilters">
              <option value="">All Roles</option>
              <option value="1">Admin</option>
              <option value="2">IT Personnel</option>
              <option value="3">User</option>
            </select>
          </div>
          <div class="col-3">
            <select v-model="filters.is_active" @change="applyFilters">
              <option value="">All Status</option>
              <option value="1">Active</option>
              <option value="0">Inactive</option>
            </select>
          </div>
        </div>

        <div v-if="loading" class="loading">Loading...</div>

        <div v-else-if="users.length === 0" class="empty-state">
          <h3>No Users Found</h3>
          <p>No users match your filters.</p>
        </div>

        <div v-else>
          <table>
            <thead>
              <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Division</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="user in users" :key="user.id">
                <td>{{ user.first_name }} {{ user.last_name }}</td>
                <td>{{ user.email }}</td>
                <td><span class="badge badge-in_progress">{{ user.role?.name }}</span></td>
                <td>{{ user.division || 'N/A' }}</td>
                <td>
                  <span :class="user.is_active ? 'badge badge-resolved' : 'badge badge-closed'">
                    {{ user.is_active ? 'Active' : 'Inactive' }}
                  </span>
                </td>
                <td>
                  <button @click="editUser(user)" class="btn btn-info btn-sm" style="margin-right: 8px;">
                    Edit
                  </button>
                  <button
                    @click="deleteUser(user.id)"
                    class="btn btn-danger btn-sm"
                    :disabled="user.id === authStore.user?.id"
                  >
                    Delete
                  </button>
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

    <!-- User Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
      <div class="modal">
        <div class="modal-header">
          <h3>{{ editingUser ? 'Edit User' : 'Add User' }}</h3>
          <button @click="closeModal" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <div class="modal-body">
          <div v-if="modalError" class="alert alert-error mb-3">
            {{ modalError }}
          </div>

          <div class="row">
            <div class="col-2">
              <div class="form-group">
                <label>First Name *</label>
                <input type="text" v-model="formData.first_name" required />
              </div>
            </div>
            <div class="col-2">
              <div class="form-group">
                <label>Last Name *</label>
                <input type="text" v-model="formData.last_name" required />
              </div>
            </div>
          </div>

          <div class="form-group">
            <label>Email *</label>
            <input type="email" v-model="formData.email" required />
          </div>

          <div class="form-group">
            <label>Role *</label>
            <select v-model="formData.role_id" required>
              <option value="">Select Role</option>
              <option value="1">Admin</option>
              <option value="2">IT Personnel</option>
              <option value="3">User</option>
            </select>
          </div>

          <div class="form-group">
            <label>Division</label>
            <select v-model="formData.division">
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

          <div class="form-group" v-if="!editingUser">
            <label>Password *</label>
            <input type="password" v-model="formData.password" :required="!editingUser" minlength="8" />
          </div>

          <div class="form-group" v-if="editingUser">
            <label>New Password (leave blank to keep current)</label>
            <input type="password" v-model="formData.password" minlength="8" />
          </div>

          <div class="form-group">
            <label style="display: flex; align-items: center; gap: 8px;">
              <input type="checkbox" v-model="formData.is_active" />
              Active
            </label>
          </div>
        </div>
        <div class="modal-footer">
          <button @click="closeModal" class="btn btn-secondary">Cancel</button>
          <button @click="saveUser" class="btn btn-primary" :disabled="saving">
            {{ saving ? 'Saving...' : 'Save' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useAuthStore } from '../stores/auth'
import { useUserStore } from '../stores/user'
import Navbar from '../components/Navbar.vue'

const authStore = useAuthStore()
const userStore = useUserStore()

const { users, loading, pagination } = storeToRefs(userStore)
const showModal = ref(false)
const editingUser = ref(null)
const saving = ref(false)
const modalError = ref('')

const filters = ref({
  search: '',
  role_id: '',
  is_active: '',
  page: 1
})

const formData = ref({
  first_name: '',
  last_name: '',
  email: '',
  role_id: '',
  division: '',
  password: '',
  is_active: true
})

let searchTimeout = null

onMounted(() => {
  fetchUsers()
})

const fetchUsers = async () => {
  const result = await userStore.fetchUsers(filters.value)
  if (!result.success) {
    console.error('Failed to fetch users:', result.message)
  }
}

const applyFilters = () => {
  filters.value.page = 1
  fetchUsers()
}

const handleSearch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    applyFilters()
  }, 500)
}

const changePage = (page) => {
  filters.value.page = page
  fetchUsers()
}

const editUser = (user) => {
  editingUser.value = user
  formData.value = {
    first_name: user.first_name,
    last_name: user.last_name,
    email: user.email,
    role_id: user.role_id,
    division: user.division || '',
    password: '',
    is_active: user.is_active
  }
  showModal.value = true
}

const saveUser = async () => {
  saving.value = true
  modalError.value = ''

  const data = { ...formData.value }
  if (editingUser.value && !data.password) {
    delete data.password
  }

  const result = editingUser.value
    ? await userStore.updateUser(editingUser.value.id, data)
    : await userStore.createUser(data)

  if (result.success) {
    closeModal()
    fetchUsers()
  } else {
    modalError.value = result.message
  }

  saving.value = false
}

const deleteUser = async (id) => {
  if (!confirm('Are you sure you want to delete this user?')) return

  const result = await userStore.deleteUser(id)
  if (result.success) {
    fetchUsers()
  }
}

const closeModal = () => {
  showModal.value = false
  editingUser.value = null
  modalError.value = ''
  formData.value = {
    first_name: '',
    last_name: '',
    email: '',
    role_id: '',
    division: '',
    password: '',
    is_active: true
  }
}
</script>
