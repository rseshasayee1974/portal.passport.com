<template>
  <div class="min-h-screen bg-slate-900 text-slate-100 font-sans flex flex-col md:flex-row">
    <!-- Sidebar -->
    <aside class="w-full md:w-64 bg-slate-950 border-r border-slate-800 flex flex-col">
      <div class="p-6 border-b border-slate-800 flex items-center justify-between">
        <div class="flex items-center space-x-3">
          <span class="w-8 h-8 rounded-lg bg-blue-600 text-white font-bold flex items-center justify-center">O</span>
          <span class="font-bold text-white text-lg tracking-wide">OneModo SSO</span>
        </div>
      </div>

      <nav class="flex-1 p-4 space-y-1">
        <Link
          v-for="tab in tabs"
          :key="tab.id"
          :href="tab.href"
          :class="[
            $page.url.startsWith(tab.href)
              ? 'bg-blue-600/10 text-blue-400 border-l-2 border-blue-500'
              : 'text-slate-400 hover:bg-slate-900 hover:text-slate-100 border-l-2 border-transparent',
            'w-full flex items-center px-4 py-3 text-sm font-medium rounded-r-lg transition text-left'
          ]"
        >
          <span class="mr-3">{{ tab.icon }}</span>
          {{ tab.name }}
        </Link>
      </nav>

      <!-- User Info / Logout -->
      <div class="p-4 border-t border-slate-800 bg-slate-900/40">
        <div class="flex items-center space-x-3 mb-3">
          <div class="w-10 h-10 rounded-full bg-slate-700 flex items-center justify-center text-slate-100 font-bold uppercase border border-slate-600">
            {{ user.name ? user.name[0] : 'A' }}
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-slate-200 truncate">{{ user.name }}</p>
            <p class="text-xs text-slate-400 truncate">{{ user.email }}</p>
          </div>
        </div>
        <Button
          @click="handleLogout"
          label="Logout"
          severity="secondary"
          class="w-full p-button-sm text-xs font-semibold"
        />
      </div>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 p-6 md:p-8 overflow-y-auto">
      <!-- Toast Feedback notifications -->
      <div v-if="toast.show" :class="[
        toast.type === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400' : 'bg-rose-500/10 border-rose-500/30 text-rose-400',
        'fixed bottom-6 right-6 border p-4 rounded-xl shadow-xl backdrop-blur-md flex items-center space-x-3 z-50 transition-all duration-300'
      ]">
        <span>{{ toast.type === 'success' ? '✓' : '✗' }}</span>
        <span class="text-sm font-medium">{{ toast.message }}</span>
      </div>

      <slot />
    </main>
  </div>
</template>

<script>
import { Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';

export default {
  components: {
    Link,
    Button
  },
  data() {
    return {
      tabs: [
        { id: 'applications', name: 'Applications', icon: '📱', href: '/applications' },
        { id: 'users', name: 'SSO Users', icon: '👥', href: '/users' },
        { id: 'mappings', name: 'App Mappings', icon: '🔗', href: '/mappings' },
        { id: 'sessions', name: 'Active Sessions', icon: '🔐', href: '/sessions' },
        { id: 'audit', name: 'Audit Trail', icon: '📝', href: '/audit-logs' }
      ],
      toast: {
        show: false,
        message: '',
        type: 'success'
      }
    };
  },
  computed: {
    user() {
      return this.$page.props.auth?.user || { name: 'Admin', email: 'admin@onemodo.com' };
    }
  },
  provide() {
    return {
      showToast: this.showToast
    };
  },
  methods: {
    showToast(message, type = 'success') {
      this.toast.message = message;
      this.toast.type = type;
      this.toast.show = true;
      setTimeout(() => {
        this.toast.show = false;
      }, 3500);
    },
    handleLogout() {
      router.post('/logout');
    }
  }
};
</script>
