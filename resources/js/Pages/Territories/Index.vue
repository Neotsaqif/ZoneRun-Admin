<script setup>
import { computed, ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AdminLayout from "../../Layouts/AdminLayout.vue";
import MapView from "../../Components/MapView.vue";
import { area, num, when } from "../../format";

const props = defineProps({ territories: Array, totalCount: Number });

const search = ref("");
const selectedId = ref(null);

const list = computed(() =>
  props.territories.filter((t) =>
    t.owner.toLowerCase().includes(search.value.toLowerCase()),
  ),
);
const polygons = computed(() =>
  list.value.map((t) => ({
    id: t.id,
    geometry: t.geometry,
    color: t.color,
    label: `${t.owner} · ${area(t.area)}`,
  })),
);
const selected = computed(() =>
  props.territories.find((t) => t.id === selectedId.value),
);
const total = computed(() => list.value.reduce((s, t) => s + t.area, 0));

function remove(t) {
  if (!confirm(`Remove ${t.owner}'s territory (${area(t.area)}) from the map?`))
    return;
  router.delete(`/admin/territories/${t.id}`, {
    preserveScroll: true,
    onSuccess: () => (selectedId.value = null),
  });
}
</script>

<template>
  <AdminLayout title="Territories">
    <div class="row g-3">
      <div class="col-lg-8">
        <MapView
          :polygons="polygons"
          :selected-id="selectedId"
          height="620px"
          @select="selectedId = $event"
        />
        <div class="small zr-muted mt-2">
          Overlapping shapes are drawn on top of each other. The overlap and
          capture rule is still an open decision.
        </div>
      </div>
      <div class="col-lg-4">
        <div class="zr-card">
          <div class="zr-card-body border-bottom">
            <input
              v-model="search"
              type="search"
              class="form-control"
              placeholder="Filter by owner"
              aria-label="Filter by owner"
            />
            <div class="small zr-muted mt-2">
              {{ num(list.length) }} territories · {{ area(total) }}
            </div>
            <div
              v-if="totalCount > territories.length"
              class="alert alert-warning py-2 small mt-2 mb-0"
              role="status"
            >
              Showing the {{ num(territories.length) }} most recent of
              {{ num(totalCount) }} territories. Older ones are not shown here.
            </div>
          </div>
          <div
            v-if="selected"
            class="zr-card-body border-bottom"
            style="background: #eef6dc"
          >
            <div class="fw-semibold">
              <span
                class="zr-dot"
                :style="{ background: selected.color }"
              ></span
              >{{ selected.owner }}
            </div>
            <div class="small mb-2">
              {{ area(selected.area) }} · claimed
              {{ when(selected.claimed_at) }}
            </div>
            <Link
              v-if="selected.activity_id"
              :href="`/admin/activities/${selected.activity_id}`"
              class="btn btn-sm btn-outline-secondary me-1"
              >Open run</Link
            >
            <button
              class="btn btn-sm btn-outline-danger"
              @click="remove(selected)"
            >
              Remove territory
            </button>
          </div>
          <div style="max-height: 430px; overflow: auto">
            <button
              v-for="t in list"
              :key="t.id"
              class="zr-list-item"
              :class="{ on: t.id === selectedId }"
              @click="selectedId = t.id"
            >
              <span class="zr-dot" :style="{ background: t.color }"></span>
              <span class="flex-grow-1">{{ t.owner }}</span>
              <span class="small zr-muted">{{ area(t.area) }}</span>
            </button>
            <div v-if="!list.length" class="zr-card-body zr-muted">
              No territories match.
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
