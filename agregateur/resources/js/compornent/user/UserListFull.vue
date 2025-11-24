<template>
    <div class="container">
        <h2>Gestion des Utilisateurs</h2>

        <!-- ============ SECTION FILTRES ============ -->
        <div class="filters-section">
            <h3>🔍 Filtres</h3>
            
            <div class="filters-grid">
                <!-- Filtre: Recherche par nom ou email -->
                <div class="filter-item">
                    <label>🔎 Rechercher :</label>
                    <input 
                        v-model="filters.search" 
                        type="text" 
                        placeholder="Nom ou email..."
                        @input="applyFilters"
                    />
                </div>

                <!-- Filtre: Tri -->
                <div class="filter-item">
                    <label>📊 Trier par :</label>
                    <select v-model="filters.sortBy" @change="applyFilters">
                        <option value="">-- Aucun --</option>
                        <option value="name-asc">Nom (A → Z)</option>
                        <option value="name-desc">Nom (Z → A)</option>
                        <option value="email-asc">Email (A → Z)</option>
                        <option value="email-desc">Email (Z → A)</option>
                        <option value="id-asc">ID (croissant)</option>
                        <option value="id-desc">ID (décroissant)</option>
                    </select>
                </div>

                <!-- Filtre: Nombre de résultats par page -->
                <div class="filter-item">
                    <label>📄 Afficher par page :</label>
                    <select v-model.number="filters.perPage" @change="applyFilters">
                        <option :value="5">5</option>
                        <option :value="10">10</option>
                        <option :value="20">20</option>
                        <option :value="users.length">Tous</option>
                    </select>
                </div>

                <!-- Bouton pour réinitialiser les filtres -->
                <div class="filter-item">
                    <label>&nbsp;</label>
                    <button @click="resetFilters" class="btn-secondary">
                        🔄 Réinitialiser
                    </button>
                </div>
            </div>

            <!-- Statistiques des résultats -->
            <div class="filter-stats">
                <p>
                    <strong>{{ filteredUsers.length }}</strong> utilisateur(s) trouvé(s) 
                    sur <strong>{{ users.length }}</strong> au total
                </p>
            </div>
        </div>

        <!-- ============ BOUTON AJOUTER ============ -->
        <button @click="openCreateForm" class="btn-primary">
            ➕ Ajouter un utilisateur
        </button>

        <!-- ============ FORMULAIRE ============ -->
        <div v-if="showForm" class="form-container">
            <h3>{{ isEditing ? 'Modifier' : 'Créer' }} un utilisateur</h3>
            
            <form @submit.prevent="saveUser">
                <div class="form-group">
                    <label>Nom :</label>
                    <input 
                        v-model="form.name" 
                        type="text" 
                        required 
                        placeholder="Nom complet"
                    />
                </div>

                <div class="form-group">
                    <label>Email :</label>
                    <input 
                        v-model="form.email" 
                        type="email" 
                        required 
                        placeholder="email@example.com"
                    />
                </div>

                <div class="form-group">
                    <label>Mot de passe :</label>
                    <input 
                        v-model="form.password" 
                        type="password" 
                        :required="!isEditing"
                        placeholder="Minimum 6 caractères"
                    />
                    <small v-if="isEditing">Laissez vide pour ne pas changer</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-success">
                        💾 {{ isEditing ? 'Modifier' : 'Créer' }}
                    </button>
                    <button @click="cancelForm" type="button" class="btn-secondary">
                        ❌ Annuler
                    </button>
                </div>
            </form>

            <div v-if="errors.length" class="error-messages">
                <p v-for="error in errors" :key="error">⚠️ {{ error }}</p>
            </div>
        </div>

        <!-- Message de succès -->
        <div v-if="successMessage" class="success-message">
            ✅ {{ successMessage }}
        </div>

        <!-- ============ LISTE DES UTILISATEURS ============ -->
        <div class="users-list">
            <h3>Liste des utilisateurs</h3>
            
            <!-- Message si aucun résultat -->
            <div v-if="paginatedUsers.length === 0" class="empty-state">
                <p v-if="filters.search">
                    Aucun utilisateur ne correspond à votre recherche "{{ filters.search }}"
                </p>
                <p v-else>
                    Aucun utilisateur trouvé
                </p>
            </div>

            <!-- Affichage des utilisateurs filtrés -->
            <div v-for="user in paginatedUsers" :key="user.id" class="user-card">
                <div class="user-info">
                    <h4>{{ user.name }}</h4>
                    <p>📧 {{ user.email }}</p>
                    <small>ID: {{ user.id }}</small>
                </div>
                
                <div class="user-actions">
                    <button @click="editUser(user)" class="btn-edit">
                        ✏️ Modifier
                    </button>
                    <button @click="deleteUser(user.id)" class="btn-delete">
                        🗑️ Supprimer
                    </button>
                </div>
            </div>

            <!-- ============ PAGINATION ============ -->
            <div v-if="totalPages > 1" class="pagination">
                <button 
                    @click="currentPage--" 
                    :disabled="currentPage === 1"
                    class="btn-pagination"
                >
                    ◀️ Précédent
                </button>
                
                <span class="page-info">
                    Page {{ currentPage }} sur {{ totalPages }}
                </span>
                
                <button 
                    @click="currentPage++" 
                    :disabled="currentPage === totalPages"
                    class="btn-pagination"
                >
                    Suivant ▶️
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch } from "vue";

// ============ VARIABLES D'ÉTAT ============
const users = ref([]);
const showForm = ref(false);
const isEditing = ref(false);
const successMessage = ref('');
const errors = ref([]);

const form = ref({
    id: null,
    name: '',
    email: '',
    password: ''
});

// ============ VARIABLES DE FILTRAGE ============
const filters = ref({
    search: '',           // Texte de recherche
    sortBy: '',          // Critère de tri
    perPage: 10          // Nombre par page
});

const currentPage = ref(1); // Page actuelle pour la pagination

// ============ COMPUTED: LISTE FILTRÉE ============
const filteredUsers = computed(() => {
    let result = [...users.value]; // Copie du tableau original

    // 1️⃣ FILTRE: Recherche par nom ou email
    if (filters.value.search) {
        const searchLower = filters.value.search.toLowerCase();
        result = result.filter(user => 
            user.name.toLowerCase().includes(searchLower) ||
            user.email.toLowerCase().includes(searchLower)
        );
    }

    // 2️⃣ FILTRE: Tri
    if (filters.value.sortBy) {
        const [field, order] = filters.value.sortBy.split('-');
        
        result.sort((a, b) => {
            let valueA = a[field];
            let valueB = b[field];

            // Gestion des chaînes de caractères
            if (typeof valueA === 'string') {
                valueA = valueA.toLowerCase();
                valueB = valueB.toLowerCase();
            }

            if (order === 'asc') {
                return valueA > valueB ? 1 : -1;
            } else {
                return valueA < valueB ? 1 : -1;
            }
        });
    }

    return result;
});

// ============ COMPUTED: PAGINATION ============
const totalPages = computed(() => {
    return Math.ceil(filteredUsers.value.length / filters.value.perPage);
});

const paginatedUsers = computed(() => {
    const start = (currentPage.value - 1) * filters.value.perPage;
    const end = start + filters.value.perPage;
    return filteredUsers.value.slice(start, end);
});

// ============ WATCH: Réinitialiser la page lors du filtrage ============
watch([() => filters.value.search, () => filters.value.sortBy], () => {
    currentPage.value = 1; // Retour à la page 1 quand on filtre
});

// ============ FONCTIONS DE FILTRAGE ============
const applyFilters = () => {
    // Les filtres sont appliqués automatiquement via computed
    // Cette fonction existe pour la clarté et peut servir plus tard
    console.log('Filtres appliqués:', filters.value);
};

const resetFilters = () => {
    filters.value = {
        search: '',
        sortBy: '',
        perPage: 10
    };
    currentPage.value = 1;
};

// ============ CRUD: CHARGER LES UTILISATEURS ============
const loadUsers = () => {
    axios.get('/api/users')
        .then((res) => {
            users.value = res.data.data;
        })
        .catch((err) => {
            console.error('Erreur lors du chargement:', err);
        });
};

// ============ CRUD: CRÉER/MODIFIER ============
const openCreateForm = () => {
    resetForm();
    showForm.value = true;
    isEditing.value = false;
};

const saveUser = () => {
    errors.value = [];
    successMessage.value = '';

    const data = {
        name: form.value.name,
        email: form.value.email
    };

    if (form.value.password) {
        data.password = form.value.password;
    }

    if (isEditing.value) {
        axios.put(`/api/users/${form.value.id}`, data)
            .then((res) => {
                const index = users.value.findIndex(u => u.id === form.value.id);
                if (index !== -1) {
                    users.value[index] = res.data.data;
                }
                
                successMessage.value = 'Utilisateur modifié avec succès !';
                resetForm();
                showForm.value = false;
                setTimeout(() => successMessage.value = '', 3000);
            })
            .catch((err) => {
                handleErrors(err);
            });
    } else {
        axios.post('/api/users', data)
            .then((res) => {
                users.value.push(res.data.data);
                
                successMessage.value = 'Utilisateur créé avec succès !';
                resetForm();
                showForm.value = false;
                setTimeout(() => successMessage.value = '', 3000);
            })
            .catch((err) => {
                handleErrors(err);
            });
    }
};

const editUser = (user) => {
    form.value = {
        id: user.id,
        name: user.name,
        email: user.email,
        password: ''
    };
    
    isEditing.value = true;
    showForm.value = true;
    errors.value = [];
    successMessage.value = '';
};

// ============ CRUD: SUPPRIMER ============
const deleteUser = (id) => {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')) {
        return;
    }

    axios.delete(`/api/users/${id}`)
        .then(() => {
            users.value = users.value.filter(u => u.id !== id);
            
            successMessage.value = 'Utilisateur supprimé avec succès !';
            setTimeout(() => successMessage.value = '', 3000);
        })
        .catch((err) => {
            console.error('Erreur lors de la suppression:', err);
            alert('Erreur lors de la suppression');
        });
};

// ============ UTILITAIRES ============
const resetForm = () => {
    form.value = {
        id: null,
        name: '',
        email: '',
        password: ''
    };
};

const cancelForm = () => {
    resetForm();
    showForm.value = false;
    errors.value = [];
};

const handleErrors = (err) => {
    if (err.response && err.response.data.errors) {
        errors.value = Object.values(err.response.data.errors).flat();
    } else {
        errors.value = ['Une erreur est survenue'];
    }
};

// Charger les utilisateurs au démarrage
loadUsers();
</script>

<style scoped>
.container {
    max-width: 1000px;
    margin: 20px auto;
    padding: 20px;
}

h2 {
    color: #333;
    margin-bottom: 20px;
}

/* ============ SECTION FILTRES ============ */
.filters-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.filters-section h3 {
    margin-top: 0;
    color: #555;
}

.filters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 15px;
}

.filter-item label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #555;
}

.filter-item input,
.filter-item select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.filter-stats {
    text-align: center;
    padding: 10px;
    background: white;
    border-radius: 4px;
}

.filter-stats p {
    margin: 0;
    color: #666;
}

/* ============ BOUTONS ============ */
button {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    margin: 5px;
}

.btn-primary {
    background-color: #007bff;
    color: white;
}

.btn-success {
    background-color: #28a745;
    color: white;
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
}

.btn-edit {
    background-color: #ffc107;
    color: black;
}

.btn-delete {
    background-color: #dc3545;
    color: white;
}

button:hover:not(:disabled) {
    opacity: 0.8;
}

button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* ============ FORMULAIRE ============ */
.form-container {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin: 20px 0;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

.form-group input {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.form-group small {
    color: #6c757d;
    font-size: 12px;
}

.form-actions {
    margin-top: 20px;
}

/* ============ MESSAGES ============ */
.success-message {
    background-color: #d4edda;
    color: #155724;
    padding: 15px;
    border-radius: 5px;
    margin: 10px 0;
}

.error-messages {
    background-color: #f8d7da;
    color: #721c24;
    padding: 15px;
    border-radius: 5px;
    margin-top: 10px;
}

.error-messages p {
    margin: 5px 0;
}

/* ============ LISTE DES UTILISATEURS ============ */
.users-list {
    margin-top: 30px;
}

.user-card {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 15px;
    margin: 10px 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.user-info h4 {
    margin: 0 0 5px 0;
    color: #333;
}

.user-info p {
    margin: 5px 0;
    color: #666;
}

.user-info small {
    color: #999;
}

.user-actions {
    display: flex;
    gap: 10px;
}

.empty-state {
    text-align: center;
    padding: 40px;
    color: #999;
}

/* ============ PAGINATION ============ */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 20px;
    margin-top: 20px;
    padding: 20px;
}

.btn-pagination {
    padding: 10px 20px;
    background-color: #007bff;
    color: white;
}

.page-info {
    font-weight: bold;
    color: #555;
}
</style>