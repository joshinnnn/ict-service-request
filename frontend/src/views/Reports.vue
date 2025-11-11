<template>
  <div>
    <Navbar />
    <div class="container">
      <h2 class="mb-3">Reports & Analytics</h2>

      <div v-if="loading" class="loading">Loading...</div>

      <div v-else-if="stats">
        <!-- Summary Statistics -->
        <div class="row mb-3">
          <div class="col-4">
            <div class="stats-card">
              <h3>{{ stats.total }}</h3>
              <p>Total Requests</p>
            </div>
          </div>
          <div class="col-4">
            <div class="stats-card" style="border-left: 4px solid #ff9800;">
              <h3>{{ stats.pending }}</h3>
              <p>Pending</p>
            </div>
          </div>
          <div class="col-4">
            <div class="stats-card" style="border-left: 4px solid #2196F3;">
              <h3>{{ stats.in_progress }}</h3>
              <p>In Progress</p>
            </div>
          </div>
        </div>

        <div class="row mb-3">
          <div class="col-4">
            <div class="stats-card" style="border-left: 4px solid #4CAF50;">
              <h3>{{ stats.resolved }}</h3>
              <p>Resolved</p>
            </div>
          </div>
          <div class="col-4">
            <div class="stats-card" style="border-left: 4px solid #757575;">
              <h3>{{ stats.closed }}</h3>
              <p>Closed</p>
            </div>
          </div>
        </div>

        <!-- Task Type Breakdown -->
        <div class="card mb-3">
          <h3 class="mb-3">Requests by Task Type</h3>
          <table>
            <thead>
              <tr>
                <th>Task Type</th>
                <th>Count</th>
                <th>Percentage</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="task in stats.by_task_type" :key="task.ict_task_requested">
                <td>{{ task.ict_task_requested }}</td>
                <td>{{ task.count }}</td>
                <td>{{ ((task.count / stats.total) * 100).toFixed(1) }}%</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Division Breakdown -->
        <div class="card">
          <h3 class="mb-3">Requests by Division</h3>
          <table>
            <thead>
              <tr>
                <th>Division</th>
                <th>Count</th>
                <th>Percentage</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="div in stats.by_division" :key="div.division">
                <td>{{ div.division }}</td>
                <td>{{ div.count }}</td>
                <td>{{ ((div.count / stats.total) * 100).toFixed(1) }}%</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useServiceRequestStore } from '../stores/serviceRequest'
import Navbar from '../components/Navbar.vue'

const serviceRequestStore = useServiceRequestStore()

const stats = ref(null)
const loading = ref(true)

onMounted(async () => {
  await fetchStatistics()
})

const fetchStatistics = async () => {
  loading.value = true
  const result = await serviceRequestStore.fetchStatistics()
  if (result.success) {
    stats.value = result.data
  }
  loading.value = false
}
</script>
