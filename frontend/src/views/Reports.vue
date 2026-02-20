<template>
  <div>
    <Navbar />
    <div class="container">
      <h2 class="mb-3">Reports & Analytics</h2>

      <div v-if="loading" class="loading">Loading...</div>

      <div v-else-if="stats">
        <!-- Period & Date Range Filter -->
        <div class="card mb-3" style="padding: 12px;">
          <div style="margin-bottom: 12px;">
            <label style="font-weight: 500; display: block; margin-bottom: 8px;">Filter by Period:</label>
            <select
              id="period-select"
              v-model="selectedPeriod"
              @change="updatePeriod(selectedPeriod)"
              style="padding: 6px 12px; font-size: 13px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer;"
            >
              <option v-for="p in periods" :key="p.value" :value="p.value">
                {{ p.label }}
              </option>
            </select>
          </div>
          
          <div style="border-top: 1px solid #e0e0e0; padding-top: 12px;">
            <label style="font-weight: 500; display: block; margin-bottom: 8px;">Or Select Custom Date Range:</label>
            <div style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
              <div>
                <label for="start-date" style="font-size: 13px; display: block; margin-bottom: 4px;">From:</label>
                <input
                  id="start-date"
                  type="date"
                  v-model="customStartDate"
                  style="padding: 6px 8px; font-size: 13px; border: 1px solid #ddd; border-radius: 4px;"
                />
              </div>
              <div>
                <label for="end-date" style="font-size: 13px; display: block; margin-bottom: 4px;">To:</label>
                <input
                  id="end-date"
                  type="date"
                  v-model="customEndDate"
                  style="padding: 6px 8px; font-size: 13px; border: 1px solid #ddd; border-radius: 4px;"
                />
              </div>
              <button
                @click="applyCustomDateRange"
                style="padding: 6px 12px; font-size: 13px; background-color: #2196F3; color: white; border: none; border-radius: 4px; cursor: pointer;"
              >
                Apply
              </button>
              <button
                v-if="isUsingCustomDateRange"
                @click="clearCustomDateRange"
                style="padding: 6px 12px; font-size: 13px; background-color: #757575; color: white; border: none; border-radius: 4px; cursor: pointer;"
              >
                Clear
              </button>
            </div>
          </div>
        </div>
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
        </div>

        <!-- Status Breakdown Chart -->
        <div class="card mb-3">
          <h3 class="mb-3">Request Status Distribution</h3>
          <div style="max-width: 400px; margin: 0 auto;">
            <canvas ref="statusChart"></canvas>
          </div>
        </div>

        <!-- Task Type Breakdown Chart and Bars -->
        <div class="row mb-3">
          <div class="col-2" style="flex: 0 0 50%;">
            <div class="card">
              <h3 class="mb-3">Requests by Task Type</h3>
              <div style="max-width: 100%; margin: 0 auto;">
                <canvas ref="taskChart"></canvas>
              </div>
            </div>
          </div>
          <div class="col-2" style="flex: 0 0 50%; padding-left: 12px;">
            <div class="card">
              <h3 class="mb-3">Task Type Details</h3>
              <div v-for="task in stats.by_task_type" :key="task.ict_task_requested" class="breakdown-item mb-2">
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                  <span style="font-weight: 500; font-size: 13px;">{{ task.ict_task_requested }}</span>
                  <span style="font-weight: 500; font-size: 13px;">{{ task.count }} ({{ ((task.count / stats.total) * 100).toFixed(1) }}%)</span>
                </div>
                <div style="width: 100%; height: 20px; background-color: #e0e0e0; border-radius: 4px; overflow: hidden;">
                  <div
                    :style="{
                      width: `${(task.count / stats.total) * 100}%`,
                      height: '100%',
                      backgroundColor: '#2196F3',
                      transition: 'width 0.3s ease'
                    }"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Division Breakdown Chart and Bars -->
        <div class="row">
          <div class="col-2" style="flex: 0 0 50%;">
            <div class="card">
              <h3 class="mb-3">Requests by Division</h3>
              <div style="max-width: 100%; margin: 0 auto;">
                <canvas ref="divisionChart"></canvas>
              </div>
            </div>
          </div>
          <div class="col-2" style="flex: 0 0 50%; padding-left: 12px;">
            <div class="card">
              <h3 class="mb-3">Division Details</h3>
              <div v-for="div in stats.by_division" :key="div.division" class="breakdown-item mb-2">
                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                  <span style="font-weight: 500; font-size: 13px;">{{ div.division }}</span>
                  <span style="font-weight: 500; font-size: 13px;">{{ div.count }} ({{ ((div.count / stats.total) * 100).toFixed(1) }}%)</span>
                </div>
                <div style="width: 100%; height: 20px; background-color: #e0e0e0; border-radius: 4px; overflow: hidden;">
                  <div
                    :style="{
                      width: `${(div.count / stats.total) * 100}%`,
                      height: '100%',
                      backgroundColor: '#4CAF50',
                      transition: 'width 0.3s ease'
                    }"
                  />
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { useServiceRequestStore } from '../stores/serviceRequest'
import { Chart as ChartJS, ArcElement, Tooltip, Legend, CategoryScale, LinearScale, BarElement, Title, DoughnutController, PieController } from 'chart.js'
import Navbar from '../components/Navbar.vue'

ChartJS.register(ArcElement, Tooltip, Legend, CategoryScale, LinearScale, BarElement, Title, DoughnutController, PieController)

const serviceRequestStore = useServiceRequestStore()

const stats = ref(null)
const loading = ref(true)
const statusChart = ref(null)
const taskChart = ref(null)
const divisionChart = ref(null)
let statusChartInstance = null
let taskChartInstance = null
let divisionChartInstance = null

const selectedPeriod = ref('all')
const periods = [
  { label: 'All Time', value: 'all' },
  { label: 'This Year', value: 'year' },
  { label: 'This Quarter', value: 'quarter' },
  { label: 'This Month', value: 'month' },
  { label: 'This Week', value: 'week' },
  { label: 'Today', value: 'day' }
]

const customStartDate = ref('')
const customEndDate = ref('')
const isUsingCustomDateRange = ref(false)

onMounted(async () => {
  await fetchStatistics()
})

const fetchStatistics = async () => {
  loading.value = true
  const params = {}
  
  if (isUsingCustomDateRange.value && customStartDate.value && customEndDate.value) {
    params.start_date = customStartDate.value
    params.end_date = customEndDate.value
  } else {
    params.period = selectedPeriod.value
  }
  
  const result = await serviceRequestStore.fetchStatistics(params)
  if (result.success) {
    stats.value = result.data
  }
  loading.value = false
}

const updatePeriod = async (newPeriod) => {
  selectedPeriod.value = newPeriod
  isUsingCustomDateRange.value = false
  await fetchStatistics()
}

const applyCustomDateRange = async () => {
  if (!customStartDate.value || !customEndDate.value) {
    alert('Please select both start and end dates')
    return
  }
  
  if (new Date(customStartDate.value) > new Date(customEndDate.value)) {
    alert('Start date must be before end date')
    return
  }
  
  isUsingCustomDateRange.value = true
  await fetchStatistics()
}

const clearCustomDateRange = async () => {
  customStartDate.value = ''
  customEndDate.value = ''
  isUsingCustomDateRange.value = false
  await fetchStatistics()
}

watch(stats, (newStats) => {
  if (newStats) {
    setTimeout(() => {
      initializeCharts()
    }, 100)
  }
}, { immediate: false })

const initializeCharts = () => {
  // Status Chart (Pie)
  if (statusChart.value) {
    const statusCtx = statusChart.value.getContext('2d')
    if (statusChartInstance) statusChartInstance.destroy()
    statusChartInstance = new ChartJS(statusCtx, {
      type: 'doughnut',
      data: {
        labels: ['Pending', 'In Progress', 'Resolved'],
        datasets: [
          {
            data: [stats.value.pending, stats.value.in_progress, stats.value.resolved],
            backgroundColor: ['#ff9800', '#2196F3', '#4CAF50'],
            borderColor: '#fff',
            borderWidth: 2
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              padding: 15,
              font: { size: 13 }
            }
          }
        }
      }
    })
  }

  // Task Type Chart (Doughnut)
  if (taskChart.value && stats.value.by_task_type.length > 0) {
    const taskCtx = taskChart.value.getContext('2d')
    if (taskChartInstance) taskChartInstance.destroy()
    const colors = ['#2196F3', '#4CAF50', '#ff9800', '#f44336', '#9c27b0', '#00bcd4', '#ffc107']
    taskChartInstance = new ChartJS(taskCtx, {
      type: 'doughnut',
      data: {
        labels: stats.value.by_task_type.map(t => t.ict_task_requested),
        datasets: [
          {
            data: stats.value.by_task_type.map(t => t.count),
            backgroundColor: colors.slice(0, stats.value.by_task_type.length),
            borderColor: '#fff',
            borderWidth: 2
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              padding: 10,
              font: { size: 12 },
              generateLabels: (chart) => {
                const data = chart.data
                return data.labels.map((label, i) => ({
                  text: `${label} (${data.datasets[0].data[i]})`,
                  fillStyle: data.datasets[0].backgroundColor[i],
                  hidden: false,
                  index: i
                }))
              }
            }
          }
        }
      }
    })
  }

  // Division Chart (Doughnut)
  if (divisionChart.value && stats.value.by_division.length > 0) {
    const divCtx = divisionChart.value.getContext('2d')
    if (divisionChartInstance) divisionChartInstance.destroy()
    const colors = ['#2196F3', '#4CAF50', '#ff9800', '#f44336', '#9c27b0', '#00bcd4', '#ffc107']
    divisionChartInstance = new ChartJS(divCtx, {
      type: 'doughnut',
      data: {
        labels: stats.value.by_division.map(d => d.division),
        datasets: [
          {
            data: stats.value.by_division.map(d => d.count),
            backgroundColor: colors.slice(0, stats.value.by_division.length),
            borderColor: '#fff',
            borderWidth: 2
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              padding: 10,
              font: { size: 12 },
              generateLabels: (chart) => {
                const data = chart.data
                return data.labels.map((label, i) => ({
                  text: `${label} (${data.datasets[0].data[i]})`,
                  fillStyle: data.datasets[0].backgroundColor[i],
                  hidden: false,
                  index: i
                }))
              }
            }
          }
        }
      }
    })
  }
}
</script>
