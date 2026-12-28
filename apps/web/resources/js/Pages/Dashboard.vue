<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

type Locale = 'en' | 'km';
type Project = {
    uuid: string; title: string; description: string | null; topic: string | null;
    status: string; language: Locale; visibility: string;
    cloud_processing_allowed: boolean; updated_at: string;
};
type Page = { data: Project[]; total: number; current_page: number; last_page: number };
const locale = ref<Locale>('en');
const language = ref<Locale>('en');
const title = ref('');
const description = ref('');
const projects = ref<Project[]>([]);
const total = ref<number | null>(null);
const page = ref(1);
const lastPage = ref(1);
const loading = ref(true);
const saving = ref(false);
const uncertain = ref(false);
const created = ref(false);
const listError = ref<'session' | 'loadError' | null>(null);
const createError = ref<'session' | 'createError' | null>(null);
const errors = ref<Record<string, string[]>>({});

const strings = {
  en: {
    dashboard: 'Research dashboard', intro: 'Organize your private research projects in one place.',
    count: 'Authorized projects', new: 'Create research project', title: 'Project title',
    description: 'Description (optional)', language: 'Research language', english: 'English', khmer: 'Khmer',
    create: 'Create project', creating: 'Creating…', created: 'Project created.', list: 'Your projects',
    loading: 'Loading projects…', refresh: 'Refresh', empty: 'No projects yet. Create your first one.',
    loadError: 'Could not load projects. Please refresh.', session: 'Access denied or session expired. Sign in again.',
    createError: 'Creation could not be confirmed. Refresh the list before retrying.',
    previous: 'Previous', next: 'Next', page: 'Page', of: 'of',
    private: 'Private', localOnly: 'Local processing only', cloudAllowed: 'Cloud processing permitted',
    updated: 'Updated', noDescription: 'No description',
  },
  km: {
    dashboard: 'ផ្ទាំងគ្រប់គ្រងការស្រាវជ្រាវ', intro: 'រៀបចំគម្រោងស្រាវជ្រាវឯកជនរបស់អ្នកនៅកន្លែងតែមួយ។',
    count: 'គម្រោងដែលអ្នកអាចចូលប្រើ', new: 'បង្កើតគម្រោងស្រាវជ្រាវ', title: 'ចំណងជើងគម្រោង',
    description: 'ការពិពណ៌នា (មិនចាំបាច់)', language: 'ភាសាស្រាវជ្រាវ', english: 'អង់គ្លេស', khmer: 'ខ្មែរ',
    create: 'បង្កើតគម្រោង', creating: 'កំពុងបង្កើត…', created: 'បានបង្កើតគម្រោងរួច។', list: 'គម្រោងរបស់អ្នក',
    loading: 'កំពុងទាញយកគម្រោង…', refresh: 'ទាញយកម្តងទៀត', empty: 'មិនទាន់មានគម្រោងទេ។ បង្កើតគម្រោងដំបូង។',
    loadError: 'មិនអាចទាញយកគម្រោងបានទេ។ សូមព្យាយាមម្តងទៀត។', session: 'មិនអនុញ្ញាត ឬវគ្គបានផុតកំណត់។ សូមចូលគណនីម្តងទៀត។',
    createError: 'មិនអាចបញ្ជាក់ការបង្កើតបានទេ។ សូមទាញយកបញ្ជីម្តងទៀតមុនព្យាយាម។',
    previous: 'មុន', next: 'បន្ទាប់', page: 'ទំព័រ', of: 'នៃ',
    private: 'ឯកជន', localOnly: 'ដំណើរការក្នុងប្រព័ន្ធមូលដ្ឋានប៉ុណ្ណោះ', cloudAllowed: 'អនុញ្ញាត Cloud',
    updated: 'បានធ្វើបច្ចុប្បន្នភាព', noDescription: 'មិនមានការពិពណ៌នា',
  },
} as const;
const t = computed(() => strings[locale.value]);
const sessionError = (response: Response) => [401, 403, 419].includes(response.status);
function token(): string | null {
    const cookie = document.cookie.split(';').map(x => x.trim()).find(x => x.startsWith('XSRF-TOKEN='));
    if (!cookie) return null;
    try { return decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)); } catch { return null; }
}
function formatDate(value: string): string {
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat(locale.value === 'km' ? 'km-KH' : 'en', {dateStyle: 'medium'}).format(date);
}
async function loadProjects(requested = 1): Promise<void> {
    if (!Number.isSafeInteger(requested) || requested < 1) return;
    loading.value = true;
    listError.value = null;
    try {
        const response = await fetch('/api/projects?page=' + requested, {
            credentials: 'same-origin', redirect: 'error', cache: 'no-store', headers: {Accept: 'application/json'},
        });
        if (sessionError(response)) { listError.value = 'session'; projects.value = []; total.value = null; return; }
        if (!response.ok) throw new Error('Unable to load');
        const data: Page = await response.json();
        if (!Array.isArray(data.data) || !Number.isSafeInteger(data.total) || data.total < 0 ||
            !Number.isSafeInteger(data.current_page) || !Number.isSafeInteger(data.last_page) ||
            data.last_page < 1 || data.current_page < 1) throw new Error('Invalid response');
        if (data.current_page > data.last_page) { await loadProjects(data.last_page); return; }
        projects.value = data.data; total.value = data.total; page.value = data.current_page; lastPage.value = data.last_page;
        uncertain.value = false;
    } catch { projects.value = []; total.value = null; listError.value = 'loadError'; }
    finally { loading.value = false; }
}
function validation(value: unknown): Record<string, string[]> {
    const result: Record<string, string[]> = {};
    if (value && typeof value === 'object') {
        for (const key of ['title', 'description', 'language']) {
            const messages = (value as Record<string,unknown>)[key];
            if (Array.isArray(messages)) result[key] = messages.filter((x): x is string => typeof x === 'string');
        }
    }
    return result;
}
async function createProject(): Promise<void> {
    if (saving.value || uncertain.value || !title.value.trim()) return;
    saving.value = true; created.value = false; createError.value = null; errors.value = {};
    try {
        const csrf = token();
        if (!csrf) { createError.value = 'session'; return; }
        const response = await fetch('/api/projects', {
            method: 'POST', credentials: 'same-origin', redirect: 'error',
            headers: {Accept: 'application/json', 'Content-Type':'application/json','X-XSRF-TOKEN': csrf},
            body: JSON.stringify({title: title.value.trim(), description: description.value.trim() || null, language: language.value}),
        });
        if (sessionError(response)) { createError.value = 'session'; return; }
        if (response.status === 422) { errors.value = validation((await response.json()).errors); return; }
        if (response.status !== 201) throw new Error('Unconfirmed');
        created.value = true; title.value = ''; description.value = '';
        await loadProjects(1);
    } catch { createError.value = 'createError'; uncertain.value = true; }
    finally { saving.value = false; }
}
onMounted(() => { if (document.documentElement.lang.startsWith('km')) { locale.value = 'km'; language.value = 'km'; } void loadProjects(); });
</script>

<template>
    <Head :title="t.dashboard" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 :lang="locale" class="text-xl font-semibold text-gray-900">{{ t.dashboard }}</h2>
                <div role="group" aria-label="Language / ភាសា" class="flex gap-2">
                    <button type="button" lang="en" :aria-pressed="locale === 'en'" class="rounded-md border px-3 py-2 focus-visible:ring-2" :class="locale === 'en' ? 'bg-indigo-100' : 'bg-white'" @click="locale = 'en'">English</button>
                    <button type="button" lang="km" :aria-pressed="locale === 'km'" class="rounded-md border px-3 py-2 focus-visible:ring-2" :class="locale === 'km' ? 'bg-indigo-100' : 'bg-white'" @click="locale = 'km'">ខ្មែរ</button>
                </div>
            </div>
        </template>
        <main :lang="locale" class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6" :class="{ 'khmer-text': locale === 'km' }">
            <section class="rounded-2xl bg-indigo-950 p-6 text-white sm:p-10">
                <h1 class="text-2xl font-bold">{{ t.dashboard }}</h1><p class="mt-3 text-indigo-100">{{ t.intro }}</p>
                <p v-if="total !== null" class="mt-4 text-lg"><strong>{{ total }}</strong> {{ t.count }}</p>
            </section>
            <div class="grid items-start gap-6 lg:grid-cols-3">
                <section class="rounded-xl border bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-semibold">{{ t.new }}</h2>
                    <p v-if="created" role="status" class="mt-3 text-green-800">{{ t.created }}</p>
                    <p v-if="createError" role="alert" class="mt-3 text-red-700">{{ t[createError] }}</p>
                    <form class="mt-4 space-y-4" :aria-busy="saving" @submit.prevent="createProject">
                        <div><label for="project-title" class="block text-sm font-medium">{{ t.title }}</label>
                            <input id="project-title" v-model="title" required maxlength="255" :disabled="saving" :aria-invalid="Boolean(errors.title?.length)" class="mt-1 w-full rounded-lg border-gray-300" />
                            <p v-for="error in errors.title" :key="error" role="alert" class="text-sm text-red-700">{{ error }}</p></div>
                        <div><label for="project-desc" class="block text-sm font-medium">{{ t.description }}</label>
                            <textarea id="project-desc" v-model="description" rows="4" maxlength="5000" :disabled="saving" class="mt-1 w-full rounded-lg border-gray-300"></textarea>
                            <p v-for="error in errors.description" :key="error" role="alert" class="text-sm text-red-700">{{ error }}</p></div>
                        <div><label for="project-language" class="block text-sm font-medium">{{ t.language }}</label>
                            <select id="project-language" v-model="language" :disabled="saving" class="mt-1 w-full rounded-lg border-gray-300"><option value="en">{{ t.english }}</option><option value="km">{{ t.khmer }}</option></select>
                            <p v-for="error in errors.language" :key="error" role="alert" class="text-sm text-red-700">{{ error }}</p></div>
                        <button type="submit" :disabled="saving || uncertain || loading || !title.trim()" class="w-full rounded-lg bg-indigo-700 px-4 py-3 font-semibold text-white focus-visible:ring-2 disabled:opacity-50">{{ saving ? t.creating : t.create }}</button>
                    </form>
                </section>
                <section class="space-y-4 lg:col-span-2" :aria-busy="loading" aria-labelledby="project-list">
                    <div class="flex items-center justify-between gap-4"><h2 id="project-list" class="text-lg font-semibold">{{ t.list }}</h2>
                        <button type="button" :disabled="loading || saving" class="rounded-lg border bg-white px-3 py-2 focus-visible:ring-2 disabled:opacity-50" @click="loadProjects(page)">{{ t.refresh }}</button></div>
                    <p v-if="loading" role="status" class="rounded-xl border bg-white p-8">{{ t.loading }}</p>
                    <p v-else-if="listError" role="alert" class="rounded-xl bg-red-50 p-6 text-red-800">{{ t[listError] }}</p>
                    <p v-else-if="projects.length === 0" class="rounded-xl border bg-white p-8">{{ t.empty }}</p>
                    <template v-else>
                        <ul class="grid gap-4 sm:grid-cols-2">
                            <li v-for="project in projects" :key="project.uuid" class="min-w-0 rounded-xl border bg-white p-5 shadow-sm">
                                <p class="text-xs font-semibold text-indigo-800">{{ project.visibility === 'private' ? t.private : project.visibility }} · {{ project.status }}</p>
                                <h3 class="mt-3 break-words font-semibold text-gray-900">{{ project.title }}</h3>
                                <p class="mt-2 whitespace-pre-wrap break-words text-sm text-gray-600">{{ project.description || t.noDescription }}</p>
                                <p class="mt-4 text-xs text-gray-700">{{ t.language }}: {{ project.language === 'km' ? t.khmer : t.english }}</p>
                                <p class="mt-2 text-xs" :class="project.cloud_processing_allowed ? 'text-amber-800' : 'text-green-800'">{{ project.cloud_processing_allowed ? t.cloudAllowed : t.localOnly }}</p>
                                <p class="mt-2 text-xs text-gray-500">{{ t.updated }}: <time :datetime="project.updated_at">{{ formatDate(project.updated_at) }}</time></p>
                                <Link :href="'/projects/'+encodeURIComponent(project.uuid)+'/documents'" class="mt-4 inline-block rounded border px-3 py-2 font-medium text-indigo-700 focus-visible:ring-2">{{ locale === 'km' ? 'ឯកសារស្រាវជ្រាវ' : 'Research documents' }}</Link>
                            </li>
                        </ul>
                        <nav v-if="lastPage > 1" :aria-label="t.list" class="flex flex-wrap justify-between gap-3 rounded-xl border bg-white p-4">
                            <button type="button" :disabled="page <= 1 || loading || saving" class="rounded border px-3 py-2 disabled:opacity-50" @click="loadProjects(page - 1)">{{ t.previous }}</button>
                            <span aria-live="polite">{{ t.page }} {{ page }} {{ t.of }} {{ lastPage }}</span>
                            <button type="button" :disabled="page >= lastPage || loading || saving" class="rounded border px-3 py-2 disabled:opacity-50" @click="loadProjects(page + 1)">{{ t.next }}</button>
                        </nav>
                    </template>
                </section>
            </div>
        </main>
    </AuthenticatedLayout>
</template>
<style scoped>
.khmer-text { font-family: 'Noto Sans Khmer', 'Khmer OS System', system-ui, sans-serif; line-height: 1.8; }
</style>
