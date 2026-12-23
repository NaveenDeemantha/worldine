<script setup>
import AuthenticatedLayout from '@/Backend/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    destinations: {
        type: Array,
        default: () => [],
    },
    packages: {
        type: Array,
        default: () => [],
    },
    maxPackages: {
        type: Number,
        default: 35,
    },
});

const isPackageLimitReached = computed(() => props.packages.length >= props.maxPackages);

watch(isPackageLimitReached, (reached) => {
    if (!reached) {
        pkgForm.clearErrors('limit');
    }
});

const activeTab = ref('packages'); // 'packages' | 'destinations'
const searchQuery = ref('');

// Modals State
const isDestinationModalOpen = ref(false);
const isPackageModalOpen = ref(false);
const editingDestination = ref(null);
const editingPackage = ref(null);

// Image Previews
const destImagePreview = ref(null);
const pkgImagePreview = ref(null);

// Destination Form
const destForm = useForm({
    id: null,
    name: '',
    type: 'outbound',
    subtitle: '',
    description: '',
    image: null,
    badge: '',
    is_glimpse: true,
    is_featured: true,
    is_active: true,
});

// Package Form with Day-by-Day Itineraries
const pkgForm = useForm({
    id: null,
    destination_id: '',
    title: '',
    subtitle: '',
    category: 'srilanka-inbound',
    price: null,
    currency: 'USD',
    duration_days: 6,
    duration_nights: 5,
    badge: 'Popular Choice',
    main_image: null,
    overview: '',
    is_featured: true,
    is_active: true,
    days: [],
});

// Destination Image File Handler
const onDestFileChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        destForm.image = file;
        destImagePreview.value = URL.createObjectURL(file);
    }
};

// Package Image File Handler
const onPkgFileChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        pkgForm.main_image = file;
        pkgImagePreview.value = URL.createObjectURL(file);
    }
};

// Add a Day to Package Itinerary
const addItineraryDay = () => {
    const nextDayNum = pkgForm.days.length + 1;
    pkgForm.days.push({
        day_number: nextDayNum,
        title: `Day ${nextDayNum}: Sightseeing & Exploration`,
        description: '',
        image: '',
        accommodation: '4-Star Luxury Resort',
        meals: 'Breakfast & Dinner',
    });
};

const removeItineraryDay = (index) => {
    pkgForm.days.splice(index, 1);
    pkgForm.days.forEach((day, idx) => {
        day.day_number = idx + 1;
    });
};

// Open Destination Modal
const openDestinationModal = (dest = null) => {
    editingDestination.value = dest;
    destImagePreview.value = null;
    if (dest) {
        destForm.id = dest.id;
        destForm.name = dest.name;
        destForm.type = dest.type;
        destForm.subtitle = dest.subtitle || '';
        destForm.description = dest.description || '';
        destForm.image = dest.image || null;
        destForm.badge = dest.badge || '';
        destForm.is_glimpse = dest.is_glimpse;
        destForm.is_featured = dest.is_featured;
        destForm.is_active = dest.is_active;
        if (dest.image) destImagePreview.value = dest.image;
    } else {
        destForm.reset();
        destForm.id = null;
    }
    isDestinationModalOpen.value = true;
};

// Open Package Modal
const openPackageModal = (pkg = null) => {
    if (!pkg && isPackageLimitReached.value) {
        return;
    }
    pkgForm.clearErrors();
    editingPackage.value = pkg;
    pkgImagePreview.value = null;
    if (pkg) {
        pkgForm.id = pkg.id;
        pkgForm.destination_id = pkg.destination_id;
        pkgForm.title = pkg.title;
        pkgForm.subtitle = pkg.subtitle || '';
        pkgForm.category = pkg.category;
        pkgForm.price = pkg.price;
        pkgForm.currency = pkg.currency || 'USD';
        pkgForm.duration_days = pkg.duration_days;
        pkgForm.duration_nights = pkg.duration_nights;
        pkgForm.badge = pkg.badge || '';
        pkgForm.main_image = pkg.main_image || null;
        pkgForm.overview = pkg.overview || '';
        pkgForm.is_featured = pkg.is_featured;
        pkgForm.is_active = pkg.is_active;
        pkgForm.days = pkg.itinerary_days ? pkg.itinerary_days.map(d => ({ ...d })) : [];
        if (pkg.main_image) pkgImagePreview.value = pkg.main_image;
    } else {
        pkgForm.reset();
        pkgForm.currency = 'USD';
        pkgForm.id = null;
        if (props.destinations.length > 0) {
            pkgForm.destination_id = props.destinations[0].id;
        }
        pkgForm.days = [
            { day_number: 1, title: 'Day 1: Arrival & Hotel Check-in', description: '', image: '', accommodation: '4-Star Resort', meals: 'Dinner Included' },
            { day_number: 2, title: 'Day 2: City Tour & Landmarks', description: '', image: '', accommodation: '4-Star Resort', meals: 'Breakfast & Dinner' },
        ];
    }
    isPackageModalOpen.value = true;
};

const saveDestination = () => {
    if (destForm.id) {
        router.post(route('admin.destinations.update', destForm.id), {
            _method: 'put',
            ...destForm.data()
        }, {
            onSuccess: () => { isDestinationModalOpen.value = false; }
        });
    } else {
        destForm.post(route('admin.destinations.store'), {
            onSuccess: () => { isDestinationModalOpen.value = false; }
        });
    }
};

const deleteDestination = (destId) => {
    if (confirm('Are you sure you want to delete this destination and its associated packages?')) {
        router.delete(route('admin.destinations.destroy', destId));
    }
};

const savePackage = () => {
    pkgForm.post(route('admin.packages.store'), {
        onSuccess: () => { isPackageModalOpen.value = false; }
    });
};

const deletePackage = (pkgId) => {
    if (confirm('Are you sure you want to delete this tour package?')) {
        router.delete(route('admin.packages.destroy', pkgId));
    }
};

// Filtered Lists
const filteredPackages = computed(() => {
    if (!searchQuery.value) return props.packages;
    const q = searchQuery.value.toLowerCase();
    return props.packages.filter(p => p.title.toLowerCase().includes(q) || (p.destination && p.destination.name.toLowerCase().includes(q)));
});

const filteredDestinations = computed(() => {
    if (!searchQuery.value) return props.destinations;
    const q = searchQuery.value.toLowerCase();
    return props.destinations.filter(d => d.name.toLowerCase().includes(q) || d.type.toLowerCase().includes(q));
});
</script>

<template>
    <Head title="Destinations & Tour Packages - Admin Portal" />

    <AuthenticatedLayout>
        <div class="space-y-6 font-spinnaker">
            
            <!-- HEADER TABS & ACTIONS BAR -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
                
                <div class="flex items-center space-x-2 bg-slate-100 p-1.5 rounded-xl self-start md:self-auto">
                    <button 
                        @click="activeTab = 'packages'"
                        :class="[
                            'px-4 py-2 rounded-lg text-xs font-extrabold transition-all',
                            activeTab === 'packages' ? 'bg-white text-[#0D47A1] shadow-xs' : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        Tour Packages ({{ packages.length }})
                    </button>
                    <button 
                        @click="activeTab = 'destinations'"
                        :class="[
                            'px-4 py-2 rounded-lg text-xs font-extrabold transition-all',
                            activeTab === 'destinations' ? 'bg-white text-[#0D47A1] shadow-xs' : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        Destinations & Carousel ({{ destinations.length }})
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="relative w-full sm:w-64 flex items-center">
                        <input 
                            type="text" 
                            v-model="searchQuery" 
                            placeholder="Search tours or regions..." 
                            class="w-full pl-9 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#2196F3]"
                        />
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 pointer-events-none fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </div>

                    <button 
                        @click="openDestinationModal()" 
                        class="px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold border border-slate-200 transition-colors shadow-xs flex items-center justify-center space-x-1.5 whitespace-nowrap"
                    >
                        <span>+ Add Destination</span>
                    </button>

                    <button 
                        @click="openPackageModal()" 
                        :disabled="isPackageLimitReached"
                        :title="isPackageLimitReached ? `Maximum limit of ${maxPackages} tour packages reached` : 'Create a new tour package'"
                        class="px-4 py-2.5 rounded-xl bg-[#0D47A1] hover:bg-[#1565C0] text-white text-xs font-extrabold transition-all shadow-md flex items-center justify-center space-x-1.5 whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-[#0D47A1]"
                    >
                        <span>+ Create Tour Package</span>
                    </button>
                </div>
            </div>

            <!-- PACKAGE LIMIT REACHED ALERT (Only shown when limit is reached) -->
            <div
                v-if="isPackageLimitReached || pkgForm.errors.limit"
                role="alert"
                class="flex items-start space-x-3 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 shadow-xs"
            >
                <svg class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div class="text-xs leading-relaxed">
                    <p class="font-extrabold text-amber-950">
                        Tour Package Limit Reached ({{ packages.length }} / {{ maxPackages }})
                    </p>
                    <p class="font-medium text-amber-800 mt-0.5">
                        {{ pkgForm.errors.limit || `You have reached the maximum limit of ${maxPackages} tour packages (including active and draft packages). Please delete an existing package before creating a new one.` }}
                    </p>
                </div>
            </div>

            <!-- TAB 1: TOUR PACKAGES TABLE VIEW -->
            <div v-if="activeTab === 'packages'" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="w-full text-left text-xs whitespace-nowrap">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-extrabold border-b border-slate-200">
                            <tr>
                                <th class="py-4 px-6">Package Name</th>
                                <th class="py-4 px-4">Destination Region</th>
                                <th class="py-4 px-4">Price & Duration</th>
                                <th class="py-4 px-4">Itinerary</th>
                                <th class="py-4 px-4 text-center">Status</th>
                                <th class="py-4 px-6 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                            <tr v-for="pkg in filteredPackages" :key="pkg.id" class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-4 px-6 flex items-center space-x-3">
                                    <img :src="pkg.main_image || '/images/Logo/worldineback.png'" :alt="pkg.title" class="w-12 h-12 rounded-xl object-cover border border-slate-200 flex-shrink-0" />
                                    <div class="max-w-xs">
                                        <div class="font-extrabold text-slate-900 text-sm truncate">{{ pkg.title }}</div>
                                        <div class="text-[11px] text-slate-400 truncate">{{ pkg.subtitle || pkg.category }}</div>
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ pkg.destination ? pkg.destination.name : pkg.category }}
                                    </span>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="font-black text-slate-900 text-sm" v-if="pkg.price && Number(pkg.price) > 0">{{ pkg.currency === 'LKR' ? 'LKR ' : '$' }}{{ Number(pkg.price).toLocaleString() }}</div>
                                    <div class="text-[11px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200 inline-block mb-0.5" v-else>On Request</div>
                                    <div class="text-[11px] text-slate-500 font-medium">{{ pkg.duration_days }} Days / {{ pkg.duration_nights }} Nights</div>
                                </td>
                                <td class="py-4 px-4">
                                    <Link 
                                        :href="route('admin.itineraries.index') + '?package_id=' + pkg.id" 
                                        class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold bg-blue-50 hover:bg-blue-100 text-[#0D47A1] border border-blue-200 transition-colors whitespace-nowrap inline-flex items-center space-x-1.5"
                                        title="Manage Day-by-Day Itinerary"
                                    >
                                        <svg class="w-3.5 h-3.5 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                        <span>{{ pkg.itinerary_days ? pkg.itinerary_days.length : 0 }} Days (Edit)</span>
                                    </Link>
                                </td>
                                <td class="py-4 px-4 text-center">
                                    <span :class="['px-3 py-1 rounded-full text-[11px] font-extrabold whitespace-nowrap inline-block', pkg.is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200']">
                                        {{ pkg.is_active ? 'Active' : 'Draft' }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right">
                                    <div class="flex items-center justify-end space-x-2">
                                        <Link 
                                            :href="route('admin.itineraries.index') + '?package_id=' + pkg.id"
                                            class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold border border-emerald-200 transition-colors inline-flex items-center space-x-1"
                                            title="Manage Itinerary Days"
                                        >
                                            <svg class="w-3.5 h-3.5 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
                                            <span>Itinerary</span>
                                        </Link>
                                        <button @click="openPackageModal(pkg)" class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-[#2196F3] hover:text-white text-slate-700 font-bold transition-all text-xs">Edit</button>
                                        <button @click="deletePackage(pkg.id)" class="px-3.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-600 font-bold transition-all text-xs">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: DESTINATIONS & GLIMPSE CAROUSEL -->
            <div v-if="activeTab === 'destinations'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div 
                    v-for="dest in filteredDestinations" 
                    :key="dest.id"
                    class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-md transition-all p-5 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="relative h-40 rounded-xl overflow-hidden bg-slate-100">
                            <img :src="dest.image || '/images/Logo/worldineback.png'" :alt="dest.name" class="w-full h-full object-cover" />
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent"></div>
                            <span class="absolute top-3 left-3 bg-white/90 text-slate-900 text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full shadow">
                                {{ dest.type }}
                            </span>
                            <span v-if="dest.is_glimpse" class="absolute top-3 right-3 bg-[#2196F3] text-white text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full shadow">
                                ★ In Glimpse Carousel
                            </span>
                            <h3 class="absolute bottom-3 left-3 right-3 text-white text-xl font-black">{{ dest.name }}</h3>
                        </div>
                        <p class="text-xs text-slate-600 font-medium line-clamp-2">{{ dest.subtitle }}</p>
                    </div>

                    <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs font-extrabold text-[#0D47A1]">
                            {{ dest.packages ? dest.packages.length : 0 }} Tour Packages
                        </span>

                        <div class="space-x-2">
                            <button @click="openDestinationModal(dest)" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-[#2196F3] hover:text-white text-slate-700 text-xs font-bold transition-all">Edit</button>
                            <button @click="deleteDestination(dest.id)" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-600 text-xs font-bold transition-all">Delete</button>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- PACKAGE & ITINERARY DAY-BY-DAY MODAL -->
        <div v-if="isPackageModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-sm overflow-y-auto">
            <div class="bg-white w-full max-w-4xl rounded-3xl p-6 sm:p-8 shadow-2xl border border-slate-200 max-h-[90vh] overflow-y-auto font-spinnaker space-y-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-xl font-black text-[#0D47A1]">
                            {{ editingPackage ? 'Edit Tour Package & Itinerary' : 'Create New Tour Package' }}
                        </h2>
                        <p class="text-xs text-slate-500 font-medium">Upload image files or enter image URLs.</p>
                    </div>
                    <button @click="isPackageModalOpen = false" class="w-8 h-8 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center font-bold">✕</button>
                </div>

                <form @submit.prevent="savePackage" class="space-y-6">
                    <div
                        v-if="pkgForm.errors.limit"
                        role="alert"
                        class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-bold"
                    >
                        {{ pkgForm.errors.limit }}
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Package Title</label>
                            <input type="text" v-model="pkgForm.title" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold text-slate-900" placeholder="e.g. 7 Days Heritage Expedition" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Destination Region</label>
                            <select v-model="pkgForm.destination_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold text-slate-900">
                                <option v-for="d in destinations" :key="d.id" :value="d.id">{{ d.name }} ({{ d.type }})</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Category Filter Tag</label>
                            <select v-model="pkgForm.category" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold text-slate-900">
                                <option value="srilanka-inbound">Sri Lanka Inbound</option>
                                <option value="global-outbound">Global Outbound</option>
                                <option value="europe-schengen">Europe Schengen</option>
                                <option value="east-asia">East Asia & Japan</option>
                                <option value="luxury-escapes">Luxury Escapes</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Currency</label>
                            <select v-model="pkgForm.currency" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold text-slate-900 bg-white">
                                <option value="USD">USD ($)</option>
                                <option value="LKR">LKR (Rs.)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Price <span class="text-[10px] text-slate-400 font-normal">({{ pkgForm.currency || 'USD' }} - Optional)</span></label>
                            <input type="number" step="0.01" v-model="pkgForm.price" placeholder="Leave empty for 'Inquire for Quote'" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold text-slate-900" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Duration Days</label>
                            <input type="number" v-model="pkgForm.duration_days" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold text-slate-900" />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Duration Nights</label>
                            <input type="number" v-model="pkgForm.duration_nights" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold text-slate-900" />
                        </div>
                    </div>

                    <!-- IMAGE FILE UPLOAD + URL INPUT -->
                    <div class="space-y-3 p-4 bg-slate-50 rounded-2xl border border-slate-200">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 border-b border-slate-200/80 pb-2">
                            <label class="block text-xs font-bold text-slate-800 uppercase">Main Cover Image (Upload File or Enter URL)</label>
                            <span class="text-[10px] font-extrabold text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-full flex items-center space-x-1">
                                <svg class="w-3 h-3 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><line x1="3" x2="21" y1="9" y2="9"/><line x1="9" x2="9" y1="21" y2="9"/></svg>
                                <span>Rec: 1200×800 px | Max: 500 KB</span>
                            </span>
                        </div>
                        
                        <div class="p-2.5 bg-amber-50 border border-amber-200/80 rounded-xl text-[11px] text-amber-900 font-medium flex items-start space-x-2">
                            <svg class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                            <span><strong>Compression Reminder:</strong> Please compress image files (under 500 KB) using free tools like <strong>TinyPNG</strong> or <strong>Squoosh</strong> before uploading to ensure maximum web loading speed.</span>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-4 pt-1">
                            <div v-if="pkgImagePreview" class="w-24 h-24 rounded-xl overflow-hidden border border-slate-200 bg-white flex-shrink-0 shadow-xs">
                                <img :src="pkgImagePreview" class="w-full h-full object-cover" />
                            </div>

                            <div class="space-y-2.5 flex-grow w-full">
                                <div>
                                    <span class="text-[10px] font-bold text-slate-600 flex items-center space-x-1 mb-1">
                                        <svg class="w-3.5 h-3.5 text-slate-500 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                        <span>Upload Image File from Device:</span>
                                    </span>
                                    <input 
                                        type="file" 
                                        @change="onPkgFileChange" 
                                        accept="image/*" 
                                        class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-[#0D47A1] file:text-white hover:file:bg-[#1565C0] cursor-pointer"
                                    />
                                </div>

                                <div>
                                    <span class="text-[10px] font-bold text-slate-600 flex items-center space-x-1 mb-1">
                                        <svg class="w-3.5 h-3.5 text-slate-500 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                        <span>Or Enter Image Web URL:</span>
                                    </span>
                                    <input type="text" v-model="pkgForm.main_image" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-900" placeholder="https://..." />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Overview Description</label>
                        <textarea v-model="pkgForm.overview" rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-medium text-slate-900" placeholder="Summary of this tour package..."></textarea>
                    </div>

                    <!-- DAY-BY-DAY ITINERARY BUILDER -->
                    <div class="pt-4 border-t border-slate-100 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">Day-by-Day Itinerary Days</h3>
                            <button type="button" @click="addItineraryDay" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-extrabold border border-emerald-200 hover:bg-emerald-100">
                                + Add Day {{ pkgForm.days.length + 1 }}
                            </button>
                        </div>

                        <div v-for="(day, idx) in pkgForm.days" :key="idx" class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3 relative">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black uppercase text-[#0D47A1] bg-blue-100 px-3 py-1 rounded-full">Day {{ day.day_number }}</span>
                                <button type="button" @click="removeItineraryDay(idx)" class="text-xs font-bold text-rose-600 hover:underline">Remove Day</button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="sm:col-span-2">
                                    <input type="text" v-model="day.title" class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-bold" placeholder="Day Title e.g. Arrival & Sigiriya Fortress" />
                                </div>
                                <div class="sm:col-span-2">
                                    <textarea v-model="day.description" rows="2" class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-medium" placeholder="Detailed itinerary narrative for this day..."></textarea>
                                </div>
                                <div>
                                    <input type="text" v-model="day.image" class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-bold" placeholder="Day Photo Image URL or path" />
                                </div>
                                <div>
                                    <input type="text" v-model="day.accommodation" class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-bold" placeholder="Hotel e.g. Sigiriya Resort (5★)" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                        <button type="button" @click="isPackageModalOpen = false" class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Cancel</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#0D47A1] text-white text-xs font-extrabold shadow-md hover:bg-[#1565C0]">Save Tour Package</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- DESTINATION MODAL -->
        <div v-if="isDestinationModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-sm">
            <div class="bg-white w-full max-w-lg rounded-3xl p-6 shadow-2xl border border-slate-200 font-spinnaker space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-lg font-black text-[#0D47A1]">{{ editingDestination ? 'Edit Destination' : 'Add New Destination' }}</h2>
                    <button @click="isDestinationModalOpen = false" class="text-slate-400 font-bold">✕</button>
                </div>

                <form @submit.prevent="saveDestination" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Destination Name</label>
                        <input type="text" v-model="destForm.name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold" placeholder="e.g. Sri Lanka or Japan" />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Type</label>
                        <select v-model="destForm.type" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-bold">
                            <option value="inbound">Inbound Tour (Sri Lanka)</option>
                            <option value="outbound">Outbound Tour (Global)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Subtitle</label>
                        <input type="text" v-model="destForm.subtitle" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs font-medium" placeholder="e.g. Kyoto Temples & Bullet Trains" />
                    </div>

                    <!-- DESTINATION IMAGE FILE UPLOAD + URL INPUT -->
                    <div class="space-y-3 p-4 bg-slate-50 rounded-2xl border border-slate-200">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 border-b border-slate-200/80 pb-2">
                            <label class="block text-xs font-bold text-slate-800 uppercase">Destination Cover Image</label>
                            <span class="text-[10px] font-extrabold text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-full">
                                Rec: 1200×800 px | Max: 500 KB
                            </span>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 border-b border-slate-200/80 pb-2">
                            <label class="block text-xs font-bold text-slate-800 uppercase">Destination Cover Image</label>
                            <span class="text-[10px] font-extrabold text-blue-700 bg-blue-100 px-2.5 py-0.5 rounded-full flex items-center space-x-1">
                                <svg class="w-3 h-3 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><line x1="3" x2="21" y1="9" y2="9"/><line x1="9" x2="9" y1="21" y2="9"/></svg>
                                <span>Rec: 1200×800 px | Max: 500 KB</span>
                            </span>
                        </div>

                        <div class="p-2.5 bg-amber-50 border border-amber-200/80 rounded-xl text-[11px] text-amber-900 font-medium flex items-start space-x-2">
                            <svg class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                            <span><strong>Compression Reminder:</strong> Compress images to under 500 KB (using TinyPNG or Squoosh) before uploading for fast site performance.</span>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row items-center gap-3 pt-1">
                            <div v-if="destImagePreview" class="w-20 h-20 rounded-xl overflow-hidden border border-slate-200 bg-white flex-shrink-0 shadow-xs">
                                <img :src="destImagePreview" class="w-full h-full object-cover" />
                            </div>

                            <div class="space-y-2.5 flex-grow w-full">
                                <div>
                                    <span class="text-[10px] font-bold text-slate-600 flex items-center space-x-1 mb-1">
                                        <svg class="w-3.5 h-3.5 text-slate-500 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                        <span>Upload Image File from Device:</span>
                                    </span>
                                    <input 
                                        type="file" 
                                        @change="onDestFileChange" 
                                        accept="image/*" 
                                        class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-[#0D47A1] file:text-white hover:file:bg-[#1565C0] cursor-pointer"
                                    />
                                </div>

                                <div>
                                    <span class="text-[10px] font-bold text-slate-600 flex items-center space-x-1 mb-1">
                                        <svg class="w-3.5 h-3.5 text-slate-500 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                                        <span>Or Enter Image Web URL:</span>
                                    </span>
                                    <input type="text" v-model="destForm.image" class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-bold" placeholder="https://..." />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center space-x-4 pt-2">
                        <label class="inline-flex items-center text-xs font-bold cursor-pointer">
                            <input type="checkbox" v-model="destForm.is_glimpse" class="rounded text-[#2196F3]" />
                            <span class="ml-2">Show in Glimpse Carousel</span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-3">
                        <button type="button" @click="isDestinationModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#0D47A1] text-white text-xs font-extrabold">Save Destination</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
