<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post('/admin/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Sign in" />
    <div class="zr-login">
        <div class="zr-card">
            <div class="zr-brand zr-display" style="color: var(--zr-forest); padding: 0 0 1rem"><i></i> ZoneRun admin</div>
            <p class="zr-muted">Sign in to review claims, runs, and reports.</p>
            <form @submit.prevent="submit">
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" v-model="form.email" type="email" class="form-control" :class="{ 'is-invalid': form.errors.email }" autocomplete="username" required autofocus />
                    <div class="invalid-feedback">{{ form.errors.email }}</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input id="password" v-model="form.password" type="password" class="form-control" autocomplete="current-password" required />
                </div>
                <div class="form-check mb-3">
                    <input id="remember" v-model="form.remember" type="checkbox" class="form-check-input" />
                    <label class="form-check-label" for="remember">Keep me signed in</label>
                </div>
                <button class="btn btn-primary w-100" :disabled="form.processing">Sign in</button>
            </form>
        </div>
    </div>
</template>
