<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
type Locale = 'en' | 'km';
type Pdf = { uuid:string; title:string; original_filename:string; file_size:number; processing_status:string; created_at:string };
type Page = { data:Pdf[]; current_page:number; last_page:number; total:number };
const props = defineProps<{project:{uuid:string;title:string};canUpload:boolean}>();
const locale=ref<Locale>('en');
const rows=ref<Pdf[]>([]); const total=ref<number|null>(null);
const page=ref(1); const lastPage=ref(1); const loading=ref(true); const sending=ref(false);
const uncertain=ref(false); const complete=ref(false);
const file=ref<File|null>(null); const input=ref<HTMLInputElement|null>(null); const errors=ref<string[]>([]);
type Problem = 'loadError'|'session'|'tooLarge'|'invalid'|'duplicate'|'unconfirmed';
const listError=ref<Problem|null>(null); const uploadError=ref<Problem|null>(null);
const api = computed(() => '/api/projects/'+encodeURIComponent(props.project.uuid)+'/documents');
const lang = {
en:{dashboard:'Dashboard',docs:'Research documents',intro:'Private PDF library. Extraction and AI processing are not available yet.',
upload:'Upload PDF',uploadInfo:'PDF files up to 25 MB. Files stay in private storage.',choose:'Choose PDF',sending:'Uploading…',done:'Document uploaded.',
readonly:'You have read-only document access.',total:'Documents',refresh:'Refresh',loading:'Loading documents…',empty:'No documents yet.',
download:'Download PDF',uploaded:'Uploaded (not extracted)',previous:'Previous',next:'Next',page:'Page',of:'of',
session:'Access denied or session expired. Reload or sign in again.',loadError:'Unable to load the documents.',
tooLarge:'File exceeds upload limit.',invalid:'Choose a valid PDF.',duplicate:'This PDF is already in the project.',
unconfirmed:'Upload could not be confirmed. Refresh and check the list before retrying.'},
km:{dashboard:'ផ្ទាំងគ្រប់គ្រង',docs:'ឯកសារស្រាវជ្រាវ',intro:'បណ្ណាល័យ PDF ឯកជន។ ការទាញអត្ថបទ និង AI មិនទាន់មានទេ។',
upload:'បញ្ចូល PDF',uploadInfo:'ឯកសារ PDF ទំហំមិនលើស 25 MB។ ឯកសាររក្សាទុកជាឯកជន។',choose:'ជ្រើសរើស PDF',sending:'កំពុងបញ្ចូល…',done:'បានបញ្ចូលឯកសាររួច។',
readonly:'អ្នកមានសិទ្ធិអានឯកសារប៉ុណ្ណោះ។',total:'ឯកសារ',refresh:'ទាញយកបញ្ជីម្តងទៀត',loading:'កំពុងទាញយកឯកសារ…',empty:'មិនទាន់មានឯកសារ។',
download:'ទាញយក PDF',uploaded:'បានបញ្ចូល (មិនទាន់ទាញអត្ថបទ)',previous:'មុន',next:'បន្ទាប់',page:'ទំព័រ',of:'នៃ',
session:'មិនអនុញ្ញាត ឬវគ្គបានផុតកំណត់។ សូមចូលគណនីម្តងទៀត។',loadError:'មិនអាចទាញយកឯកសារបានទេ។',
tooLarge:'ឯកសារធំជាងទំហំកំណត់។',invalid:'សូមជ្រើសរើស PDF ត្រឹមត្រូវ។',duplicate:'PDF មានក្នុងគម្រោងនេះរួចហើយ។',
unconfirmed:'មិនអាចបញ្ជាក់ការបញ្ចូលបានទេ។ សូមទាញយកបញ្ជីម្តងទៀតមុនព្យាយាម។'}
} as const;
const t=computed(()=>lang[locale.value]);
const sessionError=(r:Response)=>[401,403,419].includes(r.status);
function csrf():string|null{
    const cookie=document.cookie.split(';').map(x=>x.trim()).find(x=>x.startsWith('XSRF-TOKEN='));
    if(!cookie)return null;
    try{return decodeURIComponent(cookie.slice('XSRF-TOKEN='.length));}catch{return null;}
}
function size(n:number):string {return n<1024?n+' B':n<1048576?(n/1024).toFixed(1)+' KiB':(n/1048576).toFixed(2)+' MiB';}
function clearFile(){file.value=null;if(input.value)input.value.value='';}
function choose(event:Event){
    const selected=(event.target as HTMLInputElement).files?.[0]??null;
    complete.value=false;uploadError.value=null;errors.value=[];file.value=null;
    if(!selected)return;
    if(!selected.size||!selected.name.toLowerCase().endsWith('.pdf')||(selected.type&&selected.type!=='application/pdf')){uploadError.value='invalid';clearFile();return;}
    if(selected.size>25*1024*1024){uploadError.value='tooLarge';clearFile();return;}
    file.value=selected;
}
async function loadDocuments(requested=1){
    if(!Number.isSafeInteger(requested)||requested<1)return;
    loading.value=true;listError.value=null;
    try{
        const response=await fetch(api.value+'?page='+requested,{credentials:'same-origin',redirect:'error',cache:'no-store',headers:{Accept:'application/json'}});
        if(sessionError(response)){listError.value='session';rows.value=[];total.value=null;return;}
        if(!response.ok)throw Error('load failed');
        const result:Page=await response.json();
        if(!Array.isArray(result.data)||!Number.isSafeInteger(result.total)||result.total<0||!Number.isSafeInteger(result.current_page)||!Number.isSafeInteger(result.last_page)||result.current_page<1||result.last_page<1)throw Error('invalid page');
        if(result.current_page>result.last_page){await loadDocuments(result.last_page);return;}
        rows.value=result.data;total.value=result.total;page.value=result.current_page;lastPage.value=result.last_page;uncertain.value=false;
    }catch{listError.value='loadError';rows.value=[];total.value=null;}finally{loading.value=false;}
}
async function upload(){
    if(!props.canUpload||sending.value||loading.value||uncertain.value||!file.value)return;
    sending.value=true;complete.value=false;uploadError.value=null;errors.value=[];
    try{
        const token=csrf();if(!token){uploadError.value='session';return;}
        const form=new FormData();form.append('file',file.value);
        const response=await fetch(api.value,{method:'POST',credentials:'same-origin',redirect:'error',headers:{Accept:'application/json','X-XSRF-TOKEN':token},body:form});
        if(sessionError(response)){uploadError.value='session';return;}
        if(response.status===409){uploadError.value='duplicate';return;}
        if(response.status===413){uploadError.value='tooLarge';return;}
        if(response.status===422){const result=await response.json().catch(()=>null);const e=result?.errors?.file;errors.value=Array.isArray(e)?e.filter((s:unknown):s is string=>typeof s==='string'):[];if(!errors.value.length)uploadError.value='invalid';return;}
        if(response.status!==201)throw Error('unconfirmed');
        const data=await response.json();
        if(typeof data?.uuid!=='string')throw Error('invalid response');
        clearFile();complete.value=true;await loadDocuments(1);
    }catch{uploadError.value='unconfirmed';uncertain.value=true;clearFile();}finally{sending.value=false;}
}
onMounted(()=>{if(document.documentElement.lang.startsWith('km'))locale.value='km';void loadDocuments()});
</script>

<template>
<Head :title="t.docs" />
<AuthenticatedLayout>
  <template #header><div class="flex flex-wrap justify-between gap-4"><div><Link href="/dashboard" class="text-indigo-700 hover:underline">{{ t.dashboard }}</Link><h2 class="mt-1 text-xl font-semibold">{{t.docs}}</h2></div>
  <div role="group" aria-label="Language / ភាសា" class="flex gap-2"><button type="button" lang="en" :aria-pressed="locale==='en'" class="rounded border px-3 py-2 focus-visible:ring-2" :class="locale==='en'?'bg-indigo-100':'bg-white'" @click="locale='en'">English</button><button type="button" lang="km" :aria-pressed="locale==='km'" class="rounded border px-3 py-2 focus-visible:ring-2" :class="locale==='km'?'bg-indigo-100':'bg-white'" @click="locale='km'">ខ្មែរ</button></div></div></template>
  <main :lang="locale" :class="{'khmer':locale==='km'}" class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6">
    <section class="rounded-2xl bg-indigo-950 p-6 text-white sm:p-10"><p class="text-sm text-indigo-200">{{ t.docs }}</p><h1 class="mt-2 break-words text-2xl font-bold">{{ project.title }}</h1><p class="mt-3 text-indigo-100">{{t.intro}}</p></section>
    <section v-if="canUpload" class="rounded-xl border bg-white p-5 shadow-sm">
      <h2 class="font-semibold">{{ t.upload }}</h2><p class="mt-2 text-sm text-gray-600">{{t.uploadInfo}}</p>
      <p v-if="complete" role="status" class="mt-3 text-green-800">{{ t.done }}</p><p v-if="uploadError" role="alert" class="mt-3 text-red-800">{{t[uploadError]}}</p>
      <form class="mt-4 space-y-4" :aria-busy="sending" @submit.prevent="upload">
        <label for="pdf" class="block text-sm font-medium">{{t.choose}}</label>
        <input id="pdf" ref="input" type="file" accept=".pdf,application/pdf" required :disabled="sending||uncertain" class="block w-full rounded border p-3 disabled:opacity-50" @change="choose">
        <p v-for="error in errors" :key="error" role="alert" class="text-sm text-red-700">{{error}}</p>
        <button type="submit" :disabled="!file||sending||loading||uncertain" class="rounded-lg bg-indigo-700 px-4 py-3 text-white focus-visible:ring-2 disabled:opacity-50">{{sending?t.sending:t.upload}}</button>
      </form>
    </section>
    <p v-else class="rounded-xl border bg-white p-4">{{t.readonly}}</p>
    <section :aria-busy="loading" aria-labelledby="documents-heading" class="space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2"><h2 id="documents-heading" class="font-semibold">{{t.total}}<span v-if="total!==null">: {{total}}</span></h2><button type="button" :disabled="loading||sending" class="rounded border bg-white px-3 py-2 disabled:opacity-50" @click="loadDocuments(uncertain?1:page)">{{t.refresh}}</button></div>
      <p v-if="loading" role="status" class="rounded-xl border bg-white p-6">{{t.loading}}</p>
      <p v-else-if="listError" role="alert" class="rounded-xl bg-red-50 p-6 text-red-800">{{t[listError]}}</p>
      <p v-else-if="rows.length===0" class="rounded-xl border bg-white p-6">{{t.empty}}</p>
      <template v-else>
        <ul class="grid gap-4 md:grid-cols-2"><li v-for="item in rows" :key="item.uuid" class="min-w-0 rounded-xl border bg-white p-5 shadow-sm">
          <p class="text-xs font-bold text-red-800">PDF · {{size(item.file_size)}}</p><h3 class="mt-2 break-words font-semibold">{{item.title}}</h3><p class="mt-1 break-all text-sm text-gray-500">{{item.original_filename}}</p><p class="mt-3 text-sm">{{item.processing_status==='uploaded'?t.uploaded:item.processing_status}}</p>
          <a :href="api+'/'+encodeURIComponent(item.uuid)+'/download'" :aria-label="t.download+': '+item.original_filename" class="mt-4 inline-block rounded border px-3 py-2 font-medium text-indigo-700 focus-visible:ring-2">{{t.download}}</a></li></ul>
        <nav v-if="lastPage>1" :aria-label="t.docs" class="flex justify-between gap-2 rounded-xl border bg-white p-4"><button type="button" :disabled="page<=1||loading||sending||uncertain" class="rounded border px-3 py-2 disabled:opacity-40" @click="loadDocuments(page-1)">{{t.previous}}</button><span aria-live="polite">{{t.page}} {{page}} {{t.of}} {{lastPage}}</span><button type="button" :disabled="page>=lastPage||loading||sending||uncertain" class="rounded border px-3 py-2 disabled:opacity-40" @click="loadDocuments(page+1)">{{t.next}}</button></nav>
      </template>
    </section>
  </main>
</AuthenticatedLayout>
</template>
<style scoped>.khmer{font-family:'Noto Sans Khmer','Khmer OS System',system-ui,sans-serif;line-height:1.8}</style>
