<template>
  <div>
    <Navbar />
    <div class="container">
      <div class="card">
        <div class="flex justify-between items-center mb-3">
          <h2>User Management</h2>
          <div style="display: flex; gap: 8px;">
            <button @click="showBulkModal = true" class="btn btn-secondary">
              Bulk Import
            </button>
            <button @click="showModal = true" class="btn btn-primary">
              Add User
            </button>
          </div>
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

    <!-- Bulk Import Modal -->
    <div v-if="showBulkModal" class="modal-overlay" @click.self="closeBulkModal">
      <div class="modal" style="max-width: 700px;">
        <div class="modal-header">
          <h3>Bulk User Import</h3>
          <button @click="closeBulkModal" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <div class="modal-body">
          <div v-if="bulkError" class="alert alert-error mb-3">
            {{ bulkError }}
          </div>

          <div v-if="bulkSuccess" class="alert alert-success mb-3">
            {{ bulkSuccess }}
          </div>

          <div class="form-group">
            <label style="font-weight: 500; margin-bottom: 8px; display: block;">CSV Format (one user per row):</label>
            <p style="font-size: 13px; color: #666; margin-bottom: 12px;">
              <strong>Required columns:</strong> first_name, last_name, email, role_id, division
            </p>
            <p style="font-size: 13px; color: #666; margin-bottom: 12px;">
              <strong>Example:</strong> John,Doe,john@example.com,3,AD-Proper
            </p>
            <textarea
              v-model="bulkImportData"
              placeholder="Paste CSV data here (comma-separated: first_name, last_name, email, role, division)&#10;Example:&#10;John,Doe,john@ictservice.local,user,AD-Proper&#10;Jane,Smith,jane@ictservice.local,it_personnel,ORD-ICTU"
              style="width: 100%; height: 150px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-family: monospace; font-size: 12px;"
            />
          </div>

          <div class="form-group">
            <label style="font-weight: 500; margin-bottom: 8px; display: block;">Or Upload CSV File:</label>
            <input
              type="file"
              accept=".csv"
              @change="handleFileUpload"
              style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;"
            />
          </div>

          <div style="background-color: #f5f5f5; padding: 12px; border-radius: 4px; margin-bottom: 16px;">
            <label style="font-weight: 500; display: block; margin-bottom: 8px;">Role Mapping:</label>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 13px;">
              <div>
                <span style="color: #666;">Enter:</span> <code>admin</code><br/>
                <span style="color: #666;">Or ID:</span> <code>1</code>
              </div>
              <div>
                <span style="color: #666;">= Admin</span>
              </div>
              <div>
                <span style="color: #666;">Enter:</span> <code>it_personnel</code> or <code>it</code><br/>
                <span style="color: #666;">Or ID:</span> <code>2</code>
              </div>
              <div>
                <span style="color: #666;">= IT Personnel</span>
              </div>
              <div>
                <span style="color: #666;">Enter:</span> <code>user</code><br/>
                <span style="color: #666;">Or ID:</span> <code>3</code>
              </div>
              <div>
                <span style="color: #666;">= User</span>
              </div>
            </div>
          </div>

          <div v-if="bulkProgress > 0 && bulkProgress < 100" class="form-group">
            <label>Progress:</label>
            <div style="width: 100%; height: 24px; background-color: #e0e0e0; border-radius: 4px; overflow: hidden;">
              <div
                :style="{
                  width: `${bulkProgress}%`,
                  height: '100%',
                  backgroundColor: '#4CAF50',
                  transition: 'width 0.3s ease',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: 'white',
                  fontSize: '12px',
                  fontWeight: 'bold'
                }"
              >
                {{ bulkProgress }}%
              </div>
            </div>
          </div>

          <div v-if="bulkResults.length > 0" class="form-group">
            <label style="font-weight: 500; margin-bottom: 8px; display: block;">Results:</label>
            <div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 8px;">
              <div v-for="(result, idx) in bulkResults" :key="idx" style="font-size: 13px; padding: 4px; border-bottom: 1px solid #eee;">
                <span v-if="result.success" style="color: #388e3c; font-weight: 500;">✓</span>
                <span v-else style="color: #d32f2f; font-weight: 500;">✗</span>
                {{ result.email }}: {{ result.message }}
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button @click="closeBulkModal" class="btn btn-secondary" :disabled="bulkImporting">Cancel</button>
          <button
            @click="processBulkImport"
            class="btn btn-primary"
            :disabled="!bulkImportData.trim() || bulkImporting"
          >
            {{ bulkImporting ? 'Importing...' : 'Import Users' }}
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

const showBulkModal = ref(false)
const bulkImportData = ref('')
const bulkImporting = ref(false)
const bulkError = ref('')
const bulkSuccess = ref('')
const bulkProgress = ref(0)
const bulkResults = ref([])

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

const handleFileUpload = (event) => {
  const file = event.target.files[0]
  if (!file) return

  const reader = new FileReader()
  reader.onload = (e) => {
    bulkImportData.value = e.target.result
  }
  reader.readAsText(file)
}

const mapRoleToId = (role) => {
  const roleMap = {
    'admin': '1',
    'it_personnel': '2',
    'it': '2',
    'user': '3',
    '1': '1',
    '2': '2',
    '3': '3'
  }
  return roleMap[role.toLowerCase().trim()] || null
}

const processBulkImport = async () => {
  bulkError.value = ''
  bulkSuccess.value = ''
  bulkResults.value = []
  bulkProgress.value = 0

  const lines = bulkImportData.value
    .trim()
    .split('\n')
    .filter(line => line.trim().length > 0)

  if (lines.length === 0) {
    bulkError.value = 'No data to import'
    return
  }

  bulkImporting.value = true
  const results = []
  let successCount = 0

  for (let i = 0; i < lines.length; i++) {
    const parts = lines[i].split(',').map(p => p.trim())

    if (parts.length < 5) {
      results.push({
        email: parts[2] || 'Unknown',
        success: false,
        message: 'Invalid format - expected: first_name, last_name, email, role, division'
      })
      bulkProgress.value = Math.round(((i + 1) / lines.length) * 100)
      bulkResults.value = [...results]
      continue
    }

    const [firstName, lastName, email, role, division] = parts
    const roleId = mapRoleToId(role)

    if (!roleId) {
      results.push({
        email,
        success: false,
        message: `Invalid role: ${role}`
      })
      bulkProgress.value = Math.round(((i + 1) / lines.length) * 100)
      bulkResults.value = [...results]
      continue
    }

    const userData = {
      first_name: firstName,
      last_name: lastName,
      email,
      role_id: roleId,
      division,
      is_active: true
    }

    try {
      const result = await userStore.createUser(userData)
      if (result.success) {
        results.push({
          email,
          success: true,
          message: 'Created successfully'
        })
        successCount++
      } else {
        results.push({
          email,
          success: false,
          message: result.message
        })
      }
    } catch (error) {
      results.push({
        email,
        success: false,
        message: error.message
      })
    }

    bulkProgress.value = Math.round(((i + 1) / lines.length) * 100)
    bulkResults.value = [...results]
  }

  bulkImporting.value = false
  bulkSuccess.value = `Import completed: ${successCount} of ${lines.length} users created successfully`

  // Refresh user list
  await fetchUsers()
}

const closeBulkModal = () => {
  showBulkModal.value = false
  bulkImportData.value = ''
  bulkError.value = ''
  bulkSuccess.value = ''
  bulkProgress.value = 0
  bulkResults.value = []
}
</script>
