<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div>
        <h2 class="text-2xl font-bold text-white">System Audit Trails</h2>
        <p class="text-slate-400 text-sm mt-1">Review SSO security, authentication, and database modifications log history.</p>
      </div>

      <div class="bg-slate-800/50 border border-slate-700 rounded-2xl overflow-hidden shadow-xl">
        <DataTable :value="auditLogs" class="w-full text-sm" dataKey="id" responsiveLayout="scroll">
          <Column header="Time">
            <template #body="slotProps">
              <span class="text-xs font-mono text-slate-400">{{ formatDate(slotProps.data.created_at) }}</span>
            </template>
          </Column>
          <Column header="Actor">
            <template #body="slotProps">
              <div v-if="slotProps.data.user">
                <span class="font-medium text-slate-200">{{ slotProps.data.user.name }}</span>
              </div>
              <span v-else class="text-slate-500 italic">Guest</span>
            </template>
          </Column>
          <Column header="Category">
            <template #body="slotProps">
              <span class="px-2 py-0.5 bg-slate-700 rounded text-xs text-slate-300 font-mono">{{ slotProps.data.module_name }}</span>
            </template>
          </Column>
          <Column header="Action" class="font-semibold text-white">
            <template #body="slotProps">
              {{ slotProps.data.action }}
            </template>
          </Column>
          <Column header="Description" class="text-xs text-slate-300">
            <template #body="slotProps">
              {{ slotProps.data.description }}
            </template>
          </Column>
          <Column header="IP Address">
            <template #body="slotProps">
              <span class="font-mono text-xs text-slate-400">{{ slotProps.data.ip_address || '127.0.0.1' }}</span>
            </template>
          </Column>
          <template #empty>
            <div class="p-8 text-center text-slate-500">No audit logs available.</div>
          </template>
        </DataTable>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script>
import axios from 'axios';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';

export default {
  components: {
    AuthenticatedLayout,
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
      auditLogs: []
    };
  },
  mounted() {
    this.fetchAuditLogs();
  },
  methods: {
    formatDate(dateString) {
      if (!dateString) return '';
      const date = new Date(dateString);
      return date.toLocaleString();
    },
    async fetchAuditLogs() {
      try {
        const res = await axios.get('/api/v1/admin/audit-logs');
        if (res && res.data && res.data.status) {
          this.auditLogs = res.data.data;
        }
      } catch (err) {
        if (this.showToast) this.showToast('Failed to load audit logs', 'error');
      }
    }
  }
};
</script>
