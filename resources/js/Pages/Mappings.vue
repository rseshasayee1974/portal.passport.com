<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div>
        <h2 class="text-2xl font-bold text-white">Application Access Map</h2>
        <p class="text-slate-400 text-sm mt-1">Assign users permission scopes and roles on specific platforms.</p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Forms Column -->
        <div class="lg:col-span-1 space-y-6">
          <!-- Assignment Form -->
          <!-- <div class="bg-slate-800/40 border border-slate-700 rounded-2xl p-6 shadow-xl">
            <h3 class="text-lg font-bold text-white mb-4">Grant App Access</h3>
            <form @submit.prevent="submitAssignment" class="space-y-4">
              <div class="flex flex-col gap-1.5">
                <label class="block text-xs font-semibold uppercase text-slate-400">Select User</label>
                <Select
                  v-model="form.user_id"
                  :options="users"
                  optionLabel="name"
                  optionValue="id"
                  placeholder="Choose user..."
                  filter
                  class="w-full text-sm"
                >
                  <template #value="slotProps">
                    <span v-if="slotProps.value" class="text-slate-200">
                      {{ users.find(u => u.id === slotProps.value)?.name }} ({{ users.find(u => u.id === slotProps.value)?.email }})
                    </span>
                    <span v-else class="text-slate-400">{{ slotProps.placeholder }}</span>
                  </template>
                  <template #option="slotProps">
                    <span class="text-xs">{{ slotProps.option.name }} ({{ slotProps.option.email }})</span>
                  </template>
                </Select>
              </div>

              <div class="flex flex-col gap-1.5">
                <label class="block text-xs font-semibold uppercase text-slate-400">Select Application</label>
                <Select
                  v-model="form.application_id"
                  :options="applications"
                  optionLabel="app_name"
                  optionValue="id"
                  placeholder="Choose application..."
                  class="w-full text-sm"
                />
              </div>

              <div class="flex flex-col gap-1.5">
                <label class="block text-xs font-semibold uppercase text-slate-400">Assigned Role</label>
                <Select
                  v-model="form.role"
                  :options="roles"
                  optionLabel="role_name"
                  optionValue="role_name"
                  placeholder="Choose role..."
                  class="w-full text-sm"
                >
                  <template #option="slotProps">
                    <span class="text-xs">{{ slotProps.option.role_name }} - {{ slotProps.option.description }}</span>
                  </template>
                </Select>
              </div>

              <div class="flex flex-col gap-1.5">
                <label class="block text-xs font-semibold uppercase text-slate-400">Access Status</label>
                <Select
                  v-model="form.status"
                  :options="[
                    { label: 'Active', value: 'active' },
                    { label: 'Inactive (Suspended)', value: 'inactive' }
                  ]"
                  optionLabel="label"
                  optionValue="value"
                  placeholder="Choose status..."
                  class="w-full text-sm"
                />
              </div>

              <Button
                type="submit"
                label="Save Access Permission"
                icon="pi pi-check"
                class="w-full mt-2"
              />
            </form>
          </div> -->

          <!-- Import External Users Form -->
          <div class="bg-slate-800/40 border border-slate-700 rounded-2xl p-6 shadow-xl">
            <h3 class="text-lg font-bold text-white mb-2">Import External Users</h3>
            <p class="text-slate-400 text-xs mb-4">Query external system to register & map user details.</p>
            
            <div class="space-y-4">
              <div class="flex flex-col gap-1.5">
                <label class="block text-xs font-semibold uppercase text-slate-400">Select Application Source</label>
                <Select
                  v-model="importForm.application_id"
                  :options="applications"
                  optionLabel="app_name"
                  optionValue="id"
                  placeholder="Choose application..."
                  class="w-full text-sm"
                />
              </div>

              <div>
                <Button
                  type="button"
                  @click="fetchExternalUser"
                  :loading="fetching"
                  :disabled="!importForm.application_id"
                  label="Fetch Users from Application"
                  icon="pi pi-sync"
                  severity="info"
                  class="w-full font-semibold"
                />
                <Message v-if="fetchError" severity="error" class="mt-3 text-xs" :closable="false">
                  {{ fetchError }}
                </Message>
              </div>

              <!-- Dropdown/Search when multiple external users are fetched -->
              <div v-if="externalUsersList.length > 0" class="space-y-4 pt-3 border-t border-slate-700/40">
                <div class="flex flex-col gap-1.5">
                  <label class="block text-xs font-semibold uppercase text-slate-400">Filter User Email/Phone</label>
                  <InputText
                    v-model="externalSearchQuery"
                    placeholder="Type email to filter..."
                    class="w-full text-sm"
                  />
                </div>

                <div class="flex flex-col gap-1.5">
                  <label class="block text-xs font-semibold uppercase text-slate-400">Select User to Import</label>
                  <Select
                    v-model="selectedExternalEmail"
                    @change="onSelectExternalUser($event.value)"
                    :options="filteredExternalUsers"
                    optionLabel="email_address"
                    optionValue="email_address"
                    placeholder="Choose user..."
                    filter
                    class="w-full text-sm"
                  >
                    <template #option="slotProps">
                      <span class="text-xs">{{ slotProps.option.email_address }} {{ slotProps.option.phone ? '(' + slotProps.option.phone + ')' : '' }}</span>
                    </template>
                  </Select>
                </div>
              </div>

              <!-- Fetched user information & mapping fields -->
              <div v-if="fetchedUser" class="p-4 bg-slate-900/50 rounded-xl border border-slate-700/60 space-y-4">
                <div class="border-b border-slate-700/40 pb-2">
                  <h4 class="text-xs font-bold uppercase text-slate-400">Fetched User Details</h4>
                  <p class="text-xs text-blue-400 font-mono mt-1">{{ fetchedUser.email }}</p>
                </div>

                <div class="flex flex-col gap-1.5">
                  <label class="block text-xs font-semibold uppercase text-slate-400">Full Name</label>
                  <InputText
                    v-model="fetchedUser.name"
                    required
                    placeholder="Enter User Full Name"
                    class="w-full text-sm"
                  />
                </div>



                <div class="flex flex-col gap-1.5">
                  <label class="block text-xs font-semibold uppercase text-slate-400">Assigned Role</label>
                  <Select
                    v-model="importForm.role"
                    :options="roles"
                    optionLabel="role_name"
                    optionValue="role_name"
                    placeholder="Choose role..."
                    class="w-full text-sm"
                  >
                    <template #option="slotProps">
                      <span class="text-xs">{{ slotProps.option.role_name }} - {{ slotProps.option.description }}</span>
                    </template>
                  </Select>
                </div>

                <div class="flex flex-col gap-1.5">
                  <label class="block text-xs font-semibold uppercase text-slate-400">Access Status</label>
                  <Select
                    v-model="importForm.status"
                    :options="[
                      { label: 'Active', value: 'active' },
                      { label: 'Inactive (Suspended)', value: 'inactive' }
                    ]"
                    optionLabel="label"
                    optionValue="value"
                    placeholder="Choose status..."
                    class="w-full text-sm"
                  />
                </div>

                <Button
                  type="button"
                  @click="importAndMapUser"
                  :loading="importing"
                  :disabled="!importForm.application_id || !fetchedUser.name"
                  label="Import & Grant Access"
                  icon="pi pi-user-plus"
                  severity="success"
                  class="w-full font-semibold"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- List Mappings -->
        <div class="lg:col-span-2 bg-slate-800/50 border border-slate-700 rounded-2xl overflow-hidden shadow-xl">
          <div class="p-4 bg-slate-900/40 border-b border-slate-700">
            <h3 class="text-sm font-bold text-slate-200">Active Permissions Registry</h3>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
              <thead>
                <tr class="bg-slate-900/20 border-b border-slate-700 text-slate-400 text-xs font-semibold uppercase">
                  <th class="p-4">User</th>
                  <th class="p-4">App Target</th>
                  <th class="p-4">Role Assigned</th>
                  <th class="p-4">Status</th>
                  <th class="p-4 text-right">Revoke</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-700/50 text-slate-300">
                <template v-for="u in users" :key="'user-maps-' + u.id">
                  <tr v-for="appMap in u.applications" :key="'map-' + u.id + '-' + appMap.id" class="hover:bg-slate-800/30 transition">
                    <td class="p-4">
                      <div class="font-medium text-white">{{ u.name }}</div>
                      <div class="text-xs text-slate-400">{{ u.email }}</div>
                    </td>
                    <td class="p-4 font-semibold text-slate-200">{{ appMap.app_name }}</td>
                    <td class="p-4">
                      <span class="px-2 py-0.5 bg-slate-700 text-slate-300 rounded text-xs font-mono font-medium">{{ appMap.role }}</span>
                    </td>
                    <td class="p-4">
                      <span :class="[appMap.status === 'active' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-rose-500/10 text-rose-400', 'px-2 py-0.5 rounded text-xs font-medium border border-current/10']">
                        {{ appMap.status }}
                      </span>
                    </td>
                    <td class="p-4 text-right">
                      <button @click="handleRevokeAppAccess(u.id, appMap.id)" class="text-xs text-rose-400 hover:text-rose-300 font-semibold transition">Revoke</button>
                    </td>
                  </tr>
                </template>
                <tr v-if="!hasAnyMappings">
                  <td colspan="5" class="p-8 text-center text-slate-500">No application mappings configured.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script>
import axios from 'axios';
import Select from 'primevue/select';
import InputText from 'primevue/inputtext';
import Button from 'primevue/button';
import Message from 'primevue/message';
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';

export default {
  components: {
    AuthenticatedLayout,
    Select,
    InputText,
    Button,
    Message
  },
  inject: ['showToast'],
  data() {
    return {
      users: [],
      applications: [],
      roles: [],
      form: {
        user_id: '',
        application_id: '',
        role: 'user',
        status: 'active'
      },
      token: '',
      fetching: false,
      fetchError: '',
      fetchedUser: null,
      externalUsersList: [],
      externalSearchQuery: '',
      importForm: {
        application_id: '',
        role: 'user',
        status: 'active'
      },
      importing: false,
      selectedExternalEmail: null
    };
  },
  computed: {
    hasAnyMappings() {
      return this.users.some(u => u.applications && u.applications.length > 0);
    },
    filteredExternalUsers() {
      if (!this.externalSearchQuery) {
        return this.externalUsersList;
      }
      const query = this.externalSearchQuery.toLowerCase();
      return this.externalUsersList.filter(u => {
        const email = (u.email_address || '').toLowerCase();
        const phone = (u.phone || '').toLowerCase();
        return email.includes(query) || phone.includes(query);
      });
    }
  },
  mounted() {
    this.fetchData();
  },
  methods: {
    async fetchData() {
      try {
        const [usersRes, appsRes, rolesRes] = await Promise.all([
          axios.get('/api/v1/admin/users'),
          axios.get('/api/v1/admin/applications'),
          axios.get('/api/v1/admin/roles')
        ]);
        if (usersRes.data.status) this.users = usersRes.data.data;
        if (appsRes.data.status) this.applications = appsRes.data.data;
        if (rolesRes.data.status) this.roles = rolesRes.data.data;
      } catch (err) {
        if (this.showToast) this.showToast('Failed to load mapping dependencies', 'error');
      }
    },
    async submitAssignment() {
      try {
        const res = await axios.post('/api/v1/admin/users/assign-role', this.form);
        if (res.data.status) {
          if (this.showToast) this.showToast('Application access granted.');
          // Refresh user mappings
          this.fetchData();
          // Reset form options but keep standard defaults
          this.form.user_id = '';
          this.form.application_id = '';
          this.form.role = 'user';
          this.form.status = 'active';
        }
      } catch (err) {
        if (this.showToast) this.showToast('Failed to assign application role.', 'error');
      }
    },
    async handleRevokeAppAccess(userId, appId) {
      if (!confirm('Are you sure you want to revoke this user\'s access to the application?')) return;
      try {
        const res = await axios.post('/api/v1/admin/users/remove-access', {
          user_id: userId,
          application_id: appId
        });
        if (res.data.status) {
          if (this.showToast) this.showToast('Access permission revoked.');
          this.fetchData();
        }
      } catch (err) {
        if (this.showToast) this.showToast('Failed to revoke access.', 'error');
      }
    },
    onSelectExternalUser(email) {
      if (!email) {
        this.fetchedUser = null;
        return;
      }
      const found = this.externalUsersList.find(u => u.email_address === email);
      if (found) {
        const namePart = email.split('@')[0];
        const formattedName = namePart.replace(/[._-]/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
        this.fetchedUser = {
          name: formattedName,
          email: found.email_address,
          phone: found.phone || '',
          api_data: found // keep the full API object
        };
      } else {
        this.fetchedUser = null;
      }
    },
    async fetchExternalUser() {
      this.fetching = true;
      this.fetchError = '';
      this.fetchedUser = null;
      this.externalUsersList = [];
      this.externalSearchQuery = '';
      try {
        const params = { application_id: this.importForm.application_id };
        const res = await axios.get('/api/v1/admin/users/fetch-external', { params });
        if (res.data.status || res.data.success) {
            const responseData = res.data.data;
            // Normalize external users data for UI
            if (Array.isArray(responseData)) {
              // Map each external user to a consistent shape expected by the UI
              this.externalUsersList = responseData.map(u => ({
                email_address: u.email || u.email_address,
                name: u.name || u.username || (u.email || u.email_address || '').split('@')[0],
                phone: u.phone || u.mobile || '',
                api_data : u
              }));
            } else if (responseData && Array.isArray(responseData.data)) {
              this.externalUsersList = responseData.data.map(u => ({
                email_address: u.email || u.email_address,
                name: u.name || u.username || (u.email || u.email_address || '').split('@')[0],
                phone: u.phone || u.mobile || '',
                api_data : u
              }));
            } else {
              const userObj = responseData.data || responseData.user || responseData.result || responseData;
              const email = userObj.email || userObj.email_address;
              if (userObj && email) {
                this.fetchedUser = {
                  name: userObj.name || userObj.username || email.split('@')[0],
                  email: email,
                  phone: userObj.phone || userObj.mobile || '',
                  api_data: userObj
                };
              } else {
                this.fetchError = 'User details not found in response.';
              }
            }
        } else {
          this.fetchError = res.data.message || 'Error fetching user details.';
        }
      } catch (err) {
        console.error('Fetch external user error:', err);
        this.fetchError = err.response?.data?.message || err.response?.data?.error || err.message || 'Failed to fetch user details. Check token validity.';
      } finally {
        this.fetching = false;
      }
    },
    async importAndMapUser() {
      if (!this.fetchedUser) return;
      this.importing = true;
      try {
        const res = await axios.post('/api/v1/admin/users/import-external', {
          email: this.fetchedUser.email,
          name: this.fetchedUser.name,
          phone: this.fetchedUser.phone,
          api_user_id: this.fetchedUser.api_data ? this.fetchedUser.api_data.id : null,
          application_id: this.importForm.application_id,
          role: this.importForm.role,
          status: this.importForm.status
        });
        if (res.data.status) {
          if (this.showToast) this.showToast('User imported and mapped successfully.');
          
          this.token = '';
          this.fetchedUser = null;
          this.externalUsersList = [];
          this.externalSearchQuery = '';
          this.importForm.application_id = '';
          this.importForm.role = 'user';
          this.importForm.status = 'active';
          
          this.fetchData();
        }
      } catch (err) {
        alert(err.response?.data?.message || 'Failed to import and map user.');
      } finally {
        this.importing = false;
      }
    }
  }
};
</script>
