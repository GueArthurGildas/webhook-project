
<template>

   <b><i> Bonjour, ici la liste des users ... Inside myVue JS</i></b>
    


    <template v-for="user in users">
        <p v-text="user.name"/>
    </template>


</template>


<script setup>

    import {ref} from "vue";
     
    const users =  ref([]);

    const loadFromServer = () => {
        axios.get('/api/users')
            .then((res)=>users.value =res.data.data)
            .catch ((err)=> console.log(err));
    }

    loadFromServer ();

</script>   