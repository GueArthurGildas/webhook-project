import './bootstrap';

import { createApp } from 'vue';

// Importez vos composants Vue
import ListPaiement from './compornent/paiement/ListPaiement.vue';
import UserList from './compornent/user/UserList.vue';
import UserListFull from './compornent/user/UserListFull.vue';


const app = createApp({});

// Enregistrez vos composants
app.component('paiement-component', ListPaiement);

app.component('user-list', UserList);

app.component('user-list-full', UserListFull);



app.mount('#app');