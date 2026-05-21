<template>
  <div class="min-h-screen bg-slate-900 text-slate-100 font-sans flex flex-col">
    <div class="flex-1 flex items-center justify-center p-6 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-blue-900 via-slate-900 to-black">
      <div class="w-full max-w-md bg-slate-800/80 backdrop-blur-md rounded-2xl border border-slate-700 p-8 shadow-2xl">
        <div class="text-center mb-8">
          <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-blue-600 text-white font-bold text-2xl mb-4 shadow-lg shadow-blue-500/20">
            OM
          </div>
          <h1 class="text-2xl font-bold tracking-tight text-white">OneModo SSO Panel</h1>
          <p class="text-slate-400 mt-2 text-sm">Central Identity & Access Management</p>
        </div>

        <form @submit.prevent="handleLogin" class="space-y-6">
          <div v-if="loginError" class="p-3.5 bg-rose-500/10 border border-rose-500/30 text-rose-400 rounded-xl text-sm text-center">
            {{ loginError }}
          </div>

          <div class="flex flex-col gap-1.5">
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Email Address</label>
            <InputText
              type="email"
              v-model="loginForm.email"
              required
              placeholder="admin@onemodo.com"
              class="w-full"
            />
          </div>

          <div class="flex flex-col gap-1.5">
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Password</label>
            <InputText
              type="password"
              v-model="loginForm.password"
              required
              placeholder="••••••••"
              class="w-full"
            />
          </div>

          <Button
            type="submit"
            :loading="loginLoading"
            label="Sign In"
            class="w-full font-semibold"
          />
        </form>
        
        <div class="mt-6 text-center text-xs text-slate-500 border-t border-slate-700/50 pt-4">
          Demo: admin@onemodo.com / Password123
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { router } from '@inertiajs/vue3';
import InputText from 'primevue/inputtext';
import Button from 'primevue/button';

export default {
  components: {
    InputText,
    Button
  },
  data() {
    return {
      loginForm: {
        email: 'admin@onemodo.com',
        password: 'Password123'
      },
      loginLoading: false,
      loginError: ''
    };
  },
  methods: {
    handleLogin() {
      this.loginLoading = true;
      this.loginError = '';
      router.post('/login', this.loginForm, {
        onError: (errs) => {
          this.loginError = errs.email || 'Authentication failed. Please verify credentials.';
          this.loginLoading = false;
        },
        onFinish: () => {
          this.loginLoading = false;
        }
      });
    }
  }
};
</script>
