<template>
  <nav class="navbar">
    <div class="navbar-content">
      <router-link to="/" class="navbar-brand">
        ICT Service Request System
      </router-link>
      <ul class="navbar-nav">
        <li><router-link to="/requests/new">New Request</router-link></li>
        <template v-if="authStore.isAuthenticated">
          <li><router-link to="/dashboard">Dashboard</router-link></li>
          <li v-if="authStore.isAdmin || authStore.isITPersonnel">
            <router-link to="/reports">Reports</router-link>
          </li>
          <li v-if="authStore.isAdmin">
            <router-link to="/users">User Management</router-link>
          </li>
          <li>
            <span>{{ authStore.user?.first_name }} ({{ authStore.user?.role?.name }})</span>
          </li>
          <li>
            <button @click="handleLogout" class="btn btn-secondary btn-sm">Logout</button>
          </li>
        </template>
      </ul>
    </div>
  </nav>
</template>

<script setup>
import { useAuthStore } from '../stores/auth'

const authStore = useAuthStore()

const handleLogout = () => {
  authStore.logout()
}
</script>
