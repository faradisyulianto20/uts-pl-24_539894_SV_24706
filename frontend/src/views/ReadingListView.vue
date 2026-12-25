<script setup>
import { onMounted, ref } from 'vue'
import { ArrowLeft, Trash2 } from '@lucide/vue'
import { listBookmarks, removeBookmark } from '../services/api'
import AppShell from '../components/AppShell.vue'
import { formatDate } from '../utils/format'

// Harus sama dengan batas di backend (PRD AC-3). Hanya untuk tampilan "n / 5".
const MAX_BOOKMARKS = 5

const bookmarks = ref([])
const loading = ref(true)
const error = ref('')
const busyId = ref(null)

onMounted(async () => {
  try {
    const { data } = await listBookmarks()
    bookmarks.value = data.bookmarks
  } catch (e) {
    error.value = e.response?.data?.message || 'Unable to load your reading list.'
  } finally {
    loading.value = false
  }
})

async function remove(bookmark) {
  busyId.value = bookmark.post_id
  error.value = ''
  try {
    await removeBookmark(bookmark.post_id)
    bookmarks.value = bookmarks.value.filter((b) => b.id !== bookmark.id)
  } catch (e) {
    error.value = e.response?.data?.message || 'Unable to remove this essay.'
  } finally {
    busyId.value = null
  }
}
</script>

<template>
  <AppShell>
    <div class="article-page">
      <router-link to="/" class="article-back">
        <ArrowLeft :size="16" />
        Back to the journal
      </router-link>

      <p class="eyebrow">{{ bookmarks.length }} / {{ MAX_BOOKMARKS }} saved</p>
      <h1>Reading list</h1>

      <div v-if="error" class="alert alert-error">{{ error }}</div>

      <div v-if="loading" class="empty-state">
        <span class="serif">Gathering your pages…</span>
      </div>

      <div v-else-if="bookmarks.length === 0" class="empty-state" data-testid="reading-list-empty">
        <span class="serif">Nothing saved yet.</span>
        Open an essay and choose “Save to reading list”.
      </div>

      <ul v-else class="reading-list" data-testid="reading-list">
        <li v-for="bookmark in bookmarks" :key="bookmark.id" class="reading-list-item">
          <div class="reading-list-text">
            <span class="eyebrow">{{ formatDate(bookmark.post?.published_at) }}</span>
            <router-link :to="`/post/${bookmark.post_id}`" class="reading-list-title">
              {{ bookmark.post?.title }}
            </router-link>
          </div>
          <button
            type="button"
            class="btn btn-outline btn-sm"
            :disabled="busyId === bookmark.post_id"
            @click="remove(bookmark)"
          >
            <Trash2 :size="16" />
            Remove
          </button>
        </li>
      </ul>
    </div>
  </AppShell>
</template>

<style scoped>
.reading-list {
  list-style: none;
  margin: 24px 0 0;
  padding: 0;
}

.reading-list-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 16px 0;
  border-bottom: 1px solid var(--border, rgba(128, 128, 128, 0.25));
}

.reading-list-text {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.reading-list-title {
  font-family: inherit;
  font-size: 1.15rem;
  color: inherit;
  text-decoration: none;
}

.reading-list-title:hover {
  text-decoration: underline;
}
</style>
