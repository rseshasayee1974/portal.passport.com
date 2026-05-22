<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div>
        <h2 class="text-2xl font-bold text-white">Active User Sessions</h2>
        <p class="text-slate-400 text-sm mt-1">Audit active SSO JWT tokens and force logout/revoke access if necessary.</p>
      </div>

      <div class="bg-slate-800/50 border border-slate-700 rounded-2xl overflow-hidden shadow-xl">
        <DataTable :value="sessions" class="w-full text-sm" dataKey="id" responsiveLayout="scroll">
          <Column header="User Details">
            <template #body="slotProps">
              <div v-if="slotProps.data.user">
                <div class="font-semibold text-white">{{ slotProps.data.user.name }}</div>
                <div class="text-xs text-slate-400">{{ slotProps.data.user.email }}</div>
              </div>
              <div v-else class="text-slate-500 italic">Unknown user</div>
            </template>
          </Column>
          <Column header="IP Address">
            <template #body="slotProps">
              <span class="font-mono text-xs">{{ slotProps.data.ip_address || 'Unknown' }}</span>
            </template>
          </Column>
          <Column header="User Agent">
            <template #body="slotProps">
              <div class="text-xs text-slate-400 max-w-xs truncate" :title="slotProps.data.user_agent">{{ slotProps.data.user_agent || 'N/A' }}</div>
            </template>
          </Column>
          <Column header="Logged In">
            <template #body="slotProps">
              <span class="text-xs">{{ formatDate(slotProps.data.login_at) }}</span>
            </template>
          </Column>
          <Column header="Session Status">
            <template #body="slotProps">
              <span :class="[
                slotProps.data.status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' :
                slotProps.data.status === 'revoked' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/20' :
                'bg-slate-700/35 text-slate-400 border border-slate-700/50',
                'px-2.5 py-0.5 rounded-full text-xs font-medium'
              ]">
                {{ slotProps.data.status }}
              </span>
            </template>
          </Column>
          <Column header="Terminate" headerClass="text-right" bodyClass="text-right">
            <template #body="slotProps">
              <div class="flex justify-end">
                <Button
                  v-if="slotProps.data.status === 'active'"
                  @click="handleRevokeSession(slotProps.data.id)"
                  label="Force Revoke"
                  severity="danger"
                  variant="text"
                  size="small"
                  class="p-0 font-bold text-rose-400 hover:text-rose-300"
                />
                <span v-else class="text-slate-500 text-xs italic">-</span>
              </div>
            </template>
          </Column>
          <template #empty>
            <div class="p-8 text-center text-slate-500">No active login sessions recorded.</div>
          </template>
        </DataTable>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script>
import axios from 'axios';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';

export default {
  components: {
    AuthenticatedLayout,
    Button,
    DataTable,
    Column
  },
  inject: {
    showToast: {
      from: 'showToast',
      default: () => (msg, type = 'success') => {
        console.warn('showToast not provided:', msg, type);
      }
    }
  },
  data() {
    return {
      sessions: []
    };
  },
  mounted() {
    this.fetchSessions();
  },
  methods: {
    formatDate(dateString) {
      if (!dateString) return '';
      const date = new Date(dateString);
      return date.toLocaleString();
    },
    async fetchSessions() {
      try {
        const res = await axios.get('/api/v1/admin/sessions');
        if (res && res.data && res.data.status) {
          this.sessions = res.data.data;
        }
      } catch (err) {
        if (this.showToast) this.showToast('Failed to load sessions', 'error');
      }
    },
    async handleRevokeSession(sessionId) {
      if (!confirm('Are you sure you want to terminate this SSO session? The user will be automatically logged out.')) return;
      try {
        const res = await axios.post(`/api/v1/admin/sessions/${sessionId}/revoke`);
        if (res && res.data && res.data.status) {
          if (this.showToast) this.showToast('User SSO session terminated.');
          this.fetchSessions();
        }
      } catch (err) {
        if (this.showToast) this.showToast('Failed to terminate session.', 'error');
      }
    }
  }
};
</script>
