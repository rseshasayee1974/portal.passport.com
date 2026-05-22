<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 class="text-2xl font-bold text-white">SSO Users</h2>
          <p class="text-slate-400 text-sm mt-1">Manage global user credentials and check status.</p>
        </div>
        <Button
          @click="openUserModal(null)"
          label="Create User"
          icon="pi pi-plus"
          class="shadow-lg shadow-blue-500/10"
        />
      </div>

      <div class="bg-slate-800/50 border border-slate-700 rounded-2xl overflow-hidden shadow-xl">
        <DataTable :value="users" class="w-full text-sm" dataKey="id" responsiveLayout="scroll">
          <Column header="User">
            <template #body="slotProps">
              <div>
                <div class="font-semibold text-white">{{ slotProps.data.name }}</div>
                <div class="text-xs text-slate-400">{{ slotProps.data.email }}</div>
              </div>
            </template>
          </Column>
          <Column header="Phone">
            <template #body="slotProps">
              <span class="font-mono text-xs text-slate-300">{{ slotProps.data.phone || 'N/A' }}</span>
            </template>
          </Column>
          <Column header="Status">
            <template #body="slotProps">
              <span :class="[slotProps.data.status === 'active' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20', 'px-2.5 py-0.5 rounded-full text-xs font-medium']">
                {{ slotProps.data.status }}
              </span>
            </template>
          </Column>
          <Column header="App Access Count">
            <template #body="slotProps">
              <span class="px-2 py-0.5 bg-slate-700 rounded-md text-xs font-semibold">
                {{ slotProps.data.applications ? slotProps.data.applications.length : 0 }} apps
              </span>
            </template>
          </Column>
          <Column header="Last Login">
            <template #body="slotProps">
              <span class="text-xs text-slate-400">{{ slotProps.data.last_login_at ? formatDate(slotProps.data.last_login_at) : 'Never' }}</span>
            </template>
          </Column>
          <Column header="Actions" headerClass="text-right" bodyClass="text-right">
            <template #body="slotProps">
              <div class="flex justify-end gap-3">
                <Button label="Edit" severity="secondary" variant="text" size="small" class="p-0 font-semibold text-blue-400 hover:text-blue-300" @click="openUserModal(slotProps.data)" />
                <Button label="Delete" severity="danger" variant="text" size="small" class="p-0 font-semibold text-rose-400 hover:text-rose-300" @click="handleDeleteUser(slotProps.data.id)" />
              </div>
            </template>
          </Column>
          <template #empty>
            <div class="p-8 text-center text-slate-500">No users registered.</div>
          </template>
        </DataTable>
      </div>

      <!-- User Form Modal -->
      <div v-if="userModal.show" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 z-50">
        <div class="w-full max-w-lg bg-slate-800 border border-slate-700 rounded-2xl shadow-2xl overflow-hidden">
          <div class="p-6 border-b border-slate-700 flex justify-between items-center bg-slate-900/40">
            <h3 class="text-lg font-bold text-white">{{ userModal.isEdit ? 'Edit User Details' : 'Create User Account' }}</h3>
            <button @click="userModal.show = false" class="text-slate-400 hover:text-slate-100 text-xl font-bold">×</button>
          </div>
          <form @submit.prevent="submitUserForm" class="p-6 space-y-4">
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">Full Name</label>
              <InputText type="text" v-model="userModal.form.name" required placeholder="John Doe" class="w-full text-sm" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">Email Address</label>
              <InputText type="email" v-model="userModal.form.email" required placeholder="john@example.com" class="w-full text-sm" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">Phone Number (Optional)</label>
              <InputText type="text" v-model="userModal.form.phone" placeholder="+123456789" class="w-full text-sm" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">
                Password <span v-if="userModal.isEdit" class="text-slate-500">(Leave blank to keep unchanged)</span>
              </label>
              <InputText type="password" v-model="userModal.form.password" :required="!userModal.isEdit" placeholder="••••••••" class="w-full text-sm" />
            </div>
            <div class="flex flex-col gap-1.5">
              <label class="block text-xs font-semibold uppercase text-slate-400">Account Status</label>
              <Select
                v-model="userModal.form.status"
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
              <Button type="button" label="Cancel" severity="secondary" @click="userModal.show = false" class="text-sm font-semibold" />
              <Button type="submit" label="Save User" class="text-sm font-semibold" />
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
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';

export default {
  components: {
    AuthenticatedLayout,
    Button,
    DataTable,
    Column,
    InputText,
    Select
  },
  inject: {
    showToast: {
      from: 'showToast',
      default: () => (msg, type = 'success') => {
        // No-op fallback – silent when provider missing
      }
    }
  },
  data() {
    return {
      users: [],
      userModal: {
        show: false,
        isEdit: false,
        form: { id: '', name: '', email: '', phone: '', password: '', status: 'active' }
      }
    };
  },
  mounted() {
    this.fetchUsers();
  },
  methods: {
    formatDate(dateString) {
      if (!dateString) return '';
      const date = new Date(dateString);
      return date.toLocaleString();
    },
    async fetchUsers() {
      try {
        const res = await axios.get('/api/v1/admin/users');
        if (res && res.data && res.data.status) {
          this.users = res.data.data;
        }
      } catch (err) {
        if (this.showToast) this.showToast('Failed to load users', 'error');
      }
    },
    openUserModal(user) {
      if (user) {
        this.userModal.isEdit = true;
        this.userModal.form = { id: user.id, name: user.name, email: user.email, phone: user.phone || '', password: '', status: user.status };
      } else {
        this.userModal.isEdit = false;
        this.userModal.form = { id: '', name: '', email: '', phone: '', password: '', status: 'active' };
      }
      this.userModal.show = true;
    },
    async submitUserForm() {
      try {
        if (this.userModal.isEdit) {
          const res = await axios.put(`/api/v1/admin/users/${this.userModal.form.id}`, this.userModal.form);
          if (res && res.data && res.data.status) {
            if (this.showToast) this.showToast('User account updated.');
            this.fetchUsers();
          }
        } else {
          const res = await axios.post('/api/v1/admin/users', this.userModal.form);
          if (res && res.data && res.data.status) {
            if (this.showToast) this.showToast('User account created successfully.');
            this.fetchUsers();
          }
        }
        this.userModal.show = false;
      } catch (err) {
        if (this.showToast) this.showToast(err.response?.data?.message || 'Error saving user.', 'error');
      }
    },
    async handleDeleteUser(id) {
      if (id === this.$page.props.auth?.user?.id) {
        alert('You cannot delete your own logged-in admin account.');
        return;
      }
      if (!confirm('Are you sure you want to delete this user? All user sessions and app mappings will be removed.')) return;
      try {
        const res = await axios.delete(`/api/v1/admin/users/${id}`);
        if (res && res.data && res.data.status) {
          if (this.showToast) this.showToast('User deleted.');
          this.fetchUsers();
        }
      } catch (err) {
        if (this.showToast) this.showToast('Failed to delete user.', 'error');
      }
    }
  }
};
</script>
