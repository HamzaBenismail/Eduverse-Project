<script setup>
import { computed, onMounted } from 'vue'
import AppLayout from '../components/AppLayout.vue'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()

const cards = computed(() => {
  if (auth.isTeacher) {
    return [
      ['Classes gérées', 'Créez des classes et invitez vos étudiants.'],
      ['Uploads pédagogiques', 'Associez des supports aux classes.'],
      ['Supervision', 'Le module sera activé après les évaluations.'],
    ]
  }

  if (auth.isAdmin) {
    return [
      ['Vue globale', 'Suivi futur des utilisateurs et statistiques.'],
      ['Classes', 'Consultez les classes créées sur la plateforme.'],
      ['Fichiers', 'Contrôlez les ressources déposées.'],
    ]
  }

  return [
    ['Mes classes', 'Rejoignez vos classes avec un code invitation.'],
    ['Mes supports', 'Déposez vos fichiers de cours et de code.'],
    ['Assistance IA', 'Elle sera contrôlée par vos enseignants.'],
  ]
})

onMounted(() => {
  auth.fetchMe().catch(() => auth.clearSession())
})
</script>

<template>
  <AppLayout>
    <template #title>Dashboard</template>

    <div class="dashboard-grid">
      <article v-for="card in cards" :key="card[0]" class="info-card">
        <h2>{{ card[0] }}</h2>
        <p>{{ card[1] }}</p>
      </article>
    </div>
  </AppLayout>
</template>
