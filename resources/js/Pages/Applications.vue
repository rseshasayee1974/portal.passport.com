<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold text-white">Registered Applications</h2>
          <p class="text-slate-400 text-sm mt-1">Manage single sign-on app integration profiles.</p>
        </div>
        <Button
          @click="openAppModal(null)"
          label="Register App"
          icon="pi pi-plus"
          class="shadow-lg shadow-blue-500/10"
        />
      </div>

      <div class="bg-slate-800/50 border border-slate-700 rounded-2xl overflow-hidden shadow-xl">
        <DataTable :value="applications" class="w-full text-sm" dataKey="id" responsiveLayout="scroll">
          <Column field="app_name" header="App Name" class="font-semibold text-white">
            <template #body="slotProps">
              {{ slotProps.data.app_name }}
            </template>
          </Column>
          <Column field="app_code" header="App Code">
            <template #body="slotProps">
              <span class="px-2 py-0.5 bg-slate-700 rounded text-xs text-slate-300 font-mono">{{ slotProps.data.app_code }}</span>
            </template>
          </Column>
          <Column field="domain" header="SSO Domain">
            <template #body="slotProps">
              <a :href="slotProps.data.domain" target="_blank" class="text-blue-400 hover:underline">{{ slotProps.data.domain }}</a>
            </template>
          </Column>
          <Column field="status" header="Status">
            <template #body="slotProps">
              <span :class="[slotProps.data.status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-slate-700/35 text-slate-400 border border-slate-700/50', 'px-2.5 py-0.5 rounded-full text-xs font-medium']">
                {{ slotProps.data.status }}
              </span>
            </template>
          </Column>
          <Column header="Actions" headerClass="text-right" bodyClass="text-right">
            <template #body="slotProps">
              <div class="flex justify-end gap-3">
                <Button label="Edit" severity="secondary" variant="text" size="small" class="p-0 font-semibold text-blue-400 hover:text-blue-300" @click="openAppModal(slotProps.data)" />
                <Button label="Delete" severity="danger" variant="text" size="small" class="p-0 font-semibold text-rose-400 hover:text-rose-300" @click="handleDeleteApp(slotProps.data.id)" />
              </div>
            </template>
          </Column>
          <template #empty>
            <div class="p-8 text-center text-slate-500">No applications registered.</div>
          </template>
        </DataTable>
      </div>

      <!-- Application Form Modal -->
      <div v-if="appModal.show" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 z-50">
        <div class="w-full max-w-lg bg-slate-800 border border-slate-700 rounded-2xl shadow-2xl overflow-hidden">
          <div class="p-6 border-b border-slate-700 flex justify-between items-center bg-slate-900/40">
            <h3 class="text-lg font-bold text-white">{{ appModal.isEdit ? 'Configure Application' : 'Register Application' }}</h3>
            <button @click="appModal.show = false" class="text-slate-400 hover:text-slate-100 text-xl font-bold">×</button>
          </div>
          <form @submit.prevent="submitAppForm" class="p-6 space-y-4">
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">Application Name</label>
              <InputText type="text" v-model="appModal.form.app_name" required placeholder="Modo Mines" class="w-full text-sm" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">Application Code</label>
              <InputText type="text" v-model="appModal.form.app_code" :disabled="appModal.isEdit" required placeholder="modomines" class="w-full text-sm font-mono" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">SSO Callback Domain URL</label>
              <InputText type="url" v-model="appModal.form.domain" required placeholder="https://modomines.com" class="w-full text-sm" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">Description (Optional)</label>
              <Textarea v-model="appModal.form.description" placeholder="Operations management dashboard..." class="w-full text-sm" rows="3" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">Status</label>
              <Select
                v-model="appModal.form.status"
                :options="[
                  { label: 'Active', value: 'active' },
                  { label: 'Inactive', value: 'inactive' }
                ]"
                optionLabel="label"
                optionValue="value"
                class="w-full text-sm"
              />
            </div>
            <div class="pt-4 flex justify-end gap-3 border-t border-slate-700">
              <Button type="button" label="Cancel" severity="secondary" @click="appModal.show = false" class="text-sm font-semibold" />
              <Button type="submit" label="Save Config" class="text-sm font-semibold" />
            </div>
          </form>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script>
import axios from 'axios';
import Button from 'primevue/button';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';

export default {
  components: {
    AuthenticatedLayout,
    Button,
    DataTable,
    Column,
    InputText,
    Select,
    Textarea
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
      applications: [],
      appModal: {
        show: false,
        isEdit: false,
        form: { id: '', app_name: '', app_code: '', domain: '', description: '', status: 'active' }
      }
    };
  },
  mounted() {
    this.fetchApplications();
  },
  methods: {
    async fetchApplications() {
      try {
        const res = await axios.get('/api/v1/admin/applications');
        if (res && res.data && res.data.status) {
          this.applications = res.data.data;
        }
      } catch (err) {
        if (this.showToast) this.showToast('Failed to load applications', 'error');
      }
    },
    openAppModal(app) {
      if (app) {
        this.appModal.isEdit = true;
        this.appModal.form = { ...app };
      } else {
        this.appModal.isEdit = false;
        this.appModal.form = { id: '', app_name: '', app_code: '', domain: '', description: '', status: 'active' };
      }
      this.appModal.show = true;
    },
    async submitAppForm() {
      try {
        if (this.appModal.isEdit) {
          const res = await axios.put(`/api/v1/admin/applications/${this.appModal.form.id}`, this.appModal.form);
          if (res && res.data && res.data.status) {
            if (this.showToast) this.showToast('Application updated successfully.');
            this.fetchApplications();
          }
        } else {
          const res = await axios.post('/api/v1/admin/applications', this.appModal.form);
          if (res && res.data && res.data.status) {
            if (this.showToast) this.showToast('Application registered successfully.');
            this.fetchApplications();
          }
        }
        this.appModal.show = false;
      } catch (err) {
        if (this.showToast) this.showToast(err.response?.data?.message || 'Error processing request.', 'error');
      }
    },
    async handleDeleteApp(id) {
      if (!confirm('Are you sure you want to delete this application? All user mappings will be deleted.')) return;
      try {
        const res = await axios.delete(`/api/v1/admin/applications/${id}`);
        if (res && res.data && res.data.status) {
          if (this.showToast) this.showToast('Application deleted.');
          this.fetchApplications();
        }
      } catch (err) {
        if (this.showToast) this.showToast('Failed to delete application.', 'error');
      }
    }
  }
};
</script>
